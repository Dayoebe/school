<?php

namespace App\Models\PersonalisedLearning;

use App\Models\StudentRecord;
use App\Models\Subject;
use App\Models\User;
use App\Traits\InSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class LearningPlan extends Model
{
    use InSchool;
    use SoftDeletes;

    public const STATUSES = ['draft' => 'Draft', 'active' => 'Active', 'paused' => 'Paused', 'completed' => 'Completed', 'archived' => 'Archived'];

    protected $table = 'pl_learning_plans';

    protected $fillable = ['school_id', 'enrolment_id', 'student_record_id', 'pathway_id', 'subject_id', 'learning_area', 'status', 'current_version', 'review_frequency', 'start_date', 'target_completion_date', 'next_review_date', 'primary_tutor_profile_id', 'created_by', 'updated_by', 'activated_at', 'completed_at', 'archived_at'];

    protected $casts = ['current_version' => 'integer', 'start_date' => 'date', 'target_completion_date' => 'date', 'next_review_date' => 'date', 'activated_at' => 'datetime', 'completed_at' => 'datetime', 'archived_at' => 'datetime'];

    public function enrolment(): BelongsTo
    {
        return $this->belongsTo(Enrolment::class);
    }

    public function studentRecord(): BelongsTo
    {
        return $this->belongsTo(StudentRecord::class);
    }

    public function pathway(): BelongsTo
    {
        return $this->belongsTo(Pathway::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function primaryTutor(): BelongsTo
    {
        return $this->belongsTo(TutorProfile::class, 'primary_tutor_profile_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(LearningPlanVersion::class)->orderByDesc('version');
    }

    public function objectives(): HasMany
    {
        return $this->hasMany(LearningObjective::class)->orderByRaw("FIELD(priority, 'high', 'medium', 'low')")->orderBy('target_date');
    }

    public function baselines(): HasMany
    {
        return $this->hasMany(BaselineAssessment::class)->latest('assessment_date');
    }

    public function progressReviews(): HasMany
    {
        return $this->hasMany(ProgressReview::class)->latest('reviewed_on');
    }

    public function tutorAssignments(): HasMany
    {
        return $this->hasMany(TutorAssignment::class)->latest('starts_on');
    }

    public function progressReports(): HasMany
    {
        return $this->hasMany(ProgressReport::class)->latest('version');
    }

    public function courseEnrolments(): HasMany
    {
        return $this->hasMany(CourseEnrolment::class);
    }

    public function certificates(): HasMany
    {
        return $this->hasMany(Certificate::class);
    }
}
