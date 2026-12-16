<?php

namespace Tests\Feature;

use App\Models\Answer;
use App\Models\Question;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StudyPrivacyTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_cards_require_two_opt_ins_and_never_expose_notes_hints_or_email(): void
    {
        $q = Question::factory()->create();
        $student = User::factory()->create();
        $viewer = User::factory()->create();
        $url = "/users/$student->id";
        $this->get($url)->assertNotFound();
        $this->actingAs($student)->put("/study/questions/$q->id")->assertRedirect();
        $item = $student->studyItems()->sole();
        $card = ['prompt' => 'Shared prompt', 'solution' => 'Shared response', 'hint' => 'Secret hint', 'note' => 'Secret note', 'share_card' => 1];
        $this->patch("/study/$item->id", $card)->assertRedirect();
        $this->assertFalse((bool) $item->fresh()->share_card);
        $profile = $student->only(['name', 'email', 'locale']) + ['current_password' => '', 'password' => ''];
        $this->put('/profile', $profile + ['public_profile' => 1])->assertSessionHasNoErrors();
        $this->actingAs($viewer)->get($url)->assertOk()->assertDontSee('Shared prompt');
        $this->actingAs($student)->patch("/study/$item->id", $card)->assertRedirect();
        $this->get('/study/review')->assertSee('Secret hint');
        $this->actingAs($viewer)->get($url)->assertSee('Shared prompt')->assertSee('Shared response')
            ->assertDontSee('Secret note')->assertDontSee('Secret hint')->assertDontSee($student->email);
        $q->update(['status' => 'hidden']);
        $this->get($url)->assertDontSee('Shared prompt');
        $this->actingAs($student)->put('/profile', $profile)->assertSessionHasNoErrors();
        $this->assertFalse((bool) $item->fresh()->share_card);
        $this->actingAs($viewer)->get($url)->assertNotFound();
    }

    public function test_folder_changes_are_scoped_and_deletion_preserves_only_private_notes(): void
    {
        $q = Question::factory()->create();
        $answer = Answer::factory()->create(['question_id' => $q->id]);
        [$student,$other] = User::factory()->count(2)->create();
        foreach ([$student, $other] as $owner) {
            $this->actingAs($owner)->put("/study/questions/$q->id", ['answer_id' => $answer->id])->assertRedirect();
            $item = $owner->studyItems()->sole();
            $this->patch("/study/$item->id", ['folder' => 'Lab', 'note' => "Private $owner->id", 'prompt' => 'Old card', 'solution' => 'Removed solution'])->assertRedirect();
        }
        $this->actingAs($student)->patch('/study/folder', ['folder' => 'Lab', 'name' => 'Class'])->assertRedirect('/study?folder=Class');
        $this->assertSame('Lab', $other->studyItems()->sole()->folder);
        $this->patch('/study/folder', ['folder' => 'Class', 'name' => ''])->assertRedirect('/study');
        $this->assertNull($student->studyItems()->sole()->folder);
        $this->actingAs($answer->author)->delete("/answers/$answer->id")->assertRedirect();
        $this->assertDatabaseCount('retained_notes', 2);
        $this->assertDatabaseCount('study_items', 0);
        $note = DB::table('retained_notes')->where('user_id', $student->id)->sole();
        $this->actingAs($other)->delete("/study/notes/$note->id")->assertNotFound();
        $this->actingAs($student)->get('/study')->assertSee("Private $student->id")->assertDontSee("Private $other->id");
        $export = $this->get('/study/export')->streamedContent();
        $this->assertSame([['source' => null, 'note' => "Private $student->id"]], json_decode($export, true, flags: JSON_THROW_ON_ERROR));
        $this->delete("/study/notes/$note->id")->assertRedirect();
        $this->assertDatabaseCount('retained_notes',1);
    }
}
