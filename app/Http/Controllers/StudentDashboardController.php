<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Question;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StudentDashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        $gaps = Question::openGap()->followedBy($user)->where('user_id', '!=', $user->id)
            ->with('category')->oldest()->limit(5)->get();
        $expertise = Question::publiclyVisible()->solved()
            ->whereHas('acceptedAnswer', fn ($q) => $q->where('user_id', $user->id))
            ->whereIn('category_id', $gaps->pluck('category_id'))->distinct()->pluck('category_id');

        return view('dashboards.student', [
            'gaps' => $gaps->sortByDesc(fn ($gap) => $expertise->contains($gap->category_id)),
            'expertise' => $expertise,
            'choices' => $user->onboarded_at ? [] : Category::where('is_active', true)->orderBy('name')->get(),
            'questions' => $user->questions()->with('category')->latest()->take(5)->get(),
            'answers' => $user->answers()->whereHas('question', fn ($q) => $q->publiclyVisible())->with('question')->latest()->take(5)->get(),
            'saved' => $user->studyItems()->available()->with('question')->latest('updated_at')->take(3)->get(),
            'due' => $user->studyItems()->available()->due()->count(),
            'questionCount' => $user->questions()->count(),
            'answerCount' => $user->answers()->count(),
            'notifications' => $user->notifications()->latest()->take(5)->get(),
            'reputationActivity' => $user->reputationTransactions()->latest()->take(8)->get(),
        ]);
    }

    public function onboard(Request $request): RedirectResponse
    {
        $data = $request->validate(['topics' => ['sometimes', 'array', 'max:5'], 'topics.*' => ['integer', 'distinct', 'exists:categories,id,is_active,1']]);
        $student = $request->user();
        if (! $request->boolean('skip')) {
            $student->followedTopics()->syncWithoutDetaching($data['topics'] ?? []);
        }
        $student->onboarded_at = now();
        $student->save();

        return back()->with('success', __('topics.preferences'));
    }

    public function questions(Request $request): View
    {
        return view('dashboards.my-questions', [
            'questions' => $request->user()->questions()->with('category')->latest()->paginate(15),
        ]);
    }

    public function answers(Request $request): View
    {
        return view('dashboards.my-answers', [
            'answers' => $request->user()->answers()->whereHas('question', fn ($q) => $q->publiclyVisible())->with('question')->latest()->paginate(15),
        ]);
    }
}
