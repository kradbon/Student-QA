<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Question;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CommunityController extends Controller
{
    public function leaderboard(Request $request): View
    {
        $period = $request->validate(['period' => ['nullable', 'in:week,month,all'], 'q' => ['nullable', 'string', 'max:120']])['period'] ?? 'all';
        $search = trim((string) $request->query('q', ''));
        $scores = User::where('role', 'student')->where('status', 'active')->select('id', 'name', 'avatar_path', 'role');
        if ($period === 'all') {
            $scores->addSelect('reputation');
        } else {
            $changes = DB::table('reputation_changes as c')
                ->join('reputation_transactions as t', 'c.transaction_id', '=', 't.id')
                ->whereColumn('t.user_id', 'users.id')->where('c.created_at', '>=', now()->subDays($period === 'week' ? 7 : 30))
                ->selectRaw('COALESCE(SUM(c.delta),0)');
            $scores->selectSub($changes, 'reputation');
        }
        $ranked = User::fromSub($scores, 'scores')->selectRaw('scores.*, ROW_NUMBER() OVER (ORDER BY reputation DESC, name, id) AS leaderboard_rank');
        $all = User::fromSub($ranked, 'ranked')->orderBy('leaderboard_rank');
        $podium = (clone $all)->limit(3)->get();
        $myRank = $request->user()?->isRole('student') ? (clone $all)->where('id', $request->user()->id)->value('leaderboard_rank') : null;
        $leaders = $all->when($search !== '', fn ($q) => $q->where('name', 'like', '%'.$search.'%'))->paginate(20)->withQueryString();

        return view('community.leaderboard', [
            'period' => $period,
            'podium' => $podium,
            'leaders' => $leaders,
            'search' => $search,
            'myRank' => $myRank,
        ]);
    }

    public function tags(Request $request): View
    {
        $query = Category::query()->where('is_active', true)
            ->withCount(['questions' => fn ($builder) => $builder->whereIn('status', ['published', 'closed'])]);

        if ($search = trim((string) $request->query('q', ''))) {
            $query->where('name', 'like', '%'.$search.'%');
        }

        return view('community.tags', ['categories' => $query->orderBy('name')->paginate(24)->withQueryString()]);
    }

    public function profile(User $member): View
    {
        abort_unless($member->status === 'active' && $member->public_profile, 404);
        $posts = $member->questions()->publiclyVisible()->latest('id')->paginate(10);
        $accepted = Question::publiclyVisible()->solved()->whereHas('acceptedAnswer', fn ($q) => $q->where('user_id', $member->id))->count();
        $cards = $member->studyItems()->available()->where('share_card', true)->whereNotNull('prompt')->latest('id')->limit(10)->get(['prompt', 'solution']);

        return view('community.profile', compact('member', 'posts', 'accepted', 'cards'));
    }

    public function users(Request $request): View
    {
        $query = User::query()->where('status', 'active')
            ->withCount(['questions' => fn ($builder) => $builder->whereIn('status', ['published', 'closed'])])
            ->withCount(['answers' => fn ($builder) => $builder->where('status', 'published')->whereHas('question', fn ($q) => $q->publiclyVisible())]);

        if ($search = trim((string) $request->query('q', ''))) {
            $query->where('name', 'like', '%'.$search.'%');
        }

        return view('community.users', ['users' => $query->orderByDesc('reputation')->orderBy('name')->paginate(24)->withQueryString()]);
    }
}
