<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class LearningPath extends Model
{
    protected $fillable = ['editor_id', 'name', 'length', 'previous_id', 'version', 'prerequisite_id'];

    public function prerequisite(): BelongsTo
    {
        return $this->belongsTo(self::class, 'prerequisite_id');
    }

    public function steps(): BelongsToMany
    {
        return $this->belongsToMany(Question::class, 'path_steps')->withPivot('position')->orderByPivot('position');
    }

    public function scopeAvailable(Builder $query): void
    {
        // The original length is immutable. Deleting a step cannot shift a student's progress.
        $count = Question::publiclyVisible()->solved()->join('path_steps', 'path_steps.question_id', '=', 'questions.id')
            ->whereColumn('path_steps.learning_path_id', 'learning_paths.id')->selectRaw('COUNT(*)');
        $query->whereNull('archived_at')->where('length', '=', $count);
    }
}
