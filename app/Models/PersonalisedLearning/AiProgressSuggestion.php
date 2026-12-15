<?php

namespace App\Models\PersonalisedLearning;

use App\Models\User;
use App\Traits\InSchool;
use Illuminate\Database\Eloquent\Model;

class AiProgressSuggestion extends Model
{
    use InSchool;

    public const STATUSES = ['pending_review' => 'Pending review', 'accepted' => 'Accepted as advice', 'dismissed' => 'Dismissed'];

    protected $table = 'pl_ai_progress_suggestions';

    protected $fillable = ['school_id', 'learning_plan_id', 'learning_objective_id', 'status', 'record_snapshot', 'suggestions', 'generated_by', 'reviewed_by', 'review_notes', 'reviewed_at'];

    protected $casts = ['record_snapshot' => 'array', 'suggestions' => 'array', 'reviewed_at' => 'datetime'];

    protected static function booted(): void
    {
        static::updating(function (AiProgressSuggestion $suggestion): void {
            if ($suggestion->isDirty(['school_id', 'learning_plan_id', 'learning_objective_id', 'record_snapshot', 'suggestions', 'generated_by'])) {
                throw new \LogicException('Generated AI progress evidence is immutable.');
            }
        });
    }

    public function learningPlan()
    {
        return $this->belongsTo(LearningPlan::class);
    }

    public function objective()
    {
        return $this->belongsTo(LearningObjective::class, 'learning_objective_id');
    }

    public function generator()
    {
        return $this->belongsTo(User::class, 'generated_by');
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
