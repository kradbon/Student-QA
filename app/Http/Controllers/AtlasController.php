<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Question;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AtlasController extends Controller
{
    public function index(Request $request): View
    {
        $data = $request->validate(['topic' => ['nullable', 'integer', 'min:1']]);
        $topics = Category::where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $focus = isset($data['topic']) ? $topics->find($data['topic']) : $topics->first();
        abort_if(isset($data['topic']) && ! $focus, 404);
        $links = collect();
        $open = collect();
        $counts = [];
        $following = false;
        if ($focus) {
            $questions = Question::publiclyVisible()->inTopic($focus->id);
            $unanswered = (clone $questions)->openGap();
            $counts = [
                'messages.questions' => (clone $questions)->count(),
                'study.solved' => (clone $questions)->solved()->count(),
                'study.gap' => (clone $unanswered)->count(),
                'topics.stale' => (clone $unanswered)->where('created_at', '<=', now()->subDays(30))->count(),
            ];
            $open = $unanswered->oldest()->limit(5)->get(['id', 'title', 'created_at']);
            $sample = $questions->whereHas('topics')->with('topics:id,name')->latest('id')->limit(100)->get(['id', 'category_id']);
            $weights = $sample->flatMap(fn ($post) => $post->topics->pluck('id')->push($post->category_id)->unique())->countBy();
            $links = $topics->filter(fn ($topic) => ! $topic->is($focus) && isset($weights[$topic->id]))
                ->map(fn ($topic) => ['topic' => $topic, 'weight' => $weights[$topic->id]])
                ->sortByDesc('weight')->take(6)->values();
            $following = $request->user()?->isRole('student') && $request->user()->followedTopics()->whereKey($focus->id)->exists();
        }

        return view('community.atlas', compact('topics', 'focus', 'links', 'open', 'counts', 'following'));
    }

    public function follow(Request $request, Category $category): RedirectResponse
    {
        abort_unless($category->is_active || $request->isMethod('delete'), 404);
        $keys = ['user_id' => $request->user()->id, 'category_id' => $category->id];
        if ($request->isMethod('delete')) {
            DB::table('topic_follows')->where($keys)->delete();
        } else {
            DB::table('topic_follows')->upsert([$keys], ['user_id', 'category_id'], ['category_id']);
        }

        return back()->with('success', __('topics.preferences'));
    }
}
