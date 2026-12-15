<?php

namespace App\Models\PersonalisedLearning;

use App\Models\Assessment\Assessment;
use App\Models\Assignment;
use App\Traits\InSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssessmentLink extends Model
{
    use InSchool;

    public const SOURCE_TYPES = ['assignment' => 'Assignment', 'cbt_assessment' => 'CBT assessment'];

    protected $table = 'pl_assessment_links';

    protected $fillable = ['school_id', 'course_id', 'course_module_id', 'lesson_id', 'source_type', 'assignment_id', 'assessment_id', 'title', 'status', 'created_by'];

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function module(): BelongsTo
    {
        return $this->belongsTo(CourseModule::class, 'course_module_id');
    }

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class);
    }

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class);
    }

    public function objectives(): BelongsToMany
    {
        return $this->belongsToMany(LearningObjective::class, 'pl_assessment_link_objective')->withPivot('weight')->withTimestamps();
    }

    public function evidence(): HasMany
    {
        return $this->hasMany(AssessmentEvidence::class);
    }
}
