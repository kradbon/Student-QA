<?php

namespace Tests\Feature;

use App\Models\Answer;
use App\Models\LearningPath;
use App\Models\Question;
use App\Models\User;
use App\Notifications\PlatformNotification;
use App\Services\Participation;
use App\Services\ReputationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DiscoveryTest extends TestCase
{
    use RefreshDatabase;

    public function test_deep_links_find_the_visible_answer_across_pages_and_sort_orders(): void
    {
        $q = Question::factory()->create();
        $answer = Answer::factory()->create(['question_id' => $q->id, 'body' => 'Earliest response']);
        Answer::factory()->count(20)->create(['question_id' => $q->id]);
        $link = $answer->permalink();
        $this->get("/questions/$q->id")->assertDontSee($answer->body);
        $this->get($link)->assertSee($answer->body)->assertViewHas('answers', fn ($list) => $list->currentPage() === 2 && $list->total() === 21);
        $this->actingAs($answer->author)->get('/student/answers')->assertSee($link);
        $this->get('/student/dashboard')->assertSee($link);
        $this->assertSame($link, PlatformNotification::destination(['url' => "/questions/$q->id#answer-$answer->id"]));
        $q->update(['accepted_answer_id' => $answer->id]);
        $this->get($link)->assertViewHas('answers', fn ($list) => $list->currentPage() === 1);
        $this->get("/questions/$q->id?answers=latest&answer=$answer->id")->assertSee($answer->body)
            ->assertViewHas('answers', fn ($list) => $list->currentPage() === 2);
        $answer->update(['status' => 'hidden']);
        $this->get($link)->assertDontSee($answer->body)->assertViewHas('answers', fn ($list) => $list->total() === 20);
    }

    public function test_admin_metrics_and_export_include_the_entire_selected_day(): void
    {
        $first = Question::factory()->create(['title' => 'Inside start', 'created_at' => '2026-12-01 00:00:00']);
        $last = Question::factory()->create(['title' => 'Inside end', 'created_at' => '2026-12-01 23:59:59']);
        Question::factory()->create(['title' => 'Outside range', 'created_at' => '2026-12-02 00:00:00']);
        Answer::factory()->create(['question_id' => $first->id, 'created_at' => '2026-12-01 00:01:00', 'status' => 'hidden']);
        Answer::factory()->create(['question_id' => $first->id, 'created_at' => '2026-12-01 00:02:00']);
        Answer::factory()->create(['question_id' => $last->id, 'created_at' => '2026-12-02 00:05:59']);
        $dates = '?from=2026-12-01&to=2026-12-01';
        $this->actingAs($first->author)->get('/admin/reports/questions'.$dates)->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'admin']))->get('/admin'.$dates)
            ->assertOk()->assertViewHas('public', 2)->assertViewHas('median', 4);
        $csv = $this->get('/admin/reports/questions'.$dates)->assertOk()->streamedContent();
        $this->assertStringContainsString('Inside start', $csv);
        $this->assertStringContainsString('Inside end', $csv);
        $this->assertStringNotContainsString('Outside range', $csv);
        $this->get('/admin?from=2026-12-02&to=2026-12-01')->assertSessionHasErrors('to');
    }

    public function test_filtered_ranking_keeps_global_rank_and_uses_only_period_deltas(): void
    {
        [$a,$b] = User::factory()->count(2)->create();
        $b->update(['name' => 'Selected member']);
        $points = app(ReputationService::class);
        $points->setEvent($b, 'old', 'vote', 10);
        $this->travel(8)->days();
        $points->setEvent($a, 'new', 'vote', 5);
        $points->setEvent($b, 'old', 'vote', 8);
        foreach (['week' => [-2, 2], 'month' => [8, 1], 'all' => [8, 1]] as $period => [$score,$rank]) {
            $this->get("/leaderboard?period=$period&q=Selected")->assertOk()
                ->assertViewHas('leaders', fn ($list) => $list->sole()->reputation === $score && $list->sole()->leaderboard_rank === $rank);
        }
    }

    public function test_onboarding_and_alerts_are_private_opt_ins_with_independent_limits(): void
    {
        $student = User::factory()->create();
        $q = Question::factory()->create(['body' => "Please help @$student->id @$student->id"]);
        $this->actingAs($student)->post('/student/onboarding', ['topics' => [$q->category_id]])->assertRedirect();
        $this->assertNotNull($student->fresh()->onboarded_at);
        $this->assertTrue($student->followedTopics()->whereKey($q->category_id)->exists());
        $service = app(Participation::class);
        $service->published($q);
        $this->assertDatabaseCount('notifications', 0);
        $this->put('/notifications/preferences', ['mention_alerts' => 1, 'topic_alerts' => 1])->assertRedirect();
        $service->published($q);
        $service->published($q);
        $this->assertSame(2, $student->notifications()->count());
        $this->travel(15)->minutes();
        $service->published($q);
        $this->assertSame(3, $student->notifications()->count());
        $this->travel(1)->day();
        $service->published($q);
        $this->assertSame(5, $student->notifications()->count());
        $this->put('/notifications/preferences')->assertRedirect();
        $this->travel(1)->day();
        $service->published($q);
        $this->assertSame(5, $student->notifications()->count());
    }

    public function test_replacing_a_path_keeps_old_progress_separate_and_respects_prerequisite_visibility(): void
    {
        $editor = User::factory()->create(['role' => 'moderator']);
        $posts = Question::factory()->count(2)->create();
        foreach ($posts as $q) {
            $q->update(['accepted_answer_id' => Answer::factory()->create(['question_id' => $q->id])->id]);
        }
        $create = fn ($name, $options = []) => $this->actingAs($editor)->post('/paths', ['name' => $name, 'steps' => $posts->modelKeys()] + $options)->assertSessionHasNoErrors();
        $create('First steps');
        $first = LearningPath::sole();
        $create('Original');
        $old = LearningPath::latest('id')->first();
        $student = User::factory()->create();
        $this->actingAs($student)->put("/paths/$old->id/progress", ['completed' => 1])->assertRedirect();
        $create('Updated', ['previous_id' => $old->id, 'prerequisite_id' => $first->id]);
        $new = LearningPath::latest('id')->first();
        $this->assertSame(2, $new->version);
        $this->assertDatabaseHas('path_progress', ['learning_path_id' => $old->id, 'completed' => 1]);
        $this->actingAs($student)->put("/paths/$old->id/progress", ['completed' => 2])->assertNotFound();
        $this->get("/paths?focus=$new->id")->assertSee("paths?focus=$first->id")->assertSee('0 / 2')->assertDontSee($old->name);
        $this->actingAs($editor)->patch("/paths/$first->id")->assertRedirect();
        $this->actingAs($student)->get("/paths?focus=$new->id")->assertDontSee($first->name)->assertSee($new->name);
    }
}
