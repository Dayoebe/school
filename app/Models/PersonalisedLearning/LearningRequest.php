<?php

namespace App\Models\PersonalisedLearning;

use App\Models\StudentRecord;
use App\Models\Subject;
use App\Models\User;
use App\Traits\InSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class LearningRequest extends Model
{
    use HasFactory;
    use InSchool;
    use SoftDeletes;

    public const STATUSES = [
        'draft' => 'Draft',
        'submitted' => 'Submitted',
        'under_review' => 'Under review',
        'assessment_required' => 'Assessment required',
        'awaiting_parent_consent' => 'Awaiting parent consent',
        'awaiting_approval' => 'Awaiting approval',
        'approved' => 'Approved',
        'active' => 'Active',
        'rejected' => 'Rejected',
        'withdrawn' => 'Withdrawn',
        'cancelled' => 'Cancelled',
    ];

    public const REQUESTER_TYPES = [
        'parent' => 'Parent request',
        'student' => 'Student request',
        'teacher' => 'Teacher recommendation',
    ];

    protected $table = 'pl_learning_requests';

    protected $fillable = [
        'school_id', 'student_record_id', 'programme_id', 'pathway_id', 'subject_id',
        'requested_by', 'requester_type', 'status', 'learning_area', 'reason',
        'learning_needs', 'interests', 'preferred_delivery_methods',
        'recommended_intervention', 'suggested_objectives', 'confidential_observations',
        'additional_comments', 'school_feedback', 'proposed_plan_summary',
        'assigned_coordinator_id', 'current_reviewer_id', 'requires_parent_consent',
        'requires_coordinator_approval', 'requires_admin_approval',
        'requires_financial_clearance', 'quoted_fee', 'currency', 'financial_status',
        'rejection_reason', 'submitted_at', 'review_started_at', 'decided_at',
        'activated_at', 'closed_at',
    ];

    protected $casts = [
        'preferred_delivery_methods' => 'array',
        'requires_parent_consent' => 'boolean',
        'requires_coordinator_approval' => 'boolean',
        'requires_admin_approval' => 'boolean',
        'requires_financial_clearance' => 'boolean',
        'quoted_fee' => 'decimal:2',
        'submitted_at' => 'datetime',
        'review_started_at' => 'datetime',
        'decided_at' => 'datetime',
        'activated_at' => 'datetime',
        'closed_at' => 'datetime',
    ];

    public function studentRecord(): BelongsTo
    {
        return $this->belongsTo(StudentRecord::class);
    }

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

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function coordinator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_coordinator_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'current_reviewer_id');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(RequestStatusHistory::class)->orderBy('occurred_at');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(RequestReview::class)->latest();
    }

    public function consents(): HasMany
    {
        return $this->hasMany(ParentConsent::class)->latest('decided_at');
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(RequestApproval::class)->latest('decided_at');
    }

    public function enrolment(): HasOne
    {
        return $this->hasOne(Enrolment::class);
    }

    public function hasGrantedConsent(): bool
    {
        return ! $this->requires_parent_consent
            || $this->consents()->latest('decided_at')->value('decision') === 'granted';
    }

    public function hasApproval(string $stage): bool
    {
        return $this->approvals()->where('stage', $stage)->latest('decided_at')->value('decision') === 'approved';
    }
}
