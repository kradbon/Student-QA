<?php

namespace App\Http\Controllers;

use App\Models\Question;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StudyController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate(['folder' => ['nullable', 'string', 'max:64']]);
        $items = $request->user()->studyItems()->available();
        $folder = $filters['folder'] ?? null;

        return view('study.library', [
            'folder' => $folder,
            'retained' => DB::table('retained_notes')->where('user_id', $request->user()->id)->latest('id')->simplePaginate(10, ['*'], 'notes')->withQueryString(),
            'folders' => (clone $items)->whereNotNull('folder')->distinct()->orderBy('folder')->pluck('folder'),
            'due' => (clone $items)->due()->count(),
            'items' => $items->when($folder !== null, fn ($q) => $q->where('folder', $folder))
                ->with(['question.category', 'answer'])->orderBy('position')->latest('id')->paginate(12)->withQueryString(),
        ]);
    }

    public function store(Request $request, Question $question): RedirectResponse
    {
        $data = $request->validate(['answer_id' => ['nullable', 'integer', 'min:1']]);
        DB::transaction(function () use ($request, $question, $data): void {
            $question = Question::publiclyVisible()->lockForUpdate()->findOrFail($question->id);
            $answerId = $data['answer_id'] ?? null;
            if ($answerId !== null) {
                $question->answers()->where('status', 'published')->lockForUpdate()->findOrFail($answerId);
            }
            $key = $answerId ? 'a:'.(int) $answerId : 'q:'.$question->id;
            $request->user()->studyItems()->firstOrCreate(['source_key' => $key], [
                'question_id' => $question->id, 'answer_id' => $answerId,
            ]);
        });

        return back()->with('success', __('study.saved'));
    }

    public function update(Request $request, int $item): RedirectResponse
    {
        $entry = $request->user()->studyItems()->available()->findOrFail($item);
        $data = $request->validate([
            'folder' => ['nullable', 'string', 'max:64'],
            'position' => ['sometimes', 'integer', 'min:0', 'max:9999'],
            'note' => ['nullable', 'string', 'max:4000'],
            'hint' => ['nullable', 'string', 'max:500'],
            'share_card' => ['sometimes', 'boolean'],
            'prompt' => ['present', 'nullable', 'required_with:solution', 'string', 'max:255'],
            'solution' => ['present', 'nullable', 'required_with:prompt', 'string', 'max:4000'],
        ]);
        $entry->fill($data);
        $entry->share_card = $request->boolean('share_card') && filled($entry->prompt) && $request->user()->public_profile;
        if ($entry->isDirty(['prompt', 'solution'])) {
            $entry->due_at = $entry->prompt !== null ? now() : null;
            $entry->interval_days = 0;
            $entry->reviews = 0;
        }
        $entry->save();

        return redirect()->route('study.index')->with('success', __('study.updated'));
    }

    public function folder(Request $request): RedirectResponse
    {
        $data = $request->validate(['folder' => ['required', 'string', 'max:64'], 'name' => ['present', 'nullable', 'string', 'max:64']]);
        $request->user()->studyItems()->where('folder', $data['folder'])->update(['folder' => $data['name']]);

        return redirect()->route('study.index', ['folder' => $data['name']]);
    }

    public function forget(Request $request, int $note): RedirectResponse
    {
        abort_unless(DB::table('retained_notes')->where('user_id', $request->user()->id)->where('id', $note)->delete(), 404);

        return back();
    }

    public function destroy(Request $request, int $item): RedirectResponse
    {
        $request->user()->studyItems()->findOrFail($item)->delete();

        return back()->with('success', __('study.removed'));
    }

    public function review(Request $request): View
    {
        $items = $request->user()->studyItems()->available()->due();

        return view('study.review', [
            'due' => (clone $items)->count(),
            'card' => $items->orderBy('due_at')->orderBy('id')->first(),
        ]);
    }

    public function grade(Request $request, int $item): RedirectResponse
    {
        $data = $request->validate(['grade' => ['required', 'in:again,remembered']]);
        DB::transaction(function () use ($request, $item, $data): void {
            $card = $request->user()->studyItems()->available()->lockForUpdate()->findOrFail($item);
            abort_unless($card->due_at?->lte(now()), 409);
            $card->interval_days = $data['grade'] === 'again' ? 0 : $card->nextInterval();
            $card->due_at = $card->interval_days ? now()->addDays($card->interval_days) : now()->addMinutes(10);
            $card->reviews++;
            $card->save();
        });

        return redirect()->route('study.review')->with('success', __('study.scheduled'));
    }

    public function export(Request $request): StreamedResponse
    {
        return response()->streamDownload(function () use ($request): void {
            echo '[';
            $separator = '';
            foreach ($request->user()->studyItems()->available()->lazyById(100) as $item) {
                echo $separator.json_encode(['source' => $item->sourceUrl(), ...$item->only([
                    'folder', 'position', 'note', 'hint', 'share_card', 'prompt', 'solution', 'due_at', 'reviews',
                ])], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
                $separator = ',';
            }
            foreach (DB::table('retained_notes')->where('user_id', $request->user()->id)->lazyById(100) as $note) {
                echo $separator.json_encode(['source' => null, 'note' => $note->note], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
                $separator = ',';
            }
            echo ']';
        }, 'study-library.json', ['Content-Type' => 'application/json', 'Cache-Control' => 'private, no-store']);
    }
}
