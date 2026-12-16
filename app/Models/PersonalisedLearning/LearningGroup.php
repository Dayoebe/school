<?php

namespace App\Models\PersonalisedLearning;

use App\Traits\InSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class LearningGroup extends Model
{
    use InSchool;
    use SoftDeletes;

    protected $table = 'pl_learning_groups';

    protected $fillable = ['school_id', 'programme_id', 'course_id', 'pathway_id', 'tutor_profile_id', 'name', 'maximum_capacity', 'delivery_method', 'schedule_summary', 'status', 'created_by', 'updated_by'];

    protected $casts = ['maximum_capacity' => 'integer'];

    public function programme(): BelongsTo
    {
        return $this->belongsTo(Programme::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function pathway(): BelongsTo
    {
        return $this->belongsTo(Pathway::class);
    }

    public function tutor(): BelongsTo
    {
        return $this->belongsTo(TutorProfile::class, 'tutor_profile_id');
    }

    public function members(): HasMany
    {
        return $this->hasMany(LearningGroupMember::class);
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(LearningSession::class);
    }
}
