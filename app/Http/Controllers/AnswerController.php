<?php

namespace App\Http\Controllers;

use App\Models\Answer;
use App\Models\Question;
use App\Notifications\PlatformNotification;
use App\Services\PlatformSettingsService;
use App\Services\PostAttachments;
use App\Services\PostRevisions;
use App\Services\ReputationService;
use App\Services\VotingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AnswerController extends Controller
{
    public function store(Request $request, Question $question, PlatformSettingsService $settings): RedirectResponse
    {
        abort_unless($request->user()->isRole('student') && $question->status === 'published', 403);
        abort_if($question->user_id === $request->user()->id, 403);
        $uploadMaxKb = max(1024, min(20480, (int) $settings->get('upload_max_mb', '5') * 1024));
        $data = $request->validate([
            'submission_key' => ['sometimes', 'uuid'],
            'body' => ['required', 'string', 'min:10', 'max:20000'],
            'attachments' => ['sometimes', 'array', 'max:3'],
            'attachments.*' => ['file', 'mimes:jpg,jpeg,png,pdf,txt,doc,docx,zip', 'extensions:jpg,jpeg,png,pdf,txt,doc,docx,zip', 'max:'.$uploadMaxKb],
        ]);

        $answer = DB::transaction(function () use ($request, $question, $data): Answer {
            $question = Question::lockForUpdate()->findOrFail($question->id);
            abort_unless($question->status === 'published', 409);
            $answer = $question->answers()->firstOrCreate([
                'user_id' => $request->user()->id,
                'submission_key' => $data['submission_key'] ?? (string) Str::uuid(),
            ], ['body' => $data['body'], 'uses_markdown' => true]);
            if (! $answer->wasRecentlyCreated) {
                return $answer;
            }
            PostAttachments::store($request, $answer);

            return $answer;
        });

        if ($answer->wasRecentlyCreated) {
            app(\App\Services\Participation::class)->mentions($answer);
            $question->author->notify(new PlatformNotification('messages.answer_notification', route('questions.show', $question).'#answer-'.$answer->id, 'answer'));
        }

        return redirect()->route('questions.show', [$question,'answer'=>$answer->id])->with('success', __('messages.answer_submitted'))->with('clear_draft', 'answer-'.$question->id)->withFragment('answer-'.$answer->id);
    }

    public function update(Request $request, Answer $answer): RedirectResponse
    {
        $this->authorize('update', $answer);
        $data = $request->validate([
            'body' => ['required', 'string', 'min:10', 'max:20000'],
            'revision' => ['required', 'string', 'size:64'],
        ]);
        DB::transaction(function () use ($answer, $data, $request) {
            $question = Question::lockForUpdate()->findOrFail($answer->question_id);
            $answer = $question->answers()->lockForUpdate()->findOrFail($answer->id);
            $this->authorize('update', $answer);
            PostRevisions::verify($answer, $data['revision']);
            PostRevisions::edit($answer, $request->user(), function () use ($answer, $data) {
                $answer->revision_number++;
                $answer->update(['body' => $data['body'], 'uses_markdown' => true]);
            });
        });

        return back()->with('success', __('messages.answer_updated'));
    }

    public function destroy(Answer $answer, VotingService $voting, ReputationService $reputation): RedirectResponse
    {
        $this->authorize('delete', $answer);
        $question = $answer->question;
        DB::transaction(function () use ($answer, $question, $voting, $reputation): void {
            $question = Question::lockForUpdate()->findOrFail($question->id);
            $answer = $question->answers()->lockForUpdate()->findOrFail($answer->id);
            if ($question->accepted_answer_id === $answer->id) {
                $question->update(['accepted_answer_id' => null]);
                $reputation->setEvent($answer->author, 'accepted:answer:'.$answer->id, 'accepted_answer', 0, $question->author, $answer);
            }
            $voting->removeVotes($answer);
            \App\Models\StudyItem::retainNotes($answer);
            PostAttachments::onDelete($answer);
            $answer->delete();
        });

        return redirect()->route('questions.show', $question)->with('success', __('messages.answer_deleted'));
    }

    public function accept(Request $request, Answer $answer, ReputationService $reputation): RedirectResponse
    {
        $this->authorize('accept', $answer);
        $question = $answer->question;
        $changed = DB::transaction(function () use ($answer, $question, $request, $reputation): bool {
            $question = Question::query()->whereKey($question->id)->lockForUpdate()->firstOrFail();
            $answer = $question->answers()->lockForUpdate()->findOrFail($answer->id);
            $answer->setRelation('question', $question);
            $this->authorize('accept', $answer);
            $previous = $question->acceptedAnswer;
            if ($previous?->is($answer)) {
                return false;
            }
            if ($previous) {
                $reputation->setEvent($previous->author, 'accepted:answer:'.$previous->id, 'accepted_answer', 0, $request->user(), $previous);
            }
            $question->update(['accepted_answer_id' => $answer->id]);
            $reputation->setEvent($answer->author, 'accepted:answer:'.$answer->id, 'accepted_answer', 15, $request->user(), $answer);

            return true;
        });

        if ($changed) {
            $answer->author->notify(new PlatformNotification('messages.accepted_notification', route('questions.show', $question).'#answer-'.$answer->id, 'accepted_answer'));
        }

        return back()->with('success', __('messages.answer_accepted'));
    }

    public function unaccept(Request $request, Answer $answer, ReputationService $reputation): RedirectResponse
    {
        DB::transaction(function () use ($request, $answer, $reputation): void {
            $question = Question::lockForUpdate()->findOrFail($answer->question_id);
            $answer = $question->answers()->lockForUpdate()->findOrFail($answer->id);
            $answer->setRelation('question', $question);
            $this->authorize('accept', $answer);
            abort_unless($question->accepted_answer_id === $answer->id, 409);
            $question->update(['accepted_answer_id' => null]);
            $reputation->setEvent($answer->author, 'accepted:answer:'.$answer->id, 'accepted_answer', 0, $request->user(), $answer);
        });

        return back();
    }

    public function vote(Request $request, Answer $answer, VotingService $voting): RedirectResponse
    {
        $this->authorize('vote', $answer);
        $data = $request->validate(['value' => ['required', 'integer', Rule::in([-1, 1])]]);
        $voting->toggle($request->user(), $answer, (int) $data['value']);

        return back()->with('success', __('messages.vote_saved'));
    }
}
