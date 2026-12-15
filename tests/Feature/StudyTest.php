<?php

namespace Tests\Feature;

use App\Models\Answer;
use App\Models\Question;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudyTest extends TestCase
{
    use RefreshDatabase;

    public function test_students_can_save_edit_export_review_and_remove_a_private_item(): void
    {
        $owner = User::factory()->create();
        $question = Question::factory()->create();
        $answer = Answer::factory()->create(['question_id' => $question->id]);
        $this->actingAs($owner)->get('/study')->assertOk()->assertSee(__('study.empty'));
        foreach ([1, 2] as $attempt) {
            $this->put(route('study.store', $question), ['answer_id' => $answer->id])->assertRedirect();
        }
        $item = $owner->studyItems()->sole();
        $url = '/study/'.$item->id;
        $this->patch($url, ['prompt' => 'Missing other side', 'solution' => ''])->assertSessionHasErrors('solution');
        $this->patch($url, ['folder' => 'Math', 'prompt' => 'What is 3 + 5?', 'solution' => 'Eight', 'note' => '<b>private</b>', 'position' => 3])->assertRedirect();
        $this->get('/study?folder=Math')->assertOk()->assertSee('<b>private</b>')->assertDontSee('<b>private</b>', false);
        $this->get('/study?folder=Other')->assertDontSee('Eight');
        $data = json_decode($this->get('/study/export')->streamedContent(), true);
        $this->assertSame('Math', $data[0]['folder']);
        $this->assertStringEndsWith('#answer-'.$answer->id, $data[0]['source']);
        $this->get('/study/review')->assertOk()->assertSee('Eight');
        $this->post($url.'/grade', ['grade' => 'again'])->assertRedirect();
        $this->post($url.'/grade', ['grade' => 'again'])->assertStatus(409);
        $this->get('/study/review')->assertDontSee('Eight');
        $this->travel(10)->minutes();
        $this->post($url.'/grade', ['grade' => 'remembered'])->assertRedirect();
        $this->assertSame(1, $item->fresh()->interval_days);
        $this->travel(1)->day();
        $this->post($url.'/grade', ['grade' => 'remembered'])->assertRedirect();
        $this->assertSame(2, $item->fresh()->interval_days);
        $this->patch($url, ['prompt' => null, 'solution' => null])->assertRedirect();
        $this->assertNull($item->fresh()->due_at);
        $this->delete($url)->assertRedirect();
        $this->assertDatabaseCount('study_items', 0);
    }

    public function test_hidden_sources_cross_question_references_and_other_users_are_excluded(): void
    {
        $owner = User::factory()->create();
        $answer = Answer::factory()->create();
        $question = $answer->question;
        $this->get('/study')->assertRedirect(route('login'));
        foreach (['moderator', 'admin'] as $role) {
            $this->actingAs(User::factory()->create(compact('role')))->get('/study')->assertForbidden();
            $this->get('/study/export')->assertForbidden();
        }
        $this->actingAs($owner)->put(route('study.store', Question::factory()->create()), ['answer_id' => $answer->id])->assertNotFound();
        $this->put(route('study.store', $question), ['answer_id' => $answer->id])->assertRedirect();
        $item = $owner->studyItems()->sole();
        $url = '/study/'.$item->id;
        $this->patch($url, ['prompt' => 'Private card', 'solution' => 'Private solution']);
        $this->actingAs(User::factory()->create())->get('/study')->assertDontSee('Private card');
        $this->patch($url)->assertNotFound();
        $this->delete($url)->assertNotFound();
        $this->post($url.'/grade', ['grade' => 'again'])->assertNotFound();
        $this->assertSame('[]', $this->get('/study/export')->streamedContent());
        $answer->update(['status' => 'hidden']);
        $this->actingAs($owner)->get('/study/review')->assertDontSee('Private card');
        $this->assertSame('[]', $this->get('/study/export')->streamedContent());
        $answer->update(['status' => 'published']);
        $question->update(['status' => 'pending']);
        $this->get('/study')->assertDontSee('Private card');
        $this->put(route('study.store', $question))->assertNotFound();
        $question->update(['status' => 'closed']);
        $this->get('/study/review')->assertSee('Private card');
        $this->put(route('study.store', $question))->assertRedirect();
        $this->assertDatabaseCount('study_items', 2);
    }
}
