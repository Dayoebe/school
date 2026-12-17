<?php

namespace App\Services\PersonalisedLearning;

use App\Models\Fee;
use App\Models\FeeCategory;
use App\Models\FeeInvoice;
use App\Models\FeeInvoiceRecord;
use App\Models\ParentRecord;
use App\Models\PersonalisedLearning\Enrolment;
use App\Models\PersonalisedLearning\FinancialCharge;
use App\Models\PersonalisedLearning\FinancialSupportAward;
use App\Models\PersonalisedLearning\FinancialSupportHistory;
use App\Models\User;
use App\Services\AuditTrail;
use Brick\Money\Money;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PersonalisedFinanceService
{
    public function createCharges(User $actor, Enrolment $enrolment, string $amount, int $installments, string $firstDueDate): array
    {
        $this->authorise($actor, $enrolment);
        $totalMinor = Money::of($amount, config('app.currency'))->getMinorAmount()->toInt();
        if ($totalMinor <= 0 || $installments < 1 || $installments > 12) {
            throw ValidationException::withMessages(['chargeAmount' => 'Enter a positive total and between 1 and 12 installments.']);
        }

        return DB::transaction(function () use ($actor, $enrolment, $totalMinor, $installments, $firstDueDate): array {
            $locked = Enrolment::query()->with(['studentRecord.user', 'learningRequest', 'programme'])->lockForUpdate()->findOrFail($enrolment->id);
            $this->authorise($actor, $locked);
            DB::table('schools')->where('id', $actor->school_id)->lockForUpdate()->first();
            if ($locked->studentRecord?->user === null) {
                throw ValidationException::withMessages(['enrolment' => 'This enrolment is not connected to a student account.']);
            }
            if (FinancialCharge::query()->where('enrolment_id', $locked->id)->exists()) {
                throw ValidationException::withMessages(['enrolment' => 'Charges already exist for this enrolment. Add support or use the existing invoices.']);
            }

            $fee = $this->feeFor($actor);
            $base = intdiv($totalMinor, $installments);
            $remainder = $totalMinor % $installments;
            $charges = [];
            for ($number = 1; $number <= $installments; $number++) {
                $minor = $base + ($number <= $remainder ? 1 : 0);
                $dueDate = Carbon::parse($firstDueDate)->addMonthsNoOverflow($number - 1)->toDateString();
                $invoice = FeeInvoice::query()->create([
                    'name' => $this->invoiceNumber((int) $actor->school_id),
                    'issue_date' => now()->toDateString(), 'due_date' => $dueDate,
                    'note' => 'Personalised learning · '.($locked->programme?->name ?: 'individual programme').' · installment '.$number.' of '.$installments,
                    'user_id' => $locked->studentRecord->user_id,
                    'my_class_id' => $locked->studentRecord->my_class_id,
                    'section_id' => $locked->studentRecord->section_id,
                ]);
                $record = $invoice->feeInvoiceRecords()->create([
                    'fee_id' => $fee->id, 'amount' => Money::ofMinor($minor, config('app.currency')), 'waiver' => 0, 'fine' => 0,
                ]);
                $charges[] = FinancialCharge::query()->create([
                    'school_id' => $actor->school_id, 'enrolment_id' => $locked->id,
                    'learning_plan_id' => $locked->learningPlan?->id, 'fee_invoice_id' => $invoice->id,
                    'fee_invoice_record_id' => $record->id, 'charge_scope' => 'programme',
                    'billing_type' => $installments > 1 ? 'installment' : 'one_time',
                    'installment_number' => $number, 'installment_count' => $installments,
                    'amount_minor' => $minor, 'currency' => strtoupper((string) config('app.currency')),
                    'due_date' => $dueDate, 'created_by' => $actor->id,
                ]);
            }
            app(AuditTrail::class)->record((int) $actor->school_id, 'finance', 'pl.charges_created', 'Personalised learning invoices were created in the shared fee ledger.', $locked, null, ['total_minor' => $totalMinor, 'installments' => $installments], actor: $actor);

            return $charges;
        }, 3);
    }

    public function requestSupport(User $actor, Enrolment $enrolment, array $data): FinancialSupportAward
    {
        abort_unless((int) $actor->school_id === (int) $enrolment->school_id, 403);
        $studentUserId = (int) $enrolment->studentRecord()->value('user_id');
        $isFamily = ($actor->hasRole('student') && (int) $actor->id === $studentUserId)
            || ($actor->hasRole('parent') && ParentRecord::query()->active()->where('user_id', $actor->id)->where('student_id', $studentUserId)->whereNotNull('verified_at')->exists());
        abort_unless($actor->can('manage personalised learning finance') || $isFamily, 403);
        $charge = FinancialCharge::query()->where('school_id', $actor->school_id)->where('enrolment_id', $enrolment->id)->findOrFail($data['financial_charge_id']);
        $amountMinor = $data['value_type'] === 'fixed' ? Money::of((string) $data['amount'], config('app.currency'))->getMinorAmount()->toInt() : null;
        $basisPoints = $data['value_type'] === 'percentage' ? (int) round(((float) $data['percentage']) * 100) : null;
        if (($amountMinor !== null && $amountMinor <= 0) || ($basisPoints !== null && ($basisPoints < 1 || $basisPoints > 10000))) {
            throw ValidationException::withMessages(['supportAmount' => 'Enter a valid support amount or percentage.']);
        }

        return DB::transaction(function () use ($actor, $enrolment, $charge, $data, $amountMinor, $basisPoints): FinancialSupportAward {
            $award = FinancialSupportAward::query()->create([
                'school_id' => $actor->school_id, 'enrolment_id' => $enrolment->id, 'financial_charge_id' => $charge->id,
                'support_type' => $data['support_type'], 'value_type' => $data['value_type'], 'amount_minor' => $amountMinor,
                'percentage_basis_points' => $basisPoints, 'sponsor_name' => filled($data['sponsor_name'] ?? null) ? trim($data['sponsor_name']) : null,
                'reason' => trim($data['reason']), 'status' => 'pending', 'requested_by' => $actor->id,
            ]);
            $this->history($award, null, 'pending', $actor, 'Financial support requested.');
            app(AuditTrail::class)->record((int) $actor->school_id, 'finance', 'pl.support_requested', 'Financial support was requested for a personalised learning charge.', $award, null, ['support_type' => $award->support_type], actor: $actor);

            return $award;
        });
    }

    public function decideSupport(User $actor, FinancialSupportAward $award, string $decision, ?string $comment = null): FinancialSupportAward
    {
        abort_unless($actor->can('manage personalised learning finance') && (int) $actor->school_id === (int) $award->school_id, 403);
        if (! in_array($decision, ['approved', 'rejected'], true)) {
            throw ValidationException::withMessages(['support' => 'Select approve or reject.']);
        }

        $result = DB::transaction(function () use ($actor, $award, $decision, $comment): FinancialSupportAward {
            $locked = FinancialSupportAward::query()->with('financialCharge.invoiceRecord')->lockForUpdate()->findOrFail($award->id);
            if ($locked->status !== 'pending') {
                throw ValidationException::withMessages(['support' => 'This support request has already been decided.']);
            }
            if ($decision === 'approved') {
                $record = FeeInvoiceRecord::query()->lockForUpdate()->findOrFail($locked->financialCharge->fee_invoice_record_id);
                $grossMinor = (int) $record->getRawOriginal('amount') + (int) $record->getRawOriginal('fine');
                $paidMinor = (int) $record->getRawOriginal('paid');
                $requestedMinor = $locked->value_type === 'percentage'
                    ? intdiv(($grossMinor * (int) $locked->percentage_basis_points) + 5000, 10000)
                    : (int) $locked->amount_minor;
                $currentWaiverMinor = (int) $record->getRawOriginal('waiver');
                $additionalWaiverMinor = min(max(0, $grossMinor - $paidMinor - $currentWaiverMinor), $requestedMinor);
                if ($additionalWaiverMinor <= 0) {
                    throw ValidationException::withMessages(['support' => 'This invoice has no balance available for financial support.']);
                }
                $record->update(['waiver' => Money::ofMinor($currentWaiverMinor + $additionalWaiverMinor, config('app.currency'))]);
            }
            $locked->update(['status' => $decision, 'decided_by' => $actor->id, 'decided_at' => now()]);
            $this->history($locked, 'pending', $decision, $actor, $comment);
            app(AuditTrail::class)->record((int) $actor->school_id, 'finance', 'pl.support_decided', 'A personalised learning support request was decided.', $locked, ['status' => 'pending'], ['status' => $decision], actor: $actor);

            return $locked->fresh();
        }, 3);

        if ($decision === 'approved') {
            $this->refreshClearance($actor, $result->enrolment);
        }

        return $result;
    }

    public function refreshClearance(User $actor, Enrolment $enrolment): bool
    {
        $this->authorise($actor, $enrolment);
        $charges = FinancialCharge::query()->with('invoiceRecord')->where('enrolment_id', $enrolment->id)->get();
        if ($charges->isEmpty() || $charges->contains(fn (FinancialCharge $charge) => $charge->outstandingMinor() > 0)) {
            return false;
        }
        $request = $enrolment->learningRequest()->first();
        if ($request?->status === 'awaiting_approval' && $request->requires_financial_clearance) {
            $type = FinancialSupportAward::query()->where('enrolment_id', $enrolment->id)->where('status', 'approved')->latest('decided_at')->value('support_type');
            $status = $type === 'sponsorship' ? 'sponsored' : ($type ? 'waived' : 'cleared');
            app(LearningRequestService::class)->markFinancialClearance($actor, $request, $status, 'Shared fee ledger balance confirmed as cleared.');
        }

        return true;
    }

    private function feeFor(User $actor): Fee
    {
        $category = FeeCategory::query()->firstOrCreate(
            ['school_id' => $actor->school_id, 'name' => 'Personalised Learning'],
            ['description' => 'Charges generated by Elites Personalised Learning.']
        );

        return Fee::query()->firstOrCreate(
            ['fee_category_id' => $category->id, 'name' => 'Personalised Learning Programme'],
            ['description' => 'Programme, course, plan and group personalised-learning charges.', 'default_amount' => 0, 'default_waiver_type' => Fee::WAIVER_NONE, 'default_waiver_amount' => 0, 'default_waiver_basis_points' => 0, 'default_fine' => 0, 'status' => 'approved', 'approval_version' => 1, 'approved_by' => $actor->id, 'approved_at' => now()]
        );
    }

    private function invoiceNumber(int $schoolId): string
    {
        do {
            $number = 'PL-'.$schoolId.'-'.now()->format('ymd').'-'.strtoupper(Str::random(6));
        } while (FeeInvoice::withTrashed()->where('name', $number)->exists());

        return $number;
    }

    private function authorise(User $actor, Enrolment $enrolment): void
    {
        abort_unless($actor->can('manage personalised learning finance') && (int) $actor->school_id === (int) $enrolment->school_id, 403);
    }

    private function history(FinancialSupportAward $award, ?string $from, string $to, User $actor, ?string $comment): void
    {
        FinancialSupportHistory::query()->create(['financial_support_award_id' => $award->id, 'from_status' => $from, 'to_status' => $to, 'comment' => filled($comment) ? trim($comment) : null, 'snapshot' => $award->fresh()->toArray(), 'actor_id' => $actor->id, 'occurred_at' => now()]);
    }
}
