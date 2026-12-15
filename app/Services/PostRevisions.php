<?php

namespace App\Services;

use App\Models\Answer;
use App\Models\Question;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class PostRevisions
{
    public static function verify(Question|Answer|null $post, mixed $token): void
    {
        abort_unless(is_string($token) && hash_equals($post?->revisionToken() ?? 'deleted', $token), 409);
    }

    private static function snapshot(Question|Answer $post): array
    {
        $values = ['body' => $post->body, 'format' => $post->uses_markdown ? 'markdown' : 'plain'];
        if ($post instanceof Question) {
            $values += [
                'title' => $post->title,
                'category' => $post->category->name,
                'topics' => $post->topics->pluck('name')->join(', '),
                'language' => $post->content_language,
                'attachments' => $post->attachments()->orderBy('id')->pluck('original_name')->join("\n"),
            ];
        }

        return $values;
    }

    // The caller holds the post lock for the entire edit and journal insert.
    public static function edit(Question|Answer $post, User $editor, callable $apply): void
    {
        $before = self::snapshot($post);
        $apply();
        $after = self::snapshot($post->fresh());
        $changes = [];
        foreach ($before as $field => $value) {
            if ($after[$field] !== $value) {
                $changes[$field] = [$value, $after[$field]];
            }
        }
        if ($changes) {
            DB::table('post_revisions')->insert([
                'question_id' => $post instanceof Question ? $post->id : $post->question_id,
                'answer_id' => $post instanceof Answer ? $post->id : null,
                'editor_id' => $editor->id,
                'changes' => json_encode($changes, JSON_THROW_ON_ERROR),
                'created_at' => now(),
            ]);
        }
    }
}
