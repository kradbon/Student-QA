<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Answer extends Model
{
    use HasFactory;

    protected $fillable = ['submission_key', 'uses_markdown', 'question_id', 'user_id', 'body', 'status'];

    public function permalink(): string
    {
        return route('questions.show', [$this->question_id, 'answer' => $this->id]).'#answer-'.$this->id;
    }

    public function revisionToken(): string
    {
        return hash('sha256', json_encode([
            $this->id, $this->question_id, $this->status, $this->body, (int) $this->revision_number, (bool) $this->uses_markdown,
        ], JSON_THROW_ON_ERROR));
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function votes(): MorphMany
    {
        return $this->morphMany(Vote::class, 'votable');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(AnswerAttachment::class);
    }

    public function reports(): MorphMany
    {
        return $this->morphMany(Report::class, 'reportable');
    }

    public function moderationLogs(): MorphMany
    {
        return $this->morphMany(ModerationLog::class, 'moderatable');
    }
}
