<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LibraryLoanNotification extends Model
{
    protected $fillable = [
        'school_resource_loan_id', 'recipient_id', 'event', 'deduplication_key',
        'title', 'message', 'read_at',
    ];

    protected $casts = ['read_at' => 'datetime'];

    public function loan(): BelongsTo
    {
        return $this->belongsTo(SchoolResourceLoan::class, 'school_resource_loan_id');
    }

    public function recipient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recipient_id');
    }
}
