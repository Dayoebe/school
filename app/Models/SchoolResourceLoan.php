<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SchoolResourceLoan extends Model
{
    use HasFactory;

    protected $fillable = [
        'school_id', 'school_resource_id', 'borrower_id', 'quantity', 'issued_at', 'due_at',
        'returned_at', 'condition_on_return', 'notes', 'issued_by', 'received_by',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'issued_at' => 'datetime',
        'due_at' => 'datetime',
        'returned_at' => 'datetime',
    ];

    public function scopeForSchool(Builder $query, int $schoolId): Builder
    {
        return $query->where('school_id', $schoolId);
    }

    public function resource(): BelongsTo
    {
        return $this->belongsTo(SchoolResource::class, 'school_resource_id')->withTrashed();
    }

    public function borrower(): BelongsTo
    {
        return $this->belongsTo(User::class, 'borrower_id')->withTrashed();
    }

    public function issuedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by')->withTrashed();
    }

    public function receivedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by')->withTrashed();
    }
}
