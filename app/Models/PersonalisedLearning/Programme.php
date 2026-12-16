<?php

namespace App\Models\PersonalisedLearning;

use App\Models\MyClass;
use App\Models\School;
use App\Models\User;
use App\Traits\InSchool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Programme extends Model
{
    use HasFactory;
    use InSchool;
    use SoftDeletes;

    public const STATUSES = [
        'draft' => 'Draft',
        'active' => 'Active',
        'inactive' => 'Inactive',
        'archived' => 'Archived',
    ];

    public const PRICING_TYPES = [
        'free' => 'Free',
        'paid' => 'Paid',
        'subsidised' => 'Subsidised',
    ];

    public const DELIVERY_METHODS = [
        'physical' => 'Physical lessons',
        'online_live' => 'Online live lessons',
        'self_paced' => 'Self-paced learning',
        'blended' => 'Blended learning',
    ];

    protected $table = 'pl_programmes';

    protected $fillable = [
        'school_id', 'code', 'name', 'slug', 'summary', 'description', 'requirements',
        'expected_outcomes', 'delivery_methods', 'status', 'pricing_type', 'price',
        'currency', 'capacity', 'enrolment_opens_at', 'enrolment_closes_at',
        'requires_parent_consent', 'requires_coordinator_approval',
        'requires_admin_approval', 'requires_financial_clearance', 'created_by',
        'updated_by', 'published_at', 'archived_at',
    ];

    protected $casts = [
        'delivery_methods' => 'array',
        'price' => 'decimal:2',
        'capacity' => 'integer',
        'enrolment_opens_at' => 'datetime',
        'enrolment_closes_at' => 'datetime',
        'requires_parent_consent' => 'boolean',
        'requires_coordinator_approval' => 'boolean',
        'requires_admin_approval' => 'boolean',
        'requires_financial_clearance' => 'boolean',
        'published_at' => 'datetime',
        'archived_at' => 'datetime',
    ];

    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('status', 'active')
            ->where(fn (Builder $query) => $query->whereNull('enrolment_opens_at')->orWhere('enrolment_opens_at', '<=', now()))
            ->where(fn (Builder $query) => $query->whereNull('enrolment_closes_at')->orWhere('enrolment_closes_at', '>=', now()));
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function pathways(): BelongsToMany
    {
        return $this->belongsToMany(Pathway::class, 'pl_programme_pathway', 'programme_id', 'pathway_id')
            ->withTimestamps();
    }

    public function targetClasses(): BelongsToMany
    {
        return $this->belongsToMany(MyClass::class, 'pl_programme_class', 'programme_id', 'my_class_id')
            ->withTimestamps();
    }

    public function coordinators(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'pl_programme_coordinator', 'programme_id', 'user_id')
            ->withPivot(['assigned_by', 'assigned_at'])
            ->withTimestamps();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
