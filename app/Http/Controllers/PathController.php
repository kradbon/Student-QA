<?php

namespace App\Http\Controllers;

use App\Models\LearningPath;
use App\Models\Question;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PathController extends Controller
{
    public function index(Request $request): View
    {
        $paths = LearningPath::available()->with(['prerequisite' => fn ($query) => $query->available(), 'steps' => fn ($q) => $q->publiclyVisible()->solved()->select('questions.id', 'questions.title')])
            ->when($request->integer('focus'), fn ($q, $id) => $q->whereKey($id))->latest('id')->paginate(8);
        $progress = $request->user()?->isRole('student')
            ? DB::table('path_progress')->where('user_id', $request->user()->id)->whereIn('learning_path_id', $paths->pluck('id'))->pluck('completed', 'learning_path_id')
            : collect();
        $choices = $request->user()?->isRole('moderator', 'admin')
            ? Question::publiclyVisible()->solved()->latest('updated_at')->limit(100)->pluck('title', 'id')
            : collect();

        $catalogue = $request->user()?->isRole('moderator', 'admin') ? LearningPath::available()->latest('id')->limit(100)->pluck('name', 'id') : [];

        return view('community.paths', compact('paths', 'progress', 'choices', 'catalogue'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'previous_id' => ['nullable', 'integer', 'min:1', 'different:prerequisite_id'],
            'prerequisite_id' => ['nullable', 'integer', 'min:1'],
            'name' => ['required', 'string', 'max:120'],
            'steps' => ['required', 'array', 'min:2', 'max:6'],
            'steps.*' => ['nullable', 'integer', 'min:1', 'distinct'],
        ]);
        $ids = array_values(array_filter($data['steps']));
        DB::transaction(function () use ($ids, $request, $data): void {
            if (count($ids) < 2 || Question::publiclyVisible()->solved()->whereKey($ids)->orderBy('id')->lockForUpdate()->get()->count() !== count($ids)) {
                throw ValidationException::withMessages(['steps' => __('paths.steps')]);
            }
            $previous = null;
            if ($data['previous_id'] ?? null) {
                $previous = LearningPath::available()->lockForUpdate()->findOrFail($data['previous_id']);
                $previous->archived_at = now();
                $previous->save();
            }
            if ($data['prerequisite_id'] ?? null) {
                LearningPath::available()->lockForUpdate()->findOrFail($data['prerequisite_id']);
            }
            $path = LearningPath::create(['previous_id' => $previous?->id, 'version' => ($previous?->version ?? 0) + 1,
                'prerequisite_id' => $data['prerequisite_id'] ?? null, 'editor_id' => $request->user()->id, 'name' => $data['name'], 'length' => count($ids)]);
            foreach ($ids as $index => $id) {
                $path->steps()->attach($id, ['position' => $index + 1]);
            }
        });

        return redirect()->route('paths.index')->with('success', __('paths.created'));
    }

    public function progress(Request $request, int $path): RedirectResponse
    {
        $data = $request->validate(['completed' => ['required', 'integer', 'min:0', 'max:6']]);
        DB::transaction(function () use ($request, $path, $data): void {
            $user = User::lockForUpdate()->findOrFail($request->user()->id);
            abort_unless($user->isRole('student') && $user->status === 'active', 403);
            $route = LearningPath::available()->lockForUpdate()->findOrFail($path);
            $keys = ['learning_path_id' => $path, 'user_id' => $user->id];
            $current = (int) DB::table('path_progress')->where($keys)->value('completed');
            $next = (int) $data['completed'];
            abort_if($next > $route->length || abs($next - $current) > 1, 409);
            DB::table('path_progress')->updateOrInsert($keys, ['completed' => $next, 'updated_at' => now()]);
        });

        return back();
    }

    public function archive(LearningPath $path): RedirectResponse
    {
        $path->archived_at = now();
        $path->save();

        return back();
    }
}
