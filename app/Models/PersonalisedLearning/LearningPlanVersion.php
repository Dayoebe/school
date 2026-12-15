<?php

namespace App\Models\PersonalisedLearning;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class LearningPlanVersion extends Model
{
    protected $table = 'pl_learning_plan_versions';

    protected $fillable = ['learning_plan_id', 'version', 'identified_learning_needs', 'recommended_teaching_approach', 'learning_resources', 'learning_timetable', 'assessment_criteria', 'expected_outcomes', 'revision_reason', 'created_by', 'effective_from'];

    protected $casts = ['version' => 'integer', 'effective_from' => 'datetime'];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Learning plan versions are immutable.'));
        static::deleting(fn () => throw new LogicException('Learning plan versions cannot be deleted.'));
    }

    public function learningPlan(): BelongsTo
    {
        return $this->belongsTo(LearningPlan::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
