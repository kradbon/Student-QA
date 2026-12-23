<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Question;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DatabaseUploadsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['filesystems.database_uploads' => true]);
        Storage::fake('local');
        Storage::fake('public');
    }

    public function test_attachments_keep_their_parent_permissions_and_are_deleted_with_the_thread(): void
    {
        [$author, $peer] = User::factory()->count(2)->create();
        $this->actingAs($author)->post(route('questions.store'), [
            'category_id' => Category::factory()->create()->id,
            'title' => 'What does this example print?',
            'body' => 'I need help understanding this program.',
            'attachments' => [UploadedFile::fake()->createWithContent('example.txt', 'private source')],
        ])->assertSessionHasNoErrors();
        $question = Question::sole();
        $file = $question->attachments()->sole();
        $this->assertSame('database', $file->disk);
        $url = route('attachments.question', $file);
        $this->get($url)->assertDownload('example.txt')->assertStreamedContent('private source');
        $this->actingAs($peer)->get($url)->assertForbidden();
        $question->update(['status' => 'published']);
        $this->post(route('answers.store', $question), [
            'body' => 'Look at this solution.',
            'attachments' => [UploadedFile::fake()->createWithContent('result.txt', 'correct answer')],
        ])->assertSessionHasNoErrors();
        $answer = $question->answers()->sole();
        $responseUrl = route('attachments.answer', $answer->attachments()->sole());
        $this->actingAs($author)->get($responseUrl)->assertStreamedContent('correct answer');
        $answer->update(['status' => 'hidden']);
        $this->get($responseUrl)->assertForbidden();
        $this->assertDatabaseCount('upload_contents', 2);
        $this->assertEmpty(Storage::disk('local')->allFiles());
        $this->delete(route('questions.destroy', $question))->assertRedirect();
        $this->assertDatabaseCount('upload_contents', 0);
    }

    public function test_avatar_is_separate_from_attachments_and_removed_on_replacement_or_closure(): void
    {
        $user = User::factory()->create(['password' => 'secret-password']);
        $profile = ['name' => $user->name, 'email' => $user->email, 'locale' => 'ru'];
        $this->actingAs($user);
        foreach (['first.png', 'next.png'] as $name) {
            $avatar = UploadedFile::fake()->image($name);
            $this->put(route('profile.update'), $profile + ['avatar' => $avatar])->assertSessionHasNoErrors();
            $url = '/storage/'.$user->refresh()->avatar_path;
            $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/png')->assertContent($avatar->get());
            $this->assertDatabaseCount('upload_contents', 1);
            if (isset($previous)) {
                $this->get($previous)->assertNotFound();
            }
            $previous = $url;
        }
        $this->assertEmpty(Storage::disk('public')->allFiles());
        $this->post(route('account.manage'), [
            'action' => 'close', 'confirm' => '1', 'current_password' => 'secret-password',
        ])->assertSessionHasNoErrors();
        $this->get($url)->assertNotFound();
        $this->assertDatabaseCount('upload_contents', 0);
    }

    public function test_multiple_files_share_the_request_budget(): void
    {
        $question = Question::factory()->create();
        $this->actingAs(User::factory()->create())->post(route('answers.store', $question), [
            'body' => 'This should exceed the total upload limit.',
            'attachments' => [
                UploadedFile::fake()->create('one.pdf', 3072),
                UploadedFile::fake()->create('two.pdf', 1025),
            ],
        ])->assertSessionHasErrors('attachments');
        $this->assertDatabaseCount('upload_contents', 0);
    }

    public function test_database_readiness_works_without_a_local_disk_and_detects_missing_schema(): void
    {
        config(['filesystems.disks.local.root' => '/missing', 'session.driver' => 'database', 'cache.default' => 'database']);
        $this->getJson('/ready')->assertOk()->assertJsonPath('ready', true);
        Schema::drop('upload_contents');
        $this->getJson('/ready')->assertStatus(503)->assertJsonPath('ready', false);
    }
}
