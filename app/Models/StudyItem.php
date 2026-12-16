<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class StudyItem extends Model
{
    protected $fillable = ['question_id', 'answer_id', 'source_key', 'folder', 'note', 'position', 'prompt', 'solution', 'hint', 'share_card'];

    protected function casts(): array
    {
        return ['due_at' => 'datetime', 'interval_days' => 'integer', 'reviews' => 'integer'];
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }

    public function answer(): BelongsTo
    {
        return $this->belongsTo(Answer::class);
    }

    public function scopeAvailable(Builder $query): void
    {
        $query->whereHas('question', fn ($q) => $q->publiclyVisible())
            ->where(fn ($q) => $q->whereNull('answer_id')->orWhereHas('answer', fn ($a) => $a
                ->where('status', 'published')->whereColumn('answers.question_id', 'study_items.question_id')));
    }

    public function scopeDue(Builder $query): void
    {
        $query->where('due_at', '<=', now());
    }

    public static function retainNotes(Question|Answer $post): void
    {
        self::where($post instanceof Question ? 'question_id' : 'answer_id', $post->id)
            ->whereNotNull('note')->lockForUpdate()->chunkById(100, function ($items) {
                DB::table('retained_notes')->insert($items->map(fn ($item) => [
                    'user_id' => $item->user_id, 'note' => $item->note, 'created_at' => now(),
                ])->all());
            });
    }

    public function sourceUrl(): string
    {
        return route('questions.show', [$this->question_id, 'answer' => $this->answer_id]).($this->answer_id ? '#answer-'.$this->answer_id : '');
    }

    public function nextInterval(): int
    {
        return min(180, max(1, $this->interval_days * 2));
    }
}
