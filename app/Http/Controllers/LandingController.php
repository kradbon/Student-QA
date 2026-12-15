<?php

namespace App\Http\Controllers;

use App\Models\Answer;
use App\Models\Category;
use App\Models\Question;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class LandingController extends Controller
{
    public function __invoke(): View|RedirectResponse
    {
        if (auth()->check()) {
            $dashboard = match (auth()->user()->role) {
                'admin' => 'admin.dashboard',
                'moderator' => 'moderator.dashboard',
                default => 'student.dashboard',
            };

            return redirect()->route($dashboard);
        }

        return view('welcome', [
            'communityStats' => [
                'students' => User::query()->where('role', 'student')->where('status', 'active')->count(),
                'questions' => Question::query()->whereIn('status', ['published', 'closed'])->count(),
                'answers' => Answer::query()->where('status', 'published')->whereHas('question', fn ($q) => $q->publiclyVisible())->count(),
                'categories' => Category::query()->where('is_active', true)->count(),
            ],
            'recentQuestions' => Question::publiclyVisible()->with(['author', 'category'])
                ->withCount(['answers' => fn ($q) => $q->where('status', 'published')])
                ->latest()->orderByDesc('id')->limit(4)->get(),
            'solved' => Question::publiclyVisible()->solved()->with('acceptedAnswer')
                ->latest('updated_at')->first(),
            'topics' => Category::where('is_active', true)
                ->withCount(['questions' => fn ($q) => $q->publiclyVisible()])
                ->orderByDesc('questions_count')->orderBy('name')->limit(6)->get(),
        ]);
    }
}
