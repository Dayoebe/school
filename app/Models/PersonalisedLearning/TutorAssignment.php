<?php

namespace App\Models\PersonalisedLearning;

use App\Models\User;
use App\Traits\InSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TutorAssignment extends Model
{
    use InSchool;

    protected $table = 'pl_tutor_assignments';

    protected $fillable = ['school_id', 'learning_plan_id', 'tutor_profile_id', 'role', 'assignment_type', 'status', 'weekly_hours', 'availability_snapshot', 'starts_on', 'ends_on', 'assigned_by', 'ended_by', 'end_reason'];

    protected $casts = ['weekly_hours' => 'decimal:2', 'availability_snapshot' => 'array', 'starts_on' => 'date', 'ends_on' => 'date'];

    public function learningPlan(): BelongsTo
    {
        return $this->belongsTo(LearningPlan::class);
    }

    public function tutorProfile(): BelongsTo
    {
        return $this->belongsTo(TutorProfile::class);
    }

    public function assignedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function endedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ended_by');
    }
}
