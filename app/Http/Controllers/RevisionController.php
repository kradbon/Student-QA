<?php

namespace App\Http\Controllers;

use App\Models\Answer;
use App\Models\Question;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RevisionController extends Controller
{
    public function question(Question $question): View
    {
        $this->authorize('history', $question);

        return $this->history($question);
    }

    public function answer(Answer $answer): View
    {
        $this->authorize('history', $answer);
        $this->authorize('view', $answer->question);

        return $this->history($answer->question, $answer);
    }

    private function history(Question $question, ?Answer $answer = null): View
    {
        $revisions = DB::table('post_revisions')
            ->leftJoin('users', 'users.id', '=', 'post_revisions.editor_id')
            ->where('question_id', $question->id)->where('answer_id', $answer?->id)
            ->orderByDesc('post_revisions.id')
            ->simplePaginate(5, ['changes', 'post_revisions.created_at', 'users.name']);

        return view('questions.revisions', compact('question', 'answer', 'revisions'));
    }
}
