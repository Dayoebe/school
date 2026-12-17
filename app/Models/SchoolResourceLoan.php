<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SchoolResourceLoan extends Model
{
    public const PENDING = 'pending';

    public const APPROVED = 'approved';

    public const BORROWED = 'borrowed';

    public const RETURNED = 'returned';

    public const REJECTED = 'rejected';

    protected $fillable = ['school_resource_id', 'borrower_id', 'quantity', 'status', 'requested_at', 'approved_at', 'approved_by', 'rejected_at', 'rejected_by', 'rejection_reason', 'issued_at', 'due_at', 'returned_at', 'condition_on_return', 'notes', 'issued_by', 'received_by'];

    protected $casts = ['requested_at' => 'datetime', 'approved_at' => 'datetime', 'rejected_at' => 'datetime', 'issued_at' => 'datetime', 'due_at' => 'datetime', 'returned_at' => 'datetime'];

    protected $appends = ['display_status'];

    public function resource(): BelongsTo
    {
        return $this->belongsTo(SchoolResource::class, 'school_resource_id');
    }

    public function borrower(): BelongsTo
    {
        return $this->belongsTo(User::class, 'borrower_id');
    }

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(LibraryLoanNotification::class);
    }

    public function getDisplayStatusAttribute(): string
    {
        return $this->status === self::BORROWED && $this->due_at?->isPast() ? 'overdue' : $this->status;
    }

    public function scopeOutstanding(Builder $query): Builder
    {
        return $query->where('status', self::BORROWED)->whereNull('returned_at');
    }

    public function scopeOverdue(Builder $query): Builder
    {
        return $query->outstanding()->whereNotNull('due_at')->where('due_at', '<', now());
    }
}
