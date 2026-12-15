<?php

namespace App\Models\PersonalisedLearning;

use App\Models\FeeInvoice;
use App\Models\FeeInvoiceRecord;
use App\Models\User;
use App\Traits\InSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FinancialCharge extends Model
{
    use InSchool;

    protected $table = 'pl_financial_charges';

    protected $fillable = ['school_id', 'enrolment_id', 'learning_plan_id', 'course_id', 'learning_group_id', 'fee_invoice_id', 'fee_invoice_record_id', 'charge_scope', 'billing_type', 'installment_number', 'installment_count', 'amount_minor', 'currency', 'due_date', 'created_by'];

    protected $casts = ['amount_minor' => 'integer', 'installment_number' => 'integer', 'installment_count' => 'integer', 'due_date' => 'date'];

    public function enrolment(): BelongsTo
    {
        return $this->belongsTo(Enrolment::class);
    }

    public function learningPlan(): BelongsTo
    {
        return $this->belongsTo(LearningPlan::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function learningGroup(): BelongsTo
    {
        return $this->belongsTo(LearningGroup::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(FeeInvoice::class, 'fee_invoice_id');
    }

    public function invoiceRecord(): BelongsTo
    {
        return $this->belongsTo(FeeInvoiceRecord::class, 'fee_invoice_record_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function supportAwards(): HasMany
    {
        return $this->hasMany(FinancialSupportAward::class);
    }

    public function outstandingMinor(): int
    {
        $record = $this->invoiceRecord;

        return max(0, (int) $record->getRawOriginal('amount') + (int) $record->getRawOriginal('fine') - (int) $record->getRawOriginal('paid') - (int) $record->getRawOriginal('waiver'));
    }
}
