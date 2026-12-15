<?php

namespace App\Services;

use App\Models\Answer;
use App\Models\AnswerAttachment;
use App\Models\Question;
use App\Models\QuestionAttachment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class PostAttachments
{
    public static function store(Request $request, Question|Answer $post): void
    {
        $folder = $post instanceof Question ? 'question-attachments' : 'answer-attachments';
        foreach ($request->file('attachments', []) as $file) {
            $path = $file->store($folder, 'local');
            if (! $path) {
                throw new RuntimeException('Private attachment storage failed.');
            }
            DB::afterRollBack(fn () => self::remove($path));
            $post->attachments()->create([
                'user_id' => $request->user()->id,
                'disk' => 'local',
                'path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
                'size' => $file->getSize(),
            ]);
        }
    }

    public static function onDelete(Question|Answer $post): void
    {
        $paths = $post->attachments()->where('disk', 'local')->pluck('path');
        if ($post instanceof Question) {
            $paths = $paths->merge(AnswerAttachment::where('disk', 'local')
                ->whereIn('answer_id', $post->answers()->select('id'))->pluck('path'));
        }
        if ($paths->isNotEmpty()) {
            DB::afterCommit(function () use ($paths) {
                foreach ($paths->unique() as $path) {
                    rescue(fn () => self::removeIfOrphaned($path));
                }
            });
        }
    }

    public static function removeIfOrphaned(string $path, bool $dryRun = false): bool
    {
        if (! preg_match('~^(question|answer)-attachments/[a-zA-Z0-9_-]+\.[a-zA-Z0-9]+$~D', $path)
            || QuestionAttachment::where('path', $path)->exists() || AnswerAttachment::where('path', $path)->exists()) {
            return false;
        }
        if (! $dryRun) {
            self::remove($path);
        }

        return true;
    }

    private static function remove(string $path): void
    {
        if (! Storage::disk('local')->delete($path)) {
            report(new RuntimeException('Unable to remove a private attachment.'));
        }
    }
}
