<?php

namespace App\Models\PersonalisedLearning;

use App\Models\Subject;
use App\Models\User;
use App\Traits\InSchool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TutorProfile extends Model
{
    use InSchool;

    public const TYPES = ['internal' => 'Internal Water Spring teacher', 'external' => 'External specialist'];

    public const VERIFICATION_STATUSES = ['pending' => 'Pending verification', 'verified' => 'Verified', 'rejected' => 'Rejected', 'suspended' => 'Suspended'];

    protected $table = 'pl_tutor_profiles';

    protected $fillable = ['school_id', 'user_id', 'tutor_type', 'qualifications', 'teaching_experience_years', 'specialisations', 'availability', 'student_capacity', 'verification_status', 'verified_by', 'verified_at', 'verification_notes', 'is_active', 'created_by', 'updated_by'];

    protected $casts = ['availability' => 'array', 'teaching_experience_years' => 'integer', 'student_capacity' => 'integer', 'verified_at' => 'datetime', 'is_active' => 'boolean'];

    public function scopeAssignable(Builder $query): Builder
    {
        return $query->where('is_active', true)->where('verification_status', 'verified')->whereHas('user', fn (Builder $user) => $user->where('locked', false));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function subjects(): BelongsToMany
    {
        return $this->belongsToMany(Subject::class, 'pl_tutor_subject');
    }

    public function pathways(): BelongsToMany
    {
        return $this->belongsToMany(Pathway::class, 'pl_tutor_pathway');
    }

    public function programmes(): BelongsToMany
    {
        return $this->belongsToMany(Programme::class, 'pl_tutor_programme');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(TutorAssignment::class);
    }

    public function activeAssignments(): HasMany
    {
        return $this->assignments()->where('status', 'active');
    }
}
