<?php

namespace App\Services;

use App\Models\Answer;
use App\Models\AnswerAttachment;
use App\Models\Question;
use App\Models\QuestionAttachment;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class PostAttachments
{
    public static function rules(PlatformSettingsService $settings, int $available = 3): array
    {
        $limits = ['sometimes', 'array', 'max:'.$available];
        if (config('filesystems.database_uploads')) {
            $limits[] = function ($attribute, $files, $fail) {
                $total = collect($files)->sum(fn ($file) => $file instanceof UploadedFile && $file->isValid() ? $file->getSize() : 0);
                if ($total > 4 * 1024 * 1024) {
                    $fail(__('messages.attachment_total'));
                }
            };
        }

        return [
            'attachments' => $limits,
            'attachments.*' => ['file', 'mimes:jpg,jpeg,png,pdf,txt,doc,docx,zip', 'extensions:jpg,jpeg,png,pdf,txt,doc,docx,zip', 'max:'.($settings->uploadMaxMb() * 1024)],
        ];
    }

    public static function store(Request $request, Question|Answer $post): void
    {
        $folder = $post instanceof Question ? 'question-attachments' : 'answer-attachments';
        foreach ($request->file('attachments', []) as $file) {
            $database = config('filesystems.database_uploads');
            $path = $database ? $file->hashName($folder) : $file->store($folder, 'local');
            if (! $path) {
                throw new RuntimeException('Private attachment storage failed.');
            }
            if (! $database) {
                DB::afterRollBack(fn () => self::remove($path));
            }
            $attachment = $post->attachments()->create([
                'user_id' => $request->user()->id,
                'disk' => $database ? 'database' : 'local',
                'path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
                'size' => $file->getSize(),
            ]);
            if ($database) {
                DB::table('upload_contents')->insert([
                    $attachment->getForeignKey() => $attachment->id,
                    'base64' => base64_encode($file->get()),
                ]);
            }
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
