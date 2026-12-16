<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Question extends Model
{
    use HasFactory;

    protected $fillable = ['content_language', 'submission_key', 'uses_markdown', 'user_id', 'category_id', 'title', 'body', 'status', 'accepted_answer_id'];

    public function revisionToken(): string
    {
        return hash('sha256', json_encode([
            $this->id, $this->status, $this->category_id, $this->title, $this->body, $this->content_language,
            $this->topics->modelKeys(), (int) $this->revision_number, (bool) $this->uses_markdown,
        ], JSON_THROW_ON_ERROR));
    }

    public function transitionTo(string $status): void
    {
        // Invalidate outstanding claim and escalation forms when the author edits the case.
        if ($status === 'pending') {
            $this->case_version++;
        }
        if ($this->status === 'closed') {
            $this->restore_closed = true;
        }
        if ($status === 'published' && $this->restore_closed) {
            $status = 'closed';
            $this->restore_closed = false;
        }
        $this->status = $status;
        $this->revision_number++;
        $this->save();
    }

    public function scopePubliclyVisible(Builder $query): void
    {
        $query->whereIn('questions.status', ['published', 'closed']);
    }

    public function topics(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'question_topics')->orderBy('categories.id');
    }

    public function scopeInTopic(Builder $query, int $topic): void
    {
        $query->where(fn ($q) => $q->where('category_id', $topic)
            ->orWhereHas('topics', fn ($t) => $t->whereKey($topic)->where('is_active', true)));
    }

    public function scopeOpenGap(Builder $query): void
    {
        $query->where('questions.status', 'published')
            ->whereDoesntHave('answers', fn ($a) => $a->where('status', 'published'));
    }

    public function scopeFollowedBy(Builder $query, User $user): void
    {
        $followed = $user->followedTopics()->select('categories.id')->where('is_active', true);
        $query->where(fn ($q) => $q->whereIn('questions.category_id', clone $followed)
            ->orWhereHas('topics', fn ($topics) => $topics->whereIn('categories.id', clone $followed)));
    }

    public function scopeSolved(Builder $query): void
    {
        $query->whereHas('answers', fn ($answer) => $answer->where('status', 'published')
            ->whereColumn('answers.id', 'questions.accepted_answer_id'));
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function answers(): HasMany
    {
        return $this->hasMany(Answer::class);
    }

    public function acceptedAnswer(): BelongsTo
    {
        return $this->belongsTo(Answer::class, 'accepted_answer_id');
    }

    public function votes(): MorphMany
    {
        return $this->morphMany(Vote::class, 'votable');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(QuestionAttachment::class);
    }

    public function reports(): MorphMany
    {
        return $this->morphMany(Report::class, 'reportable');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function moderationLogs(): MorphMany
    {
        return $this->morphMany(ModerationLog::class, 'moderatable');
    }
}
