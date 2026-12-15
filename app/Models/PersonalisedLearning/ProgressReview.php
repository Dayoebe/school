<?php

namespace App\Models\PersonalisedLearning;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class ProgressReview extends Model
{
    protected $table = 'pl_progress_reviews';

    protected $fillable = ['learning_plan_id', 'plan_version', 'progress_made', 'objectives_achieved', 'areas_for_attention', 'recommended_changes', 'teacher_comments', 'parent_feedback', 'reviewed_on', 'next_review_date', 'reviewed_by'];

    protected $casts = ['plan_version' => 'integer', 'reviewed_on' => 'date', 'next_review_date' => 'date'];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Progress reviews are immutable.'));
        static::deleting(fn () => throw new LogicException('Progress reviews cannot be deleted.'));
    }

    public function learningPlan(): BelongsTo
    {
        return $this->belongsTo(LearningPlan::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
