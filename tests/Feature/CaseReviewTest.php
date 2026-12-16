<?php

namespace Tests\Feature;

use App\Models\Question;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CaseReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_confirmed_bulk_review_rolls_back_every_decision_on_a_conflict(): void
    {
        $posts = Question::factory()->count(2)->create(['status' => 'pending']);
        $payload = ['decision' => 'approve', 'note' => 'Reviewed for clarity', 'selected' => $posts->modelKeys(),
            'entries' => $posts->mapWithKeys(fn ($q) => [$q->id => ['version' => 0, 'revision' => $q->revisionToken()]])->all()];
        $this->actingAs($posts[0]->author)->post('/moderator/bulk', $payload)->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'moderator']))
            ->post('/moderator/bulk', $payload)->assertSessionHasErrors('confirm');
        $payload['confirm'] = '1';
        $id = $posts[1]->id;
        $this->post("/moderator/cases/question/$id", ['action' => 'claim', 'case_version' => 0])->assertRedirect();
        $this->post('/moderator/bulk', $payload)->assertConflict();
        $this->assertSame(2, Question::where('status', 'pending')->count());
        $this->assertDatabaseCount('notifications', 0);
        $this->assertDatabaseCount('moderation_logs', 1);
        $payload['entries'][$id]['version'] = 1;
        $this->post('/moderator/bulk', $payload)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(2, Question::publiclyVisible()->count());
        $this->assertDatabaseCount('notifications', 2);
        $this->assertNull($posts[1]->fresh()->assigned_to);
        $this->post('/moderator/bulk', $payload)->assertConflict();
    }

    public function test_escalation_survives_edits_and_re_review_uses_fresh_case_versions(): void
    {
        $q = Question::factory()->create(['status' => 'pending']);
        [$mod,$other] = User::factory()->count(2)->create(['role' => 'moderator']);
        $admin = User::factory()->create(['role' => 'admin']);
        $case = "/moderator/cases/question/$q->id";
        $review = "/moderator/questions/$q->id";
        $this->actingAs($mod)->post("$review/approve", ['revision' => $q->revisionToken()])->assertConflict();
        $this->post($case, ['action' => 'claim', 'case_version' => 0])->assertRedirect();
        $this->actingAs($other)->post($case, ['action' => 'release', 'case_version' => 1])->assertConflict();
        $this->actingAs($mod)->post($case, ['action' => 'escalate', 'case_version' => 1])->assertSessionHasErrors('note');
        $this->post($case, ['action' => 'escalate', 'case_version' => 1, 'note' => 'Needs administrator'])->assertRedirect();
        $edit = fn () => $this->actingAs($q->author)->put("/questions/$q->id", [
            'revision' => $q->fresh()->revisionToken(), 'category_id' => $q->category_id,
            'title' => 'Updated title for this submission', 'body' => 'Updated text with context and an example.',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $edit();
        $this->actingAs($admin)->post($case, ['action' => 'claim', 'case_version' => 2])->assertConflict();
        $decision = ['case_version' => 3, 'revision' => $q->fresh()->revisionToken()];
        $this->actingAs($mod)->post("$review/approve", $decision)->assertForbidden();
        $this->actingAs($admin)->post("$review/reject", $decision)->assertSessionHasErrors('note');
        $this->post("$review/reject", $decision + ['note' => 'Clarify the question'])->assertRedirect();
        $this->assertSame('rejected', $q->fresh()->status);
        $edit();
        $this->actingAs($mod)->post("$review/approve", $decision)->assertConflict();
        $this->post("$review/approve", ['case_version' => 5, 'revision' => $q->fresh()->revisionToken()])->assertRedirect();
        $this->assertSame('published', $q->fresh()->status);
    }

    public function test_report_decision_clears_assignment_even_if_the_post_disappears(): void
    {
        $q = Question::factory()->create();
        $report = $q->reports()->create(['user_id' => User::factory()->create()->id, 'reason' => 'spam']);
        $mod = User::factory()->create(['role' => 'moderator']);
        $this->actingAs($mod)->post("/moderator/cases/report/$report->id", ['action' => 'claim', 'case_version' => 0])->assertRedirect();
        $q->delete();
        $url = "/moderator/reports/$report->id/dismiss";
        $this->get('/moderator/queue')->assertOk()->assertSee('value="deleted"', false);
        $this->post($url, ['case_version' => 0, 'revision' => 'deleted'])->assertConflict();
        $this->post($url, ['case_version' => 1, 'revision' => 'deleted'])->assertRedirect();
        $this->assertDatabaseHas('reports', ['id' => $report->id, 'reviewed_by' => $mod->id, 'status' => 'dismissed', 'assigned_to' => null, 'case_version' => 2]);
    }
}
