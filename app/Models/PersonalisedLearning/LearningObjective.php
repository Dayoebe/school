<?php

namespace App\Models\PersonalisedLearning;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class LearningObjective extends Model
{
    use SoftDeletes;

    public const STATUSES = ['not_started' => 'Not started', 'in_progress' => 'In progress', 'achieved' => 'Achieved', 'needs_support' => 'Needs additional support', 'paused' => 'Paused'];

    public const PRIORITIES = ['high' => 'High', 'medium' => 'Medium', 'low' => 'Low'];

    protected $table = 'pl_learning_objectives';

    protected $fillable = ['learning_plan_id', 'title', 'description', 'target_outcome', 'priority', 'target_date', 'progress_status', 'assessment_method', 'progress_percentage', 'created_by', 'updated_by', 'completed_at'];

    protected $casts = ['target_date' => 'date', 'progress_percentage' => 'integer', 'completed_at' => 'datetime'];

    public function learningPlan(): BelongsTo
    {
        return $this->belongsTo(LearningPlan::class);
    }

    public function progressEntries(): HasMany
    {
        return $this->hasMany(ObjectiveProgressEntry::class)->latest('recorded_at');
    }

    public function assessmentEvidence(): HasMany
    {
        return $this->hasMany(AssessmentEvidence::class);
    }

    public function assessmentLinks(): BelongsToMany
    {
        return $this->belongsToMany(AssessmentLink::class, 'pl_assessment_link_objective')->withPivot('weight')->withTimestamps();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
