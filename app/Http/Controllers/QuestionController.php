<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveQuestionRequest;
use App\Models\Answer;
use App\Models\Category;
use App\Models\Question;
use App\Models\StudyItem;
use App\Services\PlatformSettingsService;
use App\Services\PostAttachments;
use App\Services\PostMarkup;
use App\Services\PostRevisions;
use App\Services\QuestionSearch;
use App\Services\ReputationService;
use App\Services\SimilarQuestionService;
use App\Services\VotingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class QuestionController extends Controller
{
    public function index(Request $request, QuestionSearch $search): View
    {
        $data = $request->validate([
            'q' => ['nullable', 'string', 'max:180'],
            'category' => ['nullable', 'integer', 'min:1'],
            'author' => ['nullable', 'integer', 'min:1'],
            'language' => ['nullable', 'in:en,tj,ru'],
            'since' => ['nullable', 'date_format:Y-m-d'],
            'sort' => ['nullable', 'string'],
        ]);
        $term = trim($data['q'] ?? '');
        $sort = $data['sort'] ?? ($term === '' ? 'latest' : 'relevance');
        if (! in_array($sort, ['latest', 'popular', 'unanswered', 'solved', 'relevance'], true)) {
            $sort = 'latest';
        }
        if ($request->query('sort') === 'followed' && $request->user()?->isRole('student')) {
            $sort = 'followed';
        }
        $query = $search->query($term, $sort === 'relevance')
            ->with(['author', 'category'])
            ->withCount(['answers' => fn ($q) => $q->where('status', 'published')])
            ->withSum('votes', 'value')
            ->when($data['category'] ?? null, fn ($q, $id) => $q->inTopic((int) $id))
            ->when($data['author'] ?? null, fn ($q, $id) => $q->where('user_id', $id))
            ->when($data['language'] ?? null, fn ($q, $lang) => $q->where('content_language', $lang))
            ->when($data['since'] ?? null, fn ($q, $date) => $q->where('created_at', '>=', $date));
        match ($sort) {
            'popular' => $query->withCount('votes')->orderByDesc('votes_count'),
            'unanswered' => $query->openGap(),
            'followed' => $query->followedBy($request->user()),
            'solved' => $query->solved(),
            default => null,
        };
        $questions = $query->latest()->orderByDesc('id')->paginate(12)->withQueryString();

        return view('questions.index', [
            'questions' => $questions, 'sort' => $sort, 'term' => $term,
            'saved' => $request->user()?->isRole('student') ? $request->user()->studyItems()
                ->whereIn('question_id', $questions->pluck('id'))->whereNull('answer_id')->pluck('id', 'source_key')->all() : [],
            'categories' => Category::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function preview(Request $request, PostMarkup $markup): JsonResponse
    {
        $data = $request->validate(['body' => ['required', 'string', 'max:20000']]);

        return response()->json(['html' => $markup->render($data['body'])->toHtml()]);
    }

    public function similar(Request $request, SimilarQuestionService $similarity): JsonResponse
    {
        $data = $request->validate([
            'q' => ['required', 'string', 'min:8', 'max:4000'],
            'except' => ['nullable', 'integer', 'min:1'],
        ]);

        return response()->json(['data' => $similarity->find($data['q'], isset($data['except']) ? (int) $data['except'] : null)]);
    }

    public function create(PlatformSettingsService $settings): View
    {
        $this->authorize('create', Question::class);

        return view('questions.form', [
            'question' => new Question,
            'categories' => Category::where('is_active', true)->orderBy('name')->get(),
            'uploadMaxMb' => $settings->get('upload_max_mb', '5'),
        ]);
    }

    public function store(SaveQuestionRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $question = DB::transaction(function () use ($request, $data): Question {
            $question = $request->user()->questions()->firstOrCreate([
                'submission_key' => $data['submission_key'] ?? (string) Str::uuid(),
            ], [
                'uses_markdown' => true,
                'category_id' => $data['category_id'],
                'content_language' => $data['content_language'] ?? null,
                'title' => $data['title'],
                'body' => $data['body'],
                'status' => 'pending',
            ]);
            if ($question->wasRecentlyCreated) {
                $question->topics()->sync(array_diff($data['topics'] ?? [], [$data['category_id']]));
                PostAttachments::store($request, $question);
            }

            return $question;
        });

        return redirect()->route('questions.show', $question)->with('success', __('messages.question_submitted'))->with('clear_draft', 'question-new');
    }

    public function show(Question $question): View
    {
        $this->authorize('view', $question);
        $question->increment('views');
        $viewer = auth()->user();
        $mine = fn ($votes) => $votes->where('user_id', $viewer?->id ?? 0);
        $question->load(['author', 'category', 'topics', 'attachments']);
        $question->loadSum(['votes', 'votes as viewer_vote' => $mine], 'value');
        $newest = request('answers') === 'latest';
        $query = $question->answers()->where('status', 'published')
            ->with(['author', 'attachments'])->withSum(['votes', 'votes as viewer_vote' => $mine], 'value');
        if (! $newest) {
            $query->orderByRaw('CASE WHEN answers.id = ? THEN 0 ELSE 1 END', [$question->accepted_answer_id])
                ->orderByRaw('COALESCE((select sum(value) from votes where votable_type = ? and votable_id = answers.id), 0) DESC', [Answer::class]);
        }
        $query->orderByDesc('answers.id');
        $page = max(1, request()->integer('page', 1));
        if ($focus = request()->integer('answer')) {
            $positions = (clone $query)->withoutEagerLoads()->toBase();
            $order = $newest ? 'id DESC' : 'CASE WHEN id = ? THEN 0 ELSE 1 END, COALESCE(votes_sum_value,0) DESC, id DESC';
            $ranked = DB::query()->fromSub($positions->reorder(), 'visible_answers')
                ->select('id')->selectRaw("ROW_NUMBER() OVER (ORDER BY $order) AS position", $newest ? [] : [$question->accepted_answer_id]);
            $rank = DB::query()->fromSub($ranked, 'ranked')->where('id', $focus)->value('position');
            $page = max(1, (int) ceil($rank / 20));
        }
        $answers = $query->paginate(20, ['*'], 'page', $page)->appends(request()->only('answers'))->fragment('answers-heading');
        $answers->each(fn ($answer) => $answer->setRelation('question', $question));
        $question->setRelation('answers', $answers->getCollection());

        $saved = auth()->user()?->isRole('student')
            ? auth()->user()->studyItems()->where('question_id', $question->id)->where(fn ($q) => $q->whereNull('answer_id')->orWhereIn('answer_id', $answers->pluck('id')))->pluck('id', 'source_key')->all() : [];

        $related = Question::publiclyVisible()->where('category_id', $question->category_id)
            ->whereKeyNot($question->id)->latest()->limit(4)->get(['id', 'title']);

        return view('questions.show', compact('question', 'answers', 'saved', 'related', 'newest'));
    }

    public function edit(Question $question, PlatformSettingsService $settings): View
    {
        $this->authorize('update', $question);

        return view('questions.form', [
            'question' => $question,
            'categories' => Category::where('is_active', true)->orderBy('name')->get(),
            'uploadMaxMb' => $settings->get('upload_max_mb', '5'),
        ]);
    }

    public function update(SaveQuestionRequest $request, Question $question): RedirectResponse
    {
        $data = $request->validated();
        DB::transaction(function () use ($request, $data, $question): void {
            $question = Question::lockForUpdate()->findOrFail($question->id);
            $this->authorize('update', $question);
            PostRevisions::verify($question, $data['revision']);
            abort_if($question->attachments()->count() + count($request->file('attachments', [])) > 3, 409);
            PostRevisions::edit($question, $request->user(), function () use ($question, $data, $request) {
                $question->topics()->sync(array_diff($data['topics'] ?? [], [$data['category_id']]));
                unset($data['attachments'], $data['topics'], $data['submission_key'], $data['revision']);
                $question->fill([...$data, 'uses_markdown' => true]);
                $question->transitionTo('pending');
                PostAttachments::store($request, $question);
            });
        });

        return redirect()->route('questions.show', $question)->with('success', __('messages.question_resubmitted'))->with('clear_draft', 'question-'.$question->id);
    }

    public function destroy(Question $question, VotingService $voting, ReputationService $reputation): RedirectResponse
    {
        $this->authorize('delete', $question);
        DB::transaction(function () use ($question, $voting, $reputation): void {
            $question = Question::lockForUpdate()->findOrFail($question->id);
            $accepted = $question->acceptedAnswer;
            if ($accepted) {
                $reputation->setEvent($accepted->author, 'accepted:answer:'.$accepted->id, 'accepted_answer', 0, $question->author, $accepted);
            }
            $voting->removeVotes($question);
            foreach ($question->answers()->with('author')->get() as $answer) {
                $voting->removeVotes($answer);
            }
            StudyItem::retainNotes($question);
            PostAttachments::onDelete($question);
            $question->delete();
        });

        return redirect()->route('student.dashboard')->with('success', __('messages.question_deleted'));
    }

    public function vote(Request $request, Question $question, VotingService $voting): RedirectResponse
    {
        $this->authorize('vote', $question);
        $data = $request->validate(['value' => ['required', 'integer', Rule::in([-1, 1])]]);
        $voting->toggle($request->user(), $question, (int) $data['value']);

        return back()->with('success', __('messages.vote_saved'));
    }

    public function close(Question $question): RedirectResponse
    {
        $this->authorize('close', $question);
        abort_unless(Question::whereKey($question)->where('status', 'published')->update(['status' => 'closed']), 409);

        return back()->with('success', __('messages.question_closed'));
    }
}
