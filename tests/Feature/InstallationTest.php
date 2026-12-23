<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Question;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class InstallationTest extends TestCase
{
    use RefreshDatabase;

    public function test_first_launch_creates_only_subjects_and_preserves_customizations_on_restart(): void
    {
        $this->assertFalse(config('app.demo_accounts'));
        $this->artisan('apex:initialize')->expectsOutputToContain('No active administrator')->assertSuccessful();
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('questions', 0);
        $this->assertSame(5, Category::where('is_active', true)->count());
        $subject = Category::where('slug', 'programming')->sole();
        $subject->update(['name' => 'Computer science']);
        $this->artisan('apex:admin')
            ->expectsQuestion('New administrator email', 'operator@example.test')
            ->expectsQuestion('New administrator password (at least 16 characters)', 'installation-test-password')
            ->assertSuccessful();
        $admin = User::sole();
        $this->assertTrue($admin->isRole('admin'));
        $this->assertDatabaseHas('account_events', ['user_id' => $admin->id, 'event' => 'admin_created']);
        $this->artisan('apex:initialize')->doesntExpectOutputToContain('No active administrator')->assertSuccessful();
        $this->assertDatabaseCount('categories', 5);
        $this->get('/')->assertOk()->assertSee('Computer science');

        $this->post('/register', [
            'name' => 'First student', 'email' => 'first@example.test',
            'password' => 'test-password', 'password_confirmation' => 'test-password',
        ])->assertRedirect('/dashboard');
        $this->post('/questions', [
            'category_id' => $subject->id, 'title' => 'How does a queue work?',
            'body' => 'Which item leaves the queue first?',
        ])->assertSessionHasNoErrors();
        $question = Question::sole();
        $this->assertSame('pending', $question->status);
        $this->post('/logout');
        $this->get('/questions')->assertDontSee($question->title);
        $this->post('/login', ['email' => $admin->email, 'password' => 'installation-test-password'])->assertRedirect('/dashboard');
        $this->post("/moderator/questions/$question->id/approve", [
            'case_version' => $question->case_version, 'revision' => $question->revisionToken(),
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->post('/logout');
        $this->get('/')->assertOk()->assertSee($question->title);
    }

    public function test_demo_students_can_publish_through_moderation_then_answer_and_vote(): void
    {
        config([
            'app.demo_accounts' => true, 'filesystems.database_uploads' => true,
            'cache.default' => 'database', 'session.driver' => 'database',
        ]);
        $this->artisan('apex:initialize')->assertSuccessful();
        $student = User::where('email', 'student@example.com')->sole();
        $peer = User::where('email', 'peer@example.com')->sole();
        $moderator = User::where('role', 'moderator')->sole();

        $this->actingAs($student)->post(route('questions.store'), [
            'title' => 'Why does a stack return the last item?',
            'body' => 'Can someone explain this with a short example?',
            'category_id' => Category::where('slug', 'programming')->sole()->id,
        ])->assertSessionHasNoErrors()->assertRedirect();
        $question = Question::sole();
        $this->assertSame('pending', $question->status);
        $this->post('/logout')->assertRedirect();
        $this->actingAs($peer)->get(route('questions.show', $question))->assertForbidden();
        $this->post('/logout')->assertRedirect();
        $this->actingAs($moderator)->post(route('moderator.questions.review', [$question, 'approve']), [
            'case_version' => $question->case_version, 'revision' => $question->revisionToken(),
        ])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame('published', $question->refresh()->status);
        $this->post('/logout')->assertRedirect();
        $this->actingAs($peer)->get('/questions')->assertOk()->assertSee($question->title);
        $this->post(route('answers.store', $question), ['body' => 'Push A then B. The first pop gives B.'])
            ->assertSessionHasNoErrors()->assertRedirect();
        $this->post(route('questions.vote', $question), ['value' => 1])->assertRedirect();
        $this->artisan('apex:initialize')->assertSuccessful();
        $this->assertSame(1, $question->answers()->count());
        $this->assertSame(1, $question->votes()->count());
        $this->assertGreaterThan(0, $student->fresh()->reputation);
    }

    public function test_apex_accounts_are_created_once_and_later_edits_are_preserved(): void
    {
        config(['app.demo_accounts' => true]);
        $this->artisan('apex:initialize')->assertSuccessful();
        $this->assertDatabaseCount('users', 5);
        $this->assertDatabaseCount('questions', 0);
        foreach (['student' => 'en', 'peer' => 'tj', 'moderator' => 'ru', 'admin' => 'ru'] as $alias => $locale) {
            $user = User::where('email', $alias.'@example.com')->sole();
            $this->assertSame($alias === 'peer' ? 'student' : $alias, $user->role);
            $this->assertSame($locale, $user->locale);
            $this->assertSame('active', $user->status);
            $this->assertFalse(password_verify('password', $user->password));
        }
        $user->update(['email' => 'changed@example.test', 'password' => 'changed-password']);
        $this->artisan('apex:initialize')->assertSuccessful();
        $this->assertDatabaseCount('users', 5);
        $this->assertDatabaseCount('account_events', 5);
        $this->assertDatabaseMissing('users', ['email' => 'admin@example.com']);
        $this->assertTrue(password_verify('changed-password', $user->fresh()->password));
    }

    public function test_existing_demo_passwords_rotate_once_and_only_for_provisioned_users(): void
    {
        config(['app.demo_accounts' => true]);
        DB::table('platform_settings')->insert(['key' => 'apex_original_accounts_v1', 'value' => '1']);
        $admin = User::factory()->create(['email' => 'admin@example.com', 'role' => 'admin']);
        $admin->audit('apex_account_created');
        $other = User::factory()->create(['email' => 'student@example.com']);
        DB::table('sessions')->insert(['id' => 'old', 'user_id' => $admin->id, 'payload' => '', 'last_activity' => time()]);
        $this->artisan('apex:initialize')->assertSuccessful();
        $this->assertNotSame($admin->password, $admin->fresh()->password);
        $this->assertNull($admin->fresh()->remember_token);
        $this->assertDatabaseMissing('sessions', ['id' => 'old']);
        $this->assertSame($other->password, $other->fresh()->password);
        $this->assertDatabaseCount('users', 3);
        $admin->refresh()->update(['password' => 'next-password']);
        $this->artisan('apex:initialize')->assertSuccessful();
        $this->assertSame($admin->password, $admin->fresh()->password);
        $this->assertDatabaseCount('account_events', 3);
    }

    public function test_apex_never_promotes_or_reactivates_an_existing_email(): void
    {
        config(['app.demo_accounts' => true]);
        $existing = User::factory()->create(['email' => 'Admin@example.com', 'role' => 'student', 'status' => 'blocked']);
        $before = $existing->fresh()->getAttributes();
        $this->artisan('apex:initialize')->assertSuccessful();
        $this->assertDatabaseCount('users', 5);
        $this->assertDatabaseCount('account_events', 4);
        $this->assertDatabaseMissing('users', ['role' => 'admin']);
        $this->assertSame($before, $existing->fresh()->getAttributes());
    }

    public function test_existing_apex_demo_gets_a_third_student_once_using_normal_ranking(): void
    {
        config(['app.demo_accounts' => true]);
        DB::table('platform_settings')->insert(['key' => 'apex_original_accounts_v2', 'value' => '1']);
        User::factory()->create(['name' => 'Demo Peer', 'reputation' => 0]);
        User::factory()->create(['name' => 'Demo Student', 'reputation' => 0]);
        $this->artisan('apex:initialize')->assertSuccessful();
        $third = User::where('email', 'farid@example.com')->sole();
        $this->assertSame(0, $third->reputation);
        foreach (['all', 'week', 'month'] as $period) {
            $this->get('/leaderboard?period='.$period)->assertOk()
                ->assertSeeInOrder(['Demo Peer', 'Demo Student', 'Farid Karimov'])
                ->assertViewHas('podium', fn ($podium) => $podium[2]->is($third));
        }
        $third->update(['email' => 'changed@example.test', 'status' => 'suspended']);
        $this->artisan('apex:initialize')->assertSuccessful();
        $this->assertDatabaseCount('users', 3);
        $this->assertDatabaseMissing('users', ['email' => 'farid@example.com']);
        $this->get('/leaderboard')->assertDontSee('Farid Karimov');
    }

    public function test_production_readiness_requires_built_entry_files_and_private_storage(): void
    {
        $site = Storage::fake('installation');
        $this->app->usePublicPath($site->path(''));
        $this->app['env'] = 'production';
        config(['app.release' => str_repeat('a', 40), 'filesystems.disks.local.root' => $site->path('')]);
        $site->put('build/manifest.json', json_encode([
            'resources/css/app.css' => ['file' => 'assets/test.css'],
            'resources/js/app.js' => ['file' => 'assets/test.js'],
        ]));
        $site->put('build/assets/test.css', 'body {}');
        $this->getJson('/ready')->assertStatus(503)->assertJsonPath('ready', false);
        $site->put('build/assets/test.js', 'void 0');
        $this->getJson('/ready')->assertOk()->assertExactJson(['ready' => true, 'revision' => 'aaaaaaaaaaaa'])
            ->assertHeaderMissing('Set-Cookie');
        $site->put('hot', 'http://localhost:5173');
        $this->getJson('/ready')->assertStatus(503);
        $site->delete('hot');
        config(['app.release' => 'private deployment information', 'filesystems.disks.local.root' => $site->path('missing')]);
        $this->getJson('/ready')->assertStatus(503)->assertExactJson(['ready' => false, 'revision' => null]);
    }
}
