<?php

namespace App\Models\PersonalisedLearning;

use App\Models\StudentRecord;
use App\Traits\InSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssessmentEvidence extends Model
{
    use InSchool;

    protected $table = 'pl_assessment_evidence';

    protected $fillable = ['school_id', 'assessment_link_id', 'learning_objective_id', 'student_record_id', 'source_attempt_key', 'attempt_number', 'score', 'maximum_score', 'percentage', 'status', 'feedback', 'evidence_snapshot', 'assessed_at', 'synced_by'];

    protected $casts = ['attempt_number' => 'integer', 'score' => 'decimal:2', 'maximum_score' => 'decimal:2', 'percentage' => 'decimal:2', 'evidence_snapshot' => 'array', 'assessed_at' => 'datetime'];

    protected static function booted(): void
    {
        static::updating(fn () => throw new \LogicException('Assessment evidence is immutable.'));
        static::deleting(fn () => throw new \LogicException('Assessment evidence is immutable.'));
    }

    public function link(): BelongsTo
    {
        return $this->belongsTo(AssessmentLink::class, 'assessment_link_id');
    }

    public function objective(): BelongsTo
    {
        return $this->belongsTo(LearningObjective::class, 'learning_objective_id');
    }

    public function studentRecord(): BelongsTo
    {
        return $this->belongsTo(StudentRecord::class);
    }
}
