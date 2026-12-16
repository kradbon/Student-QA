<?php

namespace App\Http\Controllers;

use App\Models\Answer;
use App\Models\ModerationLog;
use App\Models\Question;
use App\Models\Report;
use App\Models\User;
use App\Notifications\PlatformNotification;
use App\Services\Participation;
use App\Services\PostRevisions;
use App\Services\ReputationService;
use App\Services\VotingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ModerationController extends Controller
{
    public function dashboard(): View
    {
        return view('dashboards.moderator', [
            'pendingQuestions' => Question::where('status', 'pending')->count(),
            'pendingReports' => Report::where('status', 'pending')->count(),
            'recentLogs' => ModerationLog::with(['moderator', 'moderatable'])->latest()->take(10)->get(),
        ]);
    }

    public function queue(): View
    {
        return view('moderation.queue', [
            'questions' => Question::with(['author', 'category', 'topics', 'assignee', 'moderationLogs' => fn ($q) => $q->latest('id')->limit(3)])->where('status', 'pending')->oldest()->paginate(15, ['*'], 'questions'),
            'reports' => Report::with(['reporter', 'assignee', 'moderationLogs' => fn ($q) => $q->latest('id')->limit(3), 'reportable' => fn ($morph) => $morph->morphWith([
                Question::class => ['topics'], Answer::class => ['question'],
            ])])->where('status', 'pending')->oldest()->paginate(15, ['*'], 'reports'),
        ]);
    }

    public function content(): View
    {
        return view('moderation.content', [
            'questions' => Question::with(['author', 'category', 'topics'])->withCount('answers')
                ->whereIn('status', ['published', 'closed', 'hidden'])->latest()->paginate(15),
            'answers' => Answer::with(['author', 'question'])->whereIn('status', ['published', 'hidden'])->latest()->paginate(15, ['*'], 'answers'),
        ]);
    }

    public function contentAction(Request $request, Question $question, string $decision, ReputationService $reputation, VotingService $voting): RedirectResponse
    {
        abort_unless(in_array($decision, ['hide', 'restore'], true), 404);
        $data = $request->validate(['note' => ['nullable', 'string', 'max:2000']]);

        DB::transaction(function () use ($request, $question, $decision, $data, $reputation, $voting): void {
            $question = Question::query()->lockForUpdate()->findOrFail($question->id);
            PostRevisions::verify($question, $request->input('revision'));
            $this->changeVisibility($question, $decision, $request->user(), $reputation, $voting);
            $question->moderationLogs()->create([
                'moderator_id' => $request->user()->id,
                'action' => 'question_'.$decision,
                'note' => $data['note'] ?? null,
            ]);
        });

        $question->author->notify(new PlatformNotification(
            $decision === 'hide' ? 'messages.content_hidden' : 'messages.content_restored',
            route('questions.show', $question), 'moderation'));

        return back()->with('success', __('messages.moderation_saved'));
    }

    public function answerAction(Request $request, Answer $answer, string $decision, ReputationService $reputation, VotingService $voting): RedirectResponse
    {
        abort_unless(in_array($decision, ['hide', 'restore'], true), 404);
        $data = $request->validate(['note' => ['nullable', 'string', 'max:2000']]);

        DB::transaction(function () use ($request, $answer, $decision, $data, $reputation, $voting): void {
            $question = Question::query()->lockForUpdate()->findOrFail($answer->question_id);
            $answer = $question->answers()->lockForUpdate()->findOrFail($answer->id);
            $answer->setRelation('question', $question);
            PostRevisions::verify($answer, $request->input('revision'));
            $this->changeVisibility($answer, $decision, $request->user(), $reputation, $voting);
            $answer->moderationLogs()->create([
                'moderator_id' => $request->user()->id,
                'action' => 'answer_'.$decision,
                'note' => $data['note'] ?? null,
            ]);
        });

        $answer->author->notify(new PlatformNotification(
            $decision === 'hide' ? 'messages.content_hidden' : 'messages.answer_restored',
            route('questions.show', $answer->question_id), 'moderation'));

        return back()->with('success', __('messages.moderation_saved'));
    }

    private function checkCase(Question|Report $case, User $actor, int $version): void
    {
        abort_unless($case->status === 'pending' && (int) $case->case_version === $version, 409);
        abort_if($case->escalated_at && ! $actor->isRole('admin'), 403);
        abort_if($case->assigned_to && $case->assigned_to !== $actor->id && ! $actor->isRole('admin'), 409);
    }

    public function assign(Request $request, string $type, int $id): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', 'in:claim,release,escalate'],
            'case_version' => ['required', 'integer', 'min:0'],
            'note' => ['required_if:action,escalate', 'nullable', 'string', 'max:1000'],
        ]);
        DB::transaction(function () use ($type, $id, $data, $request) {
            $actor = $request->user();
            $case = ($type === 'question' ? Question::query() : Report::query())->lockForUpdate()->findOrFail($id);
            $this->checkCase($case, $actor, (int) $data['case_version']);
            $action = $data['action'];
            if ($action === 'escalate') {
                abort_if($case->escalated_at, 409);
                $case->escalated_at = now();
            } elseif ($action === 'release') {
                abort_unless($case->assigned_to, 409);
            } else {
                abort_if($case->assigned_to === $actor->id, 409);
            }
            $case->assigned_to = $action === 'claim' ? $actor->id : null;
            $case->case_version++;
            $case->save();
            $case->moderationLogs()->create(['moderator_id' => $actor->id, 'action' => 'case_'.$action, 'note' => $data['note'] ?? null]);
        });

        return back()->with('success', __('messages.moderation_saved'));
    }

    public function question(Request $request, Question $question, string $decision): RedirectResponse
    {
        abort_unless(in_array($decision, ['approve', 'reject'], true), 404);
        $data = $request->validate(['note' => [Rule::requiredIf($decision === 'reject'), 'nullable', 'string', 'max:2000']]);
        $this->decide($request->user(), $decision, [$question->id => [
            'revision' => $request->input('revision'), 'version' => $this->caseVersion($request),
        ]], $data['note'] ?? null);

        return back()->with('success', __('messages.moderation_saved'));
    }

    private function caseVersion(Request $request): int
    {
        $version = filter_var($request->input('case_version'), FILTER_VALIDATE_INT);
        abort_if($version === false || $version < 0, 409);

        return $version;
    }

    public function bulk(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'confirm' => ['accepted'], 'decision' => ['required', 'in:approve,reject'],
            'note' => ['required', 'string', 'max:2000'],
            'selected' => ['required', 'array', 'min:1', 'max:15'],
            'selected.*' => ['integer', 'distinct', 'min:1'],
            'entries' => ['required', 'array', 'max:15'],
            'entries.*.revision' => ['required', 'string', 'size:64'],
            'entries.*.version' => ['required', 'integer', 'min:0'],
        ]);
        $entries = collect($data['entries'])->only($data['selected'])->all();
        abort_unless(count($entries) === count($data['selected']), 409);
        $this->decide($request->user(), $data['decision'], $entries, $data['note']);

        return back()->with('success', __('messages.moderation_saved'));
    }

    private function decide(User $actor, string $decision, array $entries, ?string $note): void
    {
        ksort($entries, SORT_NUMERIC);
        $posts = DB::transaction(function () use ($actor, $decision, $entries, $note) {
            $posts = [];
            foreach ($entries as $id => $input) {
                $post = Question::lockForUpdate()->findOrFail($id);
                $this->checkCase($post, $actor, (int) $input['version']);
                PostRevisions::verify($post, $input['revision']);
                $post->assigned_to = null;
                $post->escalated_at = null;
                $post->case_version++;
                $post->transitionTo($decision === 'approve' ? 'published' : 'rejected');
                $post->moderationLogs()->create(['moderator_id' => $actor->id, 'action' => 'question_'.$decision, 'note' => $note]);
                $posts[] = $post;
            }

            return $posts;
        });
        foreach ($posts as $post) {
            $post->author->notify(new PlatformNotification(
                $decision === 'approve' ? 'messages.question_approved' : 'messages.question_rejected',
                route('questions.show', $post), 'moderation'));
            if ($decision === 'approve') {
                app(Participation::class)->published($post);
            }
        }
    }

    public function report(Request $request, Report $report, string $decision, ReputationService $reputation, VotingService $voting): RedirectResponse
    {
        abort_unless(in_array($decision, ['dismiss', 'hide'], true), 404);
        abort_unless($report->status === 'pending', 409);
        $data = $request->validate(['note' => ['nullable', 'string', 'max:2000']]);
        DB::transaction(function () use ($request, $report, $decision, $data, $reputation, $voting): void {
            $report = Report::lockForUpdate()->findOrFail($report->id);
            $this->checkCase($report, $request->user(), $this->caseVersion($request));
            $content = $report->reportable;
            if ($content instanceof Answer) {
                $parent = Question::lockForUpdate()->findOrFail($content->question_id);
                $content = $parent->answers()->lockForUpdate()->findOrFail($content->id);
                $content->setRelation('question', $parent);
            } elseif ($content instanceof Question) {
                $content = Question::lockForUpdate()->findOrFail($content->id);
            }
            PostRevisions::verify($content, $request->input('revision'));
            if ($decision === 'hide') {
                abort_unless($content, 409);
                $this->changeVisibility($content, $decision, $request->user(), $reputation, $voting);
            }
            $content ??= $report;
            $report->assigned_to = null;
            $report->escalated_at = null;
            $report->case_version++;
            $report->update(['status' => $decision === 'hide' ? 'actioned' : 'dismissed', 'reviewed_by' => $request->user()->id, 'reviewed_at' => now()]);
            $content->moderationLogs()->create([
                'moderator_id' => $request->user()->id,
                'action' => 'report_'.$decision,
                'note' => $data['note'] ?? null,
            ]);
        });
        if ($decision === 'hide') {
            $content = $report->reportable;
            $url = $content instanceof Question ? route('questions.show', $content) : route('questions.show', $content->question);
            $content->author->notify(new PlatformNotification('messages.content_hidden', $url, 'moderation'));
        }
        $report->reporter->notify(new PlatformNotification('messages.report_reviewed', route('notifications.index'), 'moderation'));

        return back()->with('success', __('messages.moderation_saved'));
    }

    private function changeVisibility(Question|Answer $post, string $decision, User $actor, ReputationService $reputation, VotingService $voting): void
    {
        $hide = $decision === 'hide';
        abort_unless($hide ? in_array($post->status, ['published', 'closed'], true) : $post->status === 'hidden', 409);
        if ($hide) {
            $voting->removeVotes($post);
            $question = $post instanceof Question ? $post : $post->question;
            if ($post instanceof Question) {
                foreach ($question->answers()->with('author')->get() as $answer) {
                    $voting->removeVotes($answer);
                }
            }
            if ($question->accepted_answer_id && ($post instanceof Question || $question->accepted_answer_id === $post->id)) {
                $accepted = $question->answers()->find($question->accepted_answer_id);
                if ($accepted) {
                    $reputation->setEvent($accepted->author, 'accepted:answer:'.$accepted->id, 'accepted_answer', 0, $actor, $accepted);
                }
                $question->update(['accepted_answer_id' => null]);
            }
        }

        $status = $hide ? 'hidden' : 'published';
        if ($post instanceof Question) {
            $post->transitionTo($status);
        } else {
            $post->revision_number++;
            $post->update(['status' => $status]);
        }
    }

    public function history(): View
    {
        return view('moderation.history', [
            'logs' => ModerationLog::with(['moderator', 'moderatable'])->latest()->paginate(25),
        ]);
    }

    public function users(Request $request): View
    {
        $users = User::where('status', '!=', 'closed')
            ->whereKeyNot($request->user()->id)
            ->when(! $request->user()->isRole('admin'), fn ($query) => $query->where('role', 'student'))
            ->when($search = trim((string) $request->query('q')), fn ($query) => $query->where(fn ($builder) => $builder->where('name', 'like', '%'.$search.'%')->orWhere('email', 'like', '%'.$search.'%')))
            ->orderByRaw("CASE status WHEN 'active' THEN 0 WHEN 'suspended' THEN 1 ELSE 2 END")
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('moderation.users', ['users' => $users]);
    }

    public function account(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', 'in:suspend,ban,restore'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);
        $decision = $data['decision'];
        abort_if($request->user()->is($user), 403);
        abort_if(! $request->user()->isRole('admin') && ! $user->isRole('student'), 403);
        $status = match ($decision) {
            'suspend' => 'suspended',
            'ban' => 'blocked',
            default => 'active',
        };
        abort_if($user->status === $status, 409);
        if ($user->role === 'admin' && $status !== 'active' && User::where('role', 'admin')->where('status', 'active')->count() <= 1) {
            return back()->with('error', __('messages.last_admin'));
        }

        DB::transaction(function () use ($request, $user, $decision, $status, $data): void {
            $accounts = User::whereKey([$request->user()->id, $user->id])->orderBy('id')->lockForUpdate()->get();
            $actor = $accounts->findOrFail($request->user()->id);
            $user = $accounts->findOrFail($user->id);
            abort_if($user->status === 'closed', 409);
            abort_unless($actor->status === 'active' && ($actor->isRole('admin') || ($actor->isRole('moderator') && $user->isRole('student'))), 403);
            abort_if($user->status === $status, 409);
            $user->update(['status' => $status]);
            $user->moderationLogs()->create([
                'moderator_id' => $request->user()->id,
                'action' => 'account_'.$decision,
                'note' => $data['note'] ?? null,
            ]);
        });

        $user->notify(new PlatformNotification(
            'messages.account_'.$decision.'_notice',
            route('profile.edit'),
            'account_status',
        ));

        return back()->with('success', __('messages.account_action_saved'));
    }
}
