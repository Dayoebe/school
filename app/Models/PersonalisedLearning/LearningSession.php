<?php

namespace App\Models\PersonalisedLearning;

use App\Traits\InSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LearningSession extends Model
{
    use InSchool;

    public const STATUSES = ['scheduled' => 'Scheduled', 'completed' => 'Completed', 'cancelled' => 'Cancelled'];

    protected $table = 'pl_learning_sessions';

    protected $fillable = ['school_id', 'course_id', 'lesson_id', 'learning_plan_id', 'learning_group_id', 'tutor_profile_id', 'delivery_method', 'starts_at', 'ends_at', 'timezone', 'venue', 'meeting_url', 'objectives', 'observations', 'status', 'created_by', 'updated_by', 'completed_at', 'cancelled_at'];

    protected $casts = ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'completed_at' => 'datetime', 'cancelled_at' => 'datetime'];

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }

    public function learningPlan(): BelongsTo
    {
        return $this->belongsTo(LearningPlan::class);
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(LearningGroup::class, 'learning_group_id');
    }

    public function tutor(): BelongsTo
    {
        return $this->belongsTo(TutorProfile::class, 'tutor_profile_id');
    }

    public function attendance(): HasMany
    {
        return $this->hasMany(SessionAttendance::class);
    }
}
