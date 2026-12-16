<?php

namespace Tests\Feature;

use App\Models\Answer;
use App\Models\Question;
use App\Models\User;
use App\Notifications\PlatformNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class BoundaryTest extends TestCase
{
    use RefreshDatabase;

    public function test_download_and_report_require_both_levels_of_visibility(): void
    {
        Storage::fake('local');
        $q = Question::factory()->create();
        $a = Answer::factory()->create(['question_id' => $q->id, 'status' => 'hidden']);
        $file = $a->attachments()->create(['user_id' => $a->user_id, 'disk' => 'local', 'path' => 'answer-attachments/test.pdf', 'original_name' => 'test.pdf', 'mime_type' => 'application/pdf', 'size' => 3]);
        Storage::disk('local')->put($file->path, 'abc');
        $url = route('attachments.answer', $file);
        $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
        $a->update(['status' => 'published']);
        $this->get($url)->assertDownload('test.pdf')->assertHeader('X-Content-Type-Options', 'nosniff');
        $file->update(['path' => 'answer-attachments/../test.pdf']);
        $this->get($url)->assertNotFound();
        $q->update(['status' => 'hidden']);
        $this->get($url)->assertForbidden();
        $this->post('/reports', ['type' => 'answer', 'id' => $a->id, 'reason' => 'spam'])->assertNotFound();
    }

    public function test_upload_requires_an_allowed_extension_and_create_route_is_reachable(): void
    {
        Storage::fake('local');
        $q = Question::factory()->create();
        $this->actingAs(User::factory()->create())->get('/questions/create')->assertOk();
        $this->post(route('answers.store', $q), ['body' => 'This is a test answer.', 'attachments' => [UploadedFile::fake()->create('fake.exe', 10, 'application/pdf')]])
            ->assertSessionHasErrors('attachments.0');
        $this->assertDatabaseCount('answers', 0);
    }

    public function test_acceptance_retries_switches_and_reversals_preserve_balances_and_history(): void
    {
        $q = Question::factory()->create();
        [$one, $two] = Answer::factory()->count(2)->create(['question_id' => $q->id]);
        $this->actingAs($q->author);
        foreach ([$one, $one, $two] as $answer) {
            $this->post(route('answers.accept', $answer))->assertRedirect();
        }
        $this->assertSame(0, $one->author->fresh()->reputation);
        $this->assertSame(15, $two->author->fresh()->reputation);
        $this->assertSame(1, $one->author->notifications()->count());
        $this->assertDatabaseCount('reputation_changes', 3);
        $this->assertDatabaseHas('reputation_changes', ['previous_points' => 15, 'delta' => -15]);
        $this->delete(route('answers.unaccept', $one))->assertStatus(409);
        $this->delete(route('answers.unaccept', $two))->assertRedirect();
        $this->assertSame(0, $two->author->fresh()->reputation);
        $this->assertNull($q->fresh()->accepted_answer_id);
    }

    public function test_notifications_are_private_and_links_stay_local(): void
    {
        $user = User::factory()->create();
        $user->notify(new PlatformNotification('Test', 'https://example.org/private', 'vote'));
        $url = route('notifications.read', $user->notifications()->first());
        $this->actingAs(User::factory()->create())->post($url)->assertNotFound();
        $this->actingAs($user)->post($url)->assertRedirect(route('notifications.index'));
    }

    public function test_multilingual_literal_search_and_solved_filter_respect_visibility(): void
    {
        $q = Question::factory()->create(['title' => 'ҒӢҚӮҲҶ дар PHP', 'body' => 'Пример строки 100%']);
        $q->category->update(['name' => 'Математика']);
        $answer = Answer::factory()->create(['question_id' => $q->id]);
        $q->update(['accepted_answer_id' => $answer->id]);
        $hidden = Question::factory()->create(['title' => 'Hidden post', 'body' => $q->body, 'status' => 'hidden']);
        foreach (['ғӣқӯҳҷ', 'ПРИМЕР', 'php', 'математик', '%'] as $query) {
            $this->get(route('questions.index', ['q' => $query]))->assertOk()->assertSee($q->title)->assertDontSee($hidden->title);
        }
        $this->get('/questions?sort=solved')->assertSee($q->title);
        $answer->update(['status' => 'hidden']);
        $this->get('/questions?sort=solved')->assertDontSee($q->title);
        $this->get('/')->assertDontSee($answer->body);
    }

    public function test_preview_and_published_markdown_reject_raw_html_external_images_and_unsafe_links(): void
    {
        $body = "**Proof**\n\n<script>alert(1)</script>\n\n[test](javascript:alert(1))\n\n![img](https://example.org/img.png)\n\n~~~\n<x>\n~~~";
        $q = Question::factory()->create(['body' => $body, 'uses_markdown' => true]);
        $this->actingAs(User::factory()->create());
        $html = $this->postJson('/questions/preview', compact('body'))->assertOk()->json('html');
        $this->assertStringContainsString('<strong>Proof</strong>', $html);
        $this->assertStringContainsString('&lt;x&gt;', $html);
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringNotContainsString('javascript:', $html);
        $this->assertStringNotContainsString('<img', $html);
        $this->get(route('questions.show', $q))->assertSee($html, false);
    }

    public function test_retries_with_a_submission_key_create_one_post_and_notify_once(): void
    {
        $student = User::factory()->create();
        $q = Question::factory()->create();
        $key = (string) Str::uuid();
        $payload = ['submission_key' => $key, 'body' => 'A sufficiently long answer or question body.'];
        foreach ([1, 2] as $try) {
            $this->actingAs($student)->post('/questions', $payload + ['category_id' => $q->category_id, 'title' => 'How do I solve this problem?'])->assertRedirect();
            $this->post(route('answers.store', $q), $payload)->assertRedirect();
        }
        $this->assertSame(1, $student->questions()->count());
        $this->assertSame(1, $student->answers()->count());
        $this->assertSame(1, $q->author->notifications()->count());
    }

    public function test_stale_review_cannot_approve_a_changed_question(): void
    {
        $post = Question::factory()->create(['status' => 'pending']);
        $revision = $post->revisionToken();
        $post->update(['body' => 'Different content submitted for review.']);
        $moderator = User::factory()->create(['role' => 'moderator']);
        $this->actingAs($moderator)->post(route('moderator.questions.review', [$post, 'approve']), ['case_version' => 0, 'revision' => $revision])->assertStatus(409);
        $this->assertSame('pending', $post->fresh()->status);
    }

    public function test_private_pages_disable_caching_and_use_nonce_protected_scripts(): void
    {
        $response = $this->actingAs(User::factory()->create())->get('/study')->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('X-Request-ID');
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertStringContainsString("'nonce-", $response->headers->get('Content-Security-Policy'));
    }

    public function test_new_translation_catalogues_have_the_same_nonempty_keys(): void
    {
        foreach (['study', 'paths', 'topics', 'errors', 'revisions', 'apex', 'landing', 'validation'] as $catalogue) {
            $english = require resource_path("lang/en/$catalogue.php");
            foreach (['ru', 'tj'] as $locale) {
                $messages = require resource_path("lang/$locale/$catalogue.php");
                $this->assertSame(array_keys($english), array_keys(array_filter($messages)));
            }
        }
    }
}
