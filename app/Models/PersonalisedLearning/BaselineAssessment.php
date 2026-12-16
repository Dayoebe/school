<?php

namespace App\Models\PersonalisedLearning;

use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class BaselineAssessment extends Model
{
    protected $table = 'pl_baseline_assessments';

    protected $fillable = ['learning_plan_id', 'assessment_type', 'subject_id', 'questions_or_criteria', 'student_performance', 'score', 'maximum_score', 'teacher_observations', 'assessment_date', 'assessed_by'];

    protected $casts = ['score' => 'decimal:2', 'maximum_score' => 'decimal:2', 'assessment_date' => 'date'];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Baseline assessments are immutable.'));
        static::deleting(fn () => throw new LogicException('Baseline assessments cannot be deleted.'));
    }

    public function learningPlan(): BelongsTo
    {
        return $this->belongsTo(LearningPlan::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function assessor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assessed_by');
    }
}
