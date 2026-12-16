<?php

namespace Tests\Feature;

use App\Models\Question;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class AccountLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_recovery_is_opt_in_and_only_sends_links_to_active_verified_accounts(): void
    {
        Notification::fake();
        $this->get('/forgot-password')->assertNotFound();
        config(['mail.account_delivery' => true]);
        $verified = User::factory()->create();
        $others = [User::factory()->unverified()->create(), User::factory()->create(['status' => 'blocked'])];
        foreach ([$verified, ...$others] as $user) {
            $this->post('/forgot-password', ['email' => $user->email])->assertSessionHas('success', __('apex.link_sent'));
        }
        Notification::assertSentTo($verified, ResetPassword::class);
        Notification::assertCount(1);
    }

    public function test_reset_rejects_invalid_expired_and_replayed_tokens(): void
    {
        config(['mail.account_delivery' => true]);
        $user = User::factory()->create();
        $payload = ['email' => $user->email, 'password' => 'new-password', 'password_confirmation' => 'new-password'];
        $reset = fn ($token) => $this->post('/reset-password', $payload + ['token' => $token]);
        $token = Password::createToken($user);
        $reset('invalid')->assertSessionHasErrors('email');
        $this->travel(61)->minutes();
        $reset($token)->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check('password', $user->fresh()->password));
        $valid = Password::createToken($user);
        $reset($valid)->assertRedirect('/login');
        $this->assertTrue(Hash::check('new-password', $user->fresh()->password));
        $reset($valid)->assertSessionHasErrors('email');
        $this->assertDatabaseCount('account_events', 1);
    }

    public function test_signed_verification_and_challenge_settings_require_the_right_account(): void
    {
        config(['mail.account_delivery' => true]);
        $user = User::factory()->unverified()->create();
        $link = URL::temporarySignedRoute('verification.verify', now()->addMinutes(5), ['id' => $user->id, 'hash' => sha1($user->email)]);
        $this->actingAs(User::factory()->create())->get($link)->assertForbidden();
        $data = ['action' => 'challenge', 'current_password' => 'password'];
        $this->actingAs($user)->post('/profile/account', $data)->assertForbidden();
        $this->get($link)->assertRedirect('/profile');
        $this->post('/profile/account', $data)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertTrue((bool) $user->fresh()->email_challenge);
        $this->put('/profile', ['email' => 'change@example.org', 'current_password' => 'password', 'name' => 'Student', 'locale' => 'en'])->assertConflict();
    }

    public function test_challenge_is_not_a_login_until_the_code_is_confirmed(): void
    {
        $user = User::factory()->create(['email_challenge' => true]);
        $login = ['email' => $user->email, 'password' => 'password'];
        $this->post('/login', $login)->assertStatus(503);
        $this->assertGuest();
        config(['mail.account_delivery' => true]);
        $this->post('/login', $login)->assertRedirect('/challenge');
        $this->assertGuest();
        $body = Mail::mailer()->getSymfonyTransport()->messages()->sole()->getOriginalMessage()->getTextBody();
        $this->assertSame(1, preg_match('/\b(\d{6})\b/', $body, $matches));
        $this->post('/challenge', ['code' => '000000'])->assertSessionHasErrors('code');
        $this->assertGuest();
        $this->post('/challenge', ['code' => $matches[1]])->assertRedirect('/dashboard')->assertSessionMissing('login_challenge');
        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('account_events', ['event' => 'challenge_passed']);
    }

    public function test_expired_and_changed_challenges_cannot_be_used(): void
    {
        config(['mail.account_delivery' => true]);
        $user = User::factory()->create(['email_challenge' => true]);
        $login = ['email' => $user->email, 'password' => 'password'];
        $this->post('/login', $login)->assertRedirect('/challenge');
        $this->travel(6)->minutes();
        $this->post('/challenge', ['code' => '000000'])->assertRedirect('/login')->assertSessionMissing('login_challenge');
        $this->post('/login', $login)->assertRedirect('/challenge');
        $user->update(['password' => 'replacement-password']);
        $this->post('/challenge', ['code' => '000000'])->assertForbidden();
        $this->assertGuest();
    }

    public function test_export_requires_password_and_closure_preserves_posts_only_under_an_anonymous_identity(): void
    {
        $post = Question::factory()->create();
        $user = $post->author;
        $original = $user->email;
        $other = User::factory()->create();
        foreach ([$user, $other] as $account) {
            DB::table('retained_notes')->insert(['user_id' => $account->id, 'note' => 'note-'.$account->id, 'created_at' => now()]);
        }
        $this->actingAs($user)->post('/profile/account', ['action' => 'export'])->assertSessionHasErrors('current_password');
        $action = fn ($action, $confirm = false) => $this->post('/profile/account', compact('action', 'confirm') + ['current_password' => 'password']);
        $content = $action('export')->assertDownload('account.json')->streamedContent();
        $data = json_decode($content, true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame([$post->id], array_column($data['questions'], 'id'));
        $this->assertSame(['note-'.$user->id], array_column($data['notes'], 'note'));
        $this->assertStringNotContainsString($user->password, $content);
        $action('close')->assertSessionHasErrors('confirm');
        $action('close', true)->assertRedirect('/');
        $this->assertGuest();
        $this->assertSame('closed', $user->fresh()->status);
        $this->assertNotSame($original, $post->fresh()->author->email);
        $this->assertDatabaseCount('retained_notes', 1);
        $this->assertDatabaseHas('retained_notes', ['user_id' => $other->id]);
        $this->actingAs(User::factory()->create(['role' => 'admin']))->patch("/admin/users/$user->id", ['role' => 'student', 'status' => 'active'])->assertConflict();
        $action('close', true)->assertForbidden();
    }

    public function test_session_revocation_removes_only_the_users_other_sessions(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        foreach ([$user, $other] as $account) {
            DB::table('sessions')->insert(['id' => 'device-'.$account->id, 'user_id' => $account->id, 'payload' => '', 'last_activity' => time()]);
        }
        $this->actingAs($user)->post('/profile/account', ['action' => 'sessions', 'current_password' => 'password'])->assertRedirect();
        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseMissing('sessions',['user_id' => $user->id]);
        $this->assertDatabaseHas('sessions',['user_id' => $other->id]);
    }
}
