<?php

namespace App\Models\PersonalisedLearning;

use App\Models\User;
use App\Traits\InSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CourseEnrolment extends Model
{
    use InSchool;

    protected $table = 'pl_course_enrolments';

    protected $fillable = ['school_id', 'course_id', 'learning_plan_id', 'status', 'assigned_by', 'assigned_at', 'completed_at'];

    protected $casts = ['assigned_at' => 'datetime', 'completed_at' => 'datetime'];

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function learningPlan(): BelongsTo
    {
        return $this->belongsTo(LearningPlan::class);
    }

    public function assignedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }
}
