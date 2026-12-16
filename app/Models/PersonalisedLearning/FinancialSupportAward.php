<?php

namespace App\Models\PersonalisedLearning;

use App\Models\User;
use App\Traits\InSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FinancialSupportAward extends Model
{
    use InSchool;

    protected $table = 'pl_financial_support_awards';

    protected $fillable = ['school_id', 'enrolment_id', 'financial_charge_id', 'support_type', 'value_type', 'amount_minor', 'percentage_basis_points', 'sponsor_name', 'reason', 'status', 'requested_by', 'decided_by', 'decided_at'];

    protected $casts = ['amount_minor' => 'integer', 'percentage_basis_points' => 'integer', 'decided_at' => 'datetime'];

    public function enrolment(): BelongsTo
    {
        return $this->belongsTo(Enrolment::class);
    }

    public function financialCharge(): BelongsTo
    {
        return $this->belongsTo(FinancialCharge::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(FinancialSupportHistory::class);
    }
}
