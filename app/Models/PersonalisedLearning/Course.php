<?php

namespace App\Models\PersonalisedLearning;

use App\Models\MediaAsset;
use App\Models\MyClass;
use App\Models\Subject;
use App\Models\User;
use App\Traits\InSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Course extends Model
{
    use InSchool;
    use SoftDeletes;

    public const STATUSES = ['draft' => 'Draft', 'pending_review' => 'Pending review', 'published' => 'Published', 'archived' => 'Archived'];

    public const DIFFICULTIES = ['foundation' => 'Foundation', 'developing' => 'Developing', 'secure' => 'Secure', 'advanced' => 'Advanced'];

    public const PRICING_TYPES = ['programme' => 'Included in programme', 'free' => 'Free', 'paid' => 'Paid separately'];

    protected $table = 'pl_courses';

    protected $fillable = ['school_id', 'programme_id', 'pathway_id', 'subject_id', 'instructor_profile_id', 'cover_media_asset_id', 'code', 'title', 'slug', 'description', 'learning_area', 'difficulty', 'learning_objectives', 'prerequisites', 'estimated_duration_minutes', 'pricing_type', 'price', 'currency', 'status', 'created_by', 'updated_by', 'reviewed_by', 'reviewed_at', 'published_at', 'archived_at'];

    protected $casts = ['estimated_duration_minutes' => 'integer', 'price' => 'decimal:2', 'reviewed_at' => 'datetime', 'published_at' => 'datetime', 'archived_at' => 'datetime'];

    public function programme(): BelongsTo
    {
        return $this->belongsTo(Programme::class);
    }

    public function pathway(): BelongsTo
    {
        return $this->belongsTo(Pathway::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function instructor(): BelongsTo
    {
        return $this->belongsTo(TutorProfile::class, 'instructor_profile_id');
    }

    public function cover(): BelongsTo
    {
        return $this->belongsTo(MediaAsset::class, 'cover_media_asset_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function targetClasses(): BelongsToMany
    {
        return $this->belongsToMany(MyClass::class, 'pl_course_class');
    }

    public function modules(): HasMany
    {
        return $this->hasMany(CourseModule::class)->orderBy('sort_order');
    }

    public function enrolments(): HasMany
    {
        return $this->hasMany(CourseEnrolment::class);
    }

    public function groups(): HasMany
    {
        return $this->hasMany(LearningGroup::class);
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(LearningSession::class);
    }

    public function assessmentLinks(): HasMany
    {
        return $this->hasMany(AssessmentLink::class);
    }
}
