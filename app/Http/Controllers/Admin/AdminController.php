<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Answer;
use App\Models\Category;
use App\Models\ModerationLog;
use App\Models\Question;
use App\Models\Report;
use App\Models\ReputationTransaction;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminController extends Controller
{
    private function range(Request $request): \Closure
    {
        $dates = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', ...($request->filled('from') ? ['after_or_equal:from'] : [])],
        ]);

        return static fn ($query, string $column = 'created_at') => $query
            ->when($dates['from'] ?? null, fn ($q, $day) => $q->where($column, '>=', $day.' 00:00:00'))
            ->when($dates['to'] ?? null, fn ($q, $day) => $q->where($column, '<=', $day.' 23:59:59'));
    }

    public function dashboard(Request $request): View
    {
        $range = $this->range($request);
        $questions = $range(Question::publiclyVisible());
        $public = (clone $questions)->count();
        $solved = (clone $questions)->solved()->count();
        $seconds = DB::getDriverName() === 'sqlite'
            ? "strftime('%s', MIN(answers.created_at)) - strftime('%s', questions.created_at)"
            : 'TIMESTAMPDIFF(SECOND, questions.created_at, MIN(answers.created_at))';
        $first = $range(Question::publiclyVisible(), 'questions.created_at')->join('answers', 'questions.id', '=', 'answers.question_id')
            ->where('answers.status', 'published')->whereNotNull('answers.created_at')
            ->groupBy('questions.id', 'questions.created_at')->selectRaw($seconds.' as elapsed');
        $durations = DB::query()->fromSub($first, 'responses')->where('elapsed', '>=', 0);
        $count = (clone $durations)->count();
        $median = $count ? $durations->orderBy('elapsed')->offset(intdiv($count - 1, 2))->limit($count % 2 === 0 ? 2 : 1)->pluck('elapsed')->avg() / 60 : null;
        $coverage = Category::where('is_active', true)->withCount([
            'questions as total' => fn ($q) => $range($q->publiclyVisible()),
            'questions as solved' => fn ($q) => $range($q->publiclyVisible()->solved()),
        ])->orderByDesc('total')->limit(30)->get();
        $signals = $range(Report::where('status', 'pending'))->select('reportable_type', 'reportable_id')
            ->selectRaw('COUNT(*) AS flags')->groupBy('reportable_type', 'reportable_id')->havingRaw('COUNT(*) >= 2')
            ->orderByDesc('flags')->limit(10)->get();

        return view('dashboards.admin', [
            'period' => array_filter($request->only('from', 'to')),
            'median' => $median, 'coverage' => $coverage, 'signals' => $signals,
            'throughput' => $range(ModerationLog::whereIn('action', ['question_approve', 'question_reject', 'report_hide', 'report_dismiss']))->count(),
            'public' => $public, 'solved' => $solved,
            'gaps' => $range(Question::openGap())->count(),
            'stale' => $range(Question::openGap())->where('created_at', '<=', now()->subDays(30))->count(),
            'stats' => [
                'users' => User::count(),
                'students' => User::where('role', 'student')->count(),
                'questions' => Question::count(),
                'answers' => Answer::count(),
                'pending' => Question::where('status', 'pending')->count(),
                'reports' => Report::where('status', 'pending')->count(),
                'reputation' => User::sum('reputation'),
            ],
            'recentQuestions' => Question::with('author')->latest()->take(8)->get(),
            'recentLogs' => ModerationLog::with('moderator')->latest()->take(6)->get(),
            'categories' => Category::count(),
        ]);
    }

    public function export(Request $request, string $type): StreamedResponse
    {
        abort_unless(in_array($type, ['users', 'questions', 'answers', 'activity'], true), 404);

        $range = $this->range($request);
        [$headers, $rows] = match ($type) {
            'users' => [['id', 'name', 'email', 'role', 'status', 'reputation', 'created_at'], $range(User::query())->orderBy('id')->lazy()->map(fn (User $user) => [$user->id, $user->name, $user->email, $user->role, $user->status, $user->reputation, $user->created_at])],
            'questions' => [['id', 'title', 'author', 'category', 'status', 'views', 'created_at'], $range(Question::with(['author', 'category']))->orderBy('id')->lazy()->map(fn (Question $question) => [$question->id, $question->title, $question->author->name, $question->category->name, $question->status, $question->views, $question->created_at])],
            'answers' => [['id', 'question_id', 'author', 'status', 'body', 'created_at'], $range(Answer::with('author'))->orderBy('id')->lazy()->map(fn (Answer $answer) => [$answer->id, $answer->question_id, $answer->author->name, $answer->status, $answer->body, $answer->created_at])],
            default => [['user_id', 'actor_id', 'reason', 'points', 'event_key', 'created_at'], $range(ReputationTransaction::query())->orderBy('id')->lazy()->map(fn (ReputationTransaction $transaction) => [$transaction->user_id, $transaction->actor_id, $transaction->reason, $transaction->points, $transaction->event_key, $transaction->created_at])],
        };

        return response()->streamDownload(function () use ($headers, $rows): void {
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, $headers, escape: '');
            foreach ($rows as $row) {
                fputcsv($output, array_map($this->safeCsvValue(...), $row), escape: '');
            }
            fclose($output);
        }, 'student-qa-'.$type.'-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function safeCsvValue(mixed $value): string
    {
        $text = (string) $value;

        return preg_match('/^[\s]*[=+@\-]/u', $text) ? "'".$text : $text;
    }
}
