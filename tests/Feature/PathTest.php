<?php

namespace Tests\Feature;

use App\Models\Answer;
use App\Models\LearningPath;
use App\Models\Question;
use App\Models\User;
use App\Notifications\PlatformNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PathTest extends TestCase
{
    use RefreshDatabase;

    public function test_editor_publishes_only_solved_paths_and_students_explicitly_record_progress(): void
    {
        $editor = User::factory()->create(['role' => 'moderator']);
        $student = User::factory()->create();
        $questions = Question::factory()->count(2)->create();
        $payload = ['name' => 'Foundations', 'steps' => [...$questions->modelKeys(), null, null, null, null]];
        $this->get('/paths')->assertOk();
        $this->actingAs($student)->post('/paths', $payload)->assertForbidden();
        $this->actingAs($editor)->post('/paths', $payload)->assertSessionHasErrors('steps');
        foreach ($questions as $q) {
            $q->update(['accepted_answer_id' => Answer::factory()->create(['question_id' => $q->id])->id]);
        }
        $this->post('/paths', $payload)->assertSessionHasNoErrors()->assertRedirect();
        $path = LearningPath::sole();
        $url = '/paths/'.$path->id;
        $this->actingAs($student)->get('/paths')->assertOk()->assertSeeInOrder($questions->pluck('title')->all());
        $this->assertDatabaseCount('path_progress', 0);
        $this->put($url.'/progress', ['completed' => 2])->assertStatus(409);
        foreach ([1, 1, 2, 1] as $completed) {
            $this->put($url.'/progress', compact('completed'))->assertRedirect();
        }
        $this->assertDatabaseHas('path_progress', ['user_id' => $student->id, 'completed' => 1]);
        $this->patch($url)->assertForbidden();
        $questions[0]->update(['status' => 'hidden']);
        $this->get('/paths')->assertDontSee($path->name);
        $this->put($url.'/progress', ['completed' => 2])->assertNotFound();
        $questions[0]->update(['status' => 'published']);
        $this->actingAs($editor)->patch($url)->assertRedirect();
        $this->get('/paths')->assertDontSee($path->name);
    }

    public function test_notification_settings_are_private_and_account_notices_remain_enabled(): void
    {
        $user = User::factory()->create(['locale' => 'tj']);
        $this->actingAs($user)->put('/notifications/preferences', ['events' => ['answer']])->assertRedirect();
        $this->put('/notifications/preferences', ['events' => ['moderation']])->assertSessionHasErrors('events.0');
        $user->refresh();
        $user->notify(new PlatformNotification('messages.vote_notification', '/notifications', 'vote'));
        $user->notify(new PlatformNotification('messages.answer_notification', '/notifications', 'answer'));
        $user->notify(new PlatformNotification('messages.account_admin_update_notice', '/profile', 'account_status'));
        $this->assertSame(2, $user->notifications()->count());
        $this->get('/notifications')->assertOk()->assertSee(__('messages.answer_notification', [], 'tj'));
    }

    public function test_admin_account_changes_are_logged_and_csv_escapes_formulas(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $target = User::factory()->create(['name' => '=2+3']);
        $this->actingAs($admin)->patch(route('admin.users.update', $target), ['role' => 'moderator', 'status' => 'active'])->assertRedirect();
        $this->assertTrue($target->fresh()->isRole('moderator'));
        $this->assertDatabaseHas('moderation_logs', ['moderator_id' => $admin->id, 'action' => 'admin_account_update']);
        $this->patch(route('admin.users.update', $admin), ['role' => 'student', 'status' => 'active'])->assertSessionHas('error');
        $this->assertStringContainsString("'=2+3", $this->get('/admin/reports/users')->streamedContent());
    }
}
