<?php

namespace Tests\Feature;

use App\Models\Answer;
use App\Models\Category;
use App\Models\Question;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AtlasTest extends TestCase
{
    use RefreshDatabase;

    public function test_graph_and_search_use_public_cross_topic_questions_only(): void
    {
        $this->get('/atlas')->assertOk();
        [$first, $second] = Category::factory()->count(2)->create(['is_active' => true]);
        $student = User::factory()->create();
        $this->actingAs($student)->post('/questions', [
            'category_id' => $first->id, 'topics' => [$second->id], 'content_language' => 'tj',
            'title' => 'A question about two subjects', 'body' => 'An example with two subjects for the atlas.',
        ])->assertRedirect();
        $post = $student->questions()->sole();
        $url = route('atlas', ['topic' => $first->id]);
        $this->get($url)->assertOk()->assertViewHas('links', fn ($links) => $links->isEmpty());
        $post->update(['status' => 'published']);
        $this->get($url)->assertOk()->assertViewHas('links', fn ($links) => $links->sole()['weight'] === 1)->assertSee($post->title);
        $this->get(route('questions.index', ['category' => $second->id, 'language' => 'tj']))->assertSee($post->title);
        $this->get(route('questions.index', ['q' => $second->name]))->assertSee($post->title);
        $this->get('/questions?language=ru')->assertDontSee($post->title);
        $post->update(['status' => 'hidden']);
        $this->get($url)->assertDontSee($post->title)->assertViewHas('links', fn ($links) => $links->isEmpty());
        $this->get('/atlas?topic=99999')->assertNotFound();
    }

    public function test_follow_is_idempotent_and_dashboard_routing_is_opt_in(): void
    {
        $student = User::factory()->create();
        $post = Question::factory()->create();
        $other = Question::factory()->create(['category_id' => $post->category_id]);
        $answer = Answer::factory()->create(['user_id' => $student->id, 'question_id' => $other->id]);
        $other->update(['accepted_answer_id' => $answer->id]);
        $url = route('topics.follow', $post->category);
        $this->actingAs(User::factory()->create(['role' => 'moderator']))->put($url)->assertForbidden();
        $this->actingAs($student)->get('/student/dashboard')->assertDontSee($post->title);
        $this->put($url)->assertRedirect();
        $this->put($url)->assertRedirect();
        $this->assertDatabaseCount('topic_follows', 1);
        $this->get('/questions?sort=followed')->assertOk()->assertSee($post->title);
        $this->get('/student/dashboard')->assertSee($post->title)->assertSee(__('topics.expert'));
        $this->delete($url)->assertRedirect();
        $this->get('/student/dashboard')->assertDontSee($post->title);
    }
}
