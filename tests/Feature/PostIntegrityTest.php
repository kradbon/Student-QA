<?php

namespace Tests\Feature;

use App\Models\Answer;
use App\Models\Question;
use App\Models\User;
use App\Services\PostAttachments;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PostIntegrityTest extends TestCase
{
    use RefreshDatabase;

    public function test_closed_question_stays_closed_across_direct_hide_restore_and_replayed_decisions(): void
    {
        $q = Question::factory()->create(['status' => 'closed']);
        $this->actingAs(User::factory()->create(['role' => 'moderator']));
        $hide = route('moderator.content.action', [$q, 'hide']);
        $token = $q->revisionToken();
        $this->post($hide)->assertConflict();
        $this->post($hide, ['revision' => $token])->assertRedirect();
        $this->assertSame('hidden', $q->fresh()->status);
        $this->get('/moderator/content')->assertSee($q->fresh()->revisionToken());
        $this->post(route('moderator.content.action', [$q, 'restore']), ['revision' => $q->fresh()->revisionToken()])->assertRedirect();
        $this->assertSame('closed', $q->fresh()->status);
        $this->post($hide, ['revision' => $token])->assertConflict();
        $this->assertDatabaseCount('moderation_logs', 2);
        $this->actingAs(User::factory()->create())->post(route('answers.store', $q), ['body' => 'Another new answer'])->assertForbidden();
    }

    public function test_report_review_rechecks_content_and_preserves_closure(): void
    {
        $q = Question::factory()->create();
        $report = $q->reports()->create(['reason' => 'spam', 'user_id' => User::factory()->create()->id]);
        $token = $q->revisionToken();
        $this->actingAs($q->author)->patch(route('questions.close', $q))->assertRedirect();
        $this->actingAs(User::factory()->create(['role' => 'moderator']));
        $this->get('/moderator/queue')->assertOk()->assertSee($q->fresh()->revisionToken());
        $url = route('moderator.reports.review', [$report, 'hide']);
        $this->post($url, ['case_version' => 0, 'revision' => $token])->assertConflict();
        $this->post($url, ['case_version' => 0, 'revision' => $q->fresh()->revisionToken()])->assertRedirect();
        $this->assertSame('actioned', $report->fresh()->status);
        $this->post(route('moderator.content.action', [$q, 'restore']), ['revision' => $q->fresh()->revisionToken()])->assertRedirect();
        $this->assertSame('closed', $q->fresh()->status);
    }

    public function test_edit_comparison_is_private_escaped_and_requires_a_fresh_decision(): void
    {
        $q = Question::factory()->create(['status' => 'closed', 'body' => 'Initial content for comparison.']);
        $history = route('questions.revisions', $q);
        $this->get($history)->assertRedirect(route('login'));
        $change = ['title' => 'Revised question title', 'category_id' => $q->category_id,
            'body' => '<script>unsafe()</script> A correction.', 'revision' => $q->revisionToken()];
        $this->actingAs($q->author)->put(route('questions.update', $q), $change)->assertRedirect();
        $this->assertSame('pending', $q->fresh()->status);
        $this->put(route('questions.update', $q), $change)->assertConflict();
        $this->get($history)->assertOk()->assertSee($q->body)->assertSee($change['body'])->assertDontSee('<script>unsafe', false);
        $this->actingAs(User::factory()->create())->get($history)->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'moderator']))->get($history)->assertOk()->assertSee($q->title);
        $approve = route('moderator.questions.review', [$q, 'approve']);
        $this->post($approve)->assertConflict();
        $this->post($approve, ['case_version' => $q->fresh()->case_version, 'revision' => $q->fresh()->revisionToken()])->assertRedirect();
        $this->assertSame('closed', $q->fresh()->status);
        $this->assertDatabaseCount('post_revisions', 1);
        $this->actingAs($q->author)->delete(route('questions.destroy', $q))->assertRedirect();
        $this->assertDatabaseCount('post_revisions', 0);
    }

    public function test_answer_history_is_separate_and_stale_reports_cannot_hide_revised_answers(): void
    {
        $q = Question::factory()->create();
        $answer = Answer::factory()->create(['question_id' => $q->id]);
        $report = $answer->reports()->create(['reason' => 'spam', 'user_id' => $q->user_id]);
        $change = ['revision' => $answer->fresh()->revisionToken(), 'body' => 'A corrected answer with a reference.'];
        $url = route('answers.revisions', $answer);
        $this->actingAs($answer->author)->put(route('answers.update', $answer), $change)->assertRedirect();
        $this->put(route('answers.update', $answer), $change)->assertConflict();
        $this->get($url)->assertOk()->assertSee($answer->body);
        $this->actingAs($q->author)->get($url)->assertForbidden();
        $this->get(route('questions.revisions', $q))->assertDontSee($answer->body);
        $this->actingAs(User::factory()->create(['role' => 'admin']))->get($url)->assertOk()->assertSee($change['body']);
        $this->post(route('moderator.reports.review', [$report, 'hide']), ['case_version' => 0, ...$change])->assertConflict();
        $this->assertSame('pending', $report->fresh()->status);
        $this->post(route('moderator.answers.action', [$answer, 'hide']))->assertConflict();
        $this->assertSame('published', $answer->fresh()->status);
    }

    public function test_attachment_files_follow_commits_including_question_cascades(): void
    {
        $disk = Storage::fake('local');
        $q = Question::factory()->create();
        $answer = Answer::factory()->create(['question_id' => $q->id]);
        DB::beginTransaction();
        $this->actingAs($answer->author)->post(route('answers.store', $q), [
            'body' => 'This answer will roll back.', 'attachments' => [UploadedFile::fake()->createWithContent('notes.txt', 'notes')],
        ])->assertRedirect();
        $this->assertCount(1, $disk->allFiles());
        DB::rollBack();
        $this->assertEmpty($disk->allFiles());

        foreach (['question-attachments/a.txt' => $q, 'answer-attachments/b.txt' => $answer] as $path => $post) {
            $disk->put($path, 'data');
            $post->attachments()->create(['disk' => 'local', 'path' => $path, 'user_id' => $post->user_id,
                'original_name' => 'notes.txt', 'mime_type' => 'text/plain', 'size' => 4]);
        }
        DB::beginTransaction();
        $this->delete(route('answers.destroy', $answer))->assertRedirect();
        $disk->assertExists('answer-attachments/b.txt');
        DB::rollBack();
        $this->assertDatabaseCount('answer_attachments', 1);
        $this->assertCount(2, $disk->allFiles());
        $this->actingAs($q->author)->delete(route('questions.destroy', $q))->assertRedirect();
        $this->assertEmpty($disk->allFiles());
    }

    public function test_pruning_defaults_to_dry_run_and_skips_recent_referenced_and_unknown_paths(): void
    {
        $disk = Storage::fake('local');
        $q = Question::factory()->create();
        $prefix = 'question-attachments/'.str_repeat('a', 39);
        foreach (['a', 'b', 'c'] as $suffix) {
            $path = $prefix.$suffix.'.txt';
            $disk->put($path, 'text');
            if ($suffix !== 'c') {
                touch($disk->path($path), now()->subDays(2)->timestamp);
            }
        }
        $q->attachments()->create(['disk' => 'local', 'path' => $prefix.'a.txt', 'user_id' => $q->user_id,
            'original_name' => 'notes.txt', 'mime_type' => 'text/plain', 'size' => 4]);
        $this->assertFalse(PostAttachments::removeIfOrphaned('question-attachments/../other.txt'));
        $this->artisan('attachments:prune')->expectsOutputToContain('matched: 1')->assertSuccessful();
        $this->assertCount(3, $disk->allFiles());
        $this->artisan('attachments:prune --apply')->assertSuccessful();
        $disk->assertMissing($prefix.'b.txt');
        $this->assertCount(2, $disk->allFiles());
    }
}
