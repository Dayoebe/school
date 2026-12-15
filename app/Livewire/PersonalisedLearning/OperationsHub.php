<?php

namespace App\Livewire\PersonalisedLearning;

use App\Models\FeePaymentTransaction;
use App\Models\ParentRecord;
use App\Models\PersonalisedLearning\Certificate;
use App\Models\PersonalisedLearning\CertificateTemplate;
use App\Models\PersonalisedLearning\Enrolment;
use App\Models\PersonalisedLearning\FinancialCharge;
use App\Models\PersonalisedLearning\FinancialSupportAward;
use App\Models\PersonalisedLearning\LearningObjective;
use App\Models\PersonalisedLearning\LearningPlan;
use App\Models\PersonalisedLearning\LearningRequest;
use App\Models\PersonalisedLearning\LearningSession;
use App\Models\PersonalisedLearning\Pathway;
use App\Models\PersonalisedLearning\Programme;
use App\Models\PersonalisedLearning\SessionAttendance;
use App\Models\PersonalisedLearning\TutorProfile;
use App\Models\StudentPortfolioItem;
use App\Models\StudentRecord;
use App\Services\AuditTrail;
use App\Services\PersonalisedLearning\CompletionCertificateService;
use App\Services\PersonalisedLearning\PersonalisedFinanceService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;
use Livewire\Component;

class OperationsHub extends Component
{
    public string $tab = 'overview';

    public string $selectedEnrolmentId = '';

    public string $chargeAmount = '';

    public int $installmentCount = 1;

    public string $firstDueDate = '';

    public string $supportChargeId = '';

    public string $supportType = 'scholarship';

    public string $supportValueType = 'fixed';

    public string $supportAmount = '';

    public string $supportPercentage = '';

    public string $sponsorName = '';

    public string $supportReason = '';

    public string $certificatePlanId = '';

    public string $certificateCourseId = '';

    public string $pathwayFilter = '';

    public string $statusFilter = '';

    public string $dateFrom = '';

    public string $dateTo = '';

    public string $templateHeading = 'Certificate of Completion';

    public string $templateBody = 'This certifies that {student} has successfully completed {programme}.';

    public string $templateSignatoryName = '';

    public string $templateSignatoryTitle = '';

    public string $revocationReason = '';

    public function mount(): void
    {
        abort_unless(auth()->user()?->canAny(['view personalised learning', 'manage personalised learning finance', 'view personalised learning reports']), 403);
        $this->firstDueDate = now()->addWeek()->toDateString();
        $this->dateFrom = now()->startOfMonth()->toDateString();
        $this->dateTo = now()->endOfMonth()->toDateString();
        $this->selectedEnrolmentId = (string) ($this->accessibleEnrolments()->value('pl_enrolments.id') ?: '');
        if (! $this->canReport()) {
            $this->tab = $this->canViewFinance() ? 'finance' : 'completion';
        }
        $template = CertificateTemplate::query()->where('school_id', auth()->user()->school_id)->where('name', 'Standard completion')->first();
        if ($template) {
            $this->templateHeading = $template->heading;
            $this->templateBody = $template->body_template;
            $this->templateSignatoryName = (string) $template->signatory_name;
            $this->templateSignatoryTitle = (string) $template->signatory_title;
        }
    }

    public function createCharges(PersonalisedFinanceService $finance): void
    {
        abort_unless($this->canManageFinance(), 403);
        $validated = $this->validate(['selectedEnrolmentId' => ['required', 'integer'], 'chargeAmount' => ['required', 'numeric', 'min:0.01', 'max:21474836.47'], 'installmentCount' => ['required', 'integer', 'min:1', 'max:12'], 'firstDueDate' => ['required', 'date', 'after_or_equal:today']]);
        $enrolment = Enrolment::query()->where('school_id', auth()->user()->school_id)->findOrFail($validated['selectedEnrolmentId']);
        $finance->createCharges(auth()->user(), $enrolment, (string) $validated['chargeAmount'], (int) $validated['installmentCount'], $validated['firstDueDate']);
        $this->reset(['chargeAmount']);
        $this->installmentCount = 1;
        session()->flash('success', 'Personalised-learning invoice'.($validated['installmentCount'] > 1 ? ' installments were' : ' was').' created in the shared fee ledger.');
    }

    public function requestSupport(PersonalisedFinanceService $finance): void
    {
        $validated = $this->validate([
            'selectedEnrolmentId' => ['required', 'integer'], 'supportChargeId' => ['required', 'integer'],
            'supportType' => ['required', Rule::in(['scholarship', 'sponsorship', 'fee_waiver'])],
            'supportValueType' => ['required', Rule::in(['fixed', 'percentage'])],
            'supportAmount' => ['nullable', 'required_if:supportValueType,fixed', 'numeric', 'min:0.01'],
            'supportPercentage' => ['nullable', 'required_if:supportValueType,percentage', 'numeric', 'min:0.01', 'max:100'],
            'sponsorName' => ['nullable', 'string', 'max:255'], 'supportReason' => ['required', 'string', 'min:10', 'max:3000'],
        ]);
        $enrolment = $this->accessibleEnrolments()->findOrFail($validated['selectedEnrolmentId']);
        $finance->requestSupport(auth()->user(), $enrolment, ['financial_charge_id' => $validated['supportChargeId'], 'support_type' => $validated['supportType'], 'value_type' => $validated['supportValueType'], 'amount' => $validated['supportAmount'], 'percentage' => $validated['supportPercentage'], 'sponsor_name' => $validated['sponsorName'], 'reason' => $validated['supportReason']]);
        $this->reset(['supportAmount', 'supportPercentage', 'sponsorName', 'supportReason']);
        session()->flash('success', 'Financial support request submitted for an authorised decision.');
    }

    public function decideSupport(int $awardId, string $decision, PersonalisedFinanceService $finance): void
    {
        $award = FinancialSupportAward::query()->where('school_id', auth()->user()->school_id)->findOrFail($awardId);
        $finance->decideSupport(auth()->user(), $award, $decision);
        session()->flash('success', 'Financial support request '.$decision.'. The full decision history is preserved.');
    }

    public function syncClearance(PersonalisedFinanceService $finance): void
    {
        abort_unless($this->canManageFinance(), 403);
        $enrolment = Enrolment::query()->where('school_id', auth()->user()->school_id)->findOrFail($this->selectedEnrolmentId);
        $cleared = $finance->refreshClearance(auth()->user(), $enrolment);
        session()->flash($cleared ? 'success' : 'error', $cleared ? 'The shared ledger confirms financial clearance.' : 'This enrolment still has an outstanding balance.');
    }

    public function issueCertificate(CompletionCertificateService $certificates): void
    {
        $validated = $this->validate(['certificatePlanId' => ['required', 'integer'], 'certificateCourseId' => ['nullable', 'integer']]);
        $plan = $this->accessiblePlans()->findOrFail($validated['certificatePlanId']);
        $course = filled($validated['certificateCourseId']) ? $plan->courseEnrolments()->where('course_id', $validated['certificateCourseId'])->firstOrFail()->course : null;
        $certificate = $certificates->issue(auth()->user(), $plan, $course);
        session()->flash('success', 'Certificate '.$certificate->certificate_number.' issued and added to the student portfolio.');
    }

    public function saveCertificateTemplate(): void
    {
        abort_unless(auth()->user()->canAny(['manage personalised learning plans', 'view personalised learning reports']), 403);
        $validated = $this->validate([
            'templateHeading' => ['required', 'string', 'max:255'],
            'templateBody' => ['required', 'string', 'max:3000'],
            'templateSignatoryName' => ['nullable', 'string', 'max:255'],
            'templateSignatoryTitle' => ['nullable', 'string', 'max:255'],
        ]);
        if (! str_contains($validated['templateBody'], '{student}') || ! str_contains($validated['templateBody'], '{programme}')) {
            $this->addError('templateBody', 'Keep both {student} and {programme} placeholders in the certificate wording.');

            return;
        }
        $template = CertificateTemplate::query()->updateOrCreate(
            ['school_id' => auth()->user()->school_id, 'name' => 'Standard completion'],
            ['heading' => trim($validated['templateHeading']), 'body_template' => trim($validated['templateBody']), 'signatory_name' => filled($validated['templateSignatoryName']) ? trim($validated['templateSignatoryName']) : null, 'signatory_title' => filled($validated['templateSignatoryTitle']) ? trim($validated['templateSignatoryTitle']) : null, 'completion_rules' => ['plan_completed' => true, 'all_objectives_achieved' => true, 'course_completed_when_selected' => true], 'is_active' => true, 'created_by' => auth()->id()]
        );
        app(AuditTrail::class)->record((int) auth()->user()->school_id, 'personalised_learning', 'pl.certificate_template_saved', 'The personalised learning certificate template was updated.', $template, actor: auth()->user());
        session()->flash('success', 'Certificate template saved. Already issued certificates retain their original snapshot.');
    }

    public function revokeCertificate(int $certificateId, CompletionCertificateService $certificates): void
    {
        $certificate = Certificate::query()->where('school_id', auth()->user()->school_id)->findOrFail($certificateId);
        $certificates->revoke(auth()->user(), $certificate, $this->revocationReason);
        $this->revocationReason = '';
        session()->flash('success', 'Certificate revoked and removed from the active portfolio without deleting its history.');
    }

    public function updatedSelectedEnrolmentId(): void
    {
        $this->supportChargeId = '';
    }

    public function exportReport()
    {
        abort_unless($this->canReport(), 403);
        $rows = Enrolment::query()->with(['studentRecord.user', 'programme', 'pathway', 'learningRequest', 'learningPlan'])
            ->where('school_id', auth()->user()->school_id)
            ->when($this->pathwayFilter, fn ($query) => $query->where('pathway_id', $this->pathwayFilter))
            ->when($this->statusFilter, fn ($query) => $query->where('status', $this->statusFilter))
            ->when($this->dateFrom, fn ($query) => $query->whereDate('enrolled_at', '>=', $this->dateFrom))
            ->when($this->dateTo, fn ($query) => $query->whereDate('enrolled_at', '<=', $this->dateTo))->orderBy('enrolled_at')->get();
        app(AuditTrail::class)->record((int) auth()->user()->school_id, 'personalised_learning', 'pl.operations_report_exported', 'A filtered personalised learning operations report was exported.', metadata: ['row_count' => $rows->count(), 'pathway_id' => $this->pathwayFilter ?: null, 'status' => $this->statusFilter ?: null], actor: auth()->user());

        return response()->streamDownload(function () use ($rows): void {
            $output = fopen('php://output', 'wb');
            fputcsv($output, ['Learner', 'Programme', 'Pathway', 'Enrolment status', 'Request status', 'Financial status', 'Plan status', 'Enrolled at']);
            foreach ($rows as $row) {
                fputcsv($output, [$row->studentRecord?->user?->name, $row->programme?->name ?: 'Individual plan', $row->pathway?->name, $row->status, $row->learningRequest?->status, $row->learningRequest?->financial_status, $row->learningPlan?->status, $row->enrolled_at?->toDateString()]);
            }
            fclose($output);
        }, 'personalised-learning-operations-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv']);
    }

    private function canManageFinance(): bool
    {
        return auth()->user()->can('manage personalised learning finance');
    }

    private function canReport(): bool
    {
        return auth()->user()->can('view personalised learning reports');
    }

    private function canViewFinance(): bool
    {
        return $this->canManageFinance() || auth()->user()->hasAnyRole(['student', 'parent']);
    }

    private function accessibleStudentRecordIds(): array
    {
        $user = auth()->user();
        if ($this->canReport() || $this->canManageFinance() || $user->can('manage personalised learning plans')) {
            return [];
        }
        if ($user->hasRole('student')) {
            return array_filter([(int) $user->studentRecord?->id]);
        }
        if ($user->hasRole('parent')) {
            return ParentRecord::query()->active()->where('user_id', $user->id)->whereNotNull('verified_at')->pluck('student_id')
                ->pipe(fn ($userIds) => StudentRecord::query()->whereIn('user_id', $userIds)->pluck('id')->map(fn ($id) => (int) $id)->all());
        }

        return LearningPlan::query()->where('school_id', $user->school_id)->whereHas('tutorAssignments.tutorProfile', fn ($query) => $query->where('user_id', $user->id))->pluck('student_record_id')->map(fn ($id) => (int) $id)->all();
    }

    private function accessibleEnrolments(): Builder
    {
        $ids = $this->accessibleStudentRecordIds();

        return Enrolment::query()->where('pl_enrolments.school_id', auth()->user()->school_id)
            ->when(! ($this->canReport() || $this->canManageFinance() || auth()->user()->can('manage personalised learning plans')), fn ($query) => $query->whereIn('student_record_id', $ids));
    }

    private function accessiblePlans(): Builder
    {
        $ids = $this->accessibleStudentRecordIds();

        return LearningPlan::query()->where('pl_learning_plans.school_id', auth()->user()->school_id)
            ->when(! ($this->canReport() || auth()->user()->can('manage personalised learning plans')), fn ($query) => $query->whereIn('student_record_id', $ids));
    }

    public function render()
    {
        $schoolId = (int) auth()->user()->school_id;
        $enrolmentsQuery = $this->accessibleEnrolments()->with(['studentRecord.user', 'programme', 'learningRequest'])
            ->when($this->canViewFinance(), fn ($query) => $query->with(['financialCharges.invoiceRecord', 'financialSupportAwards']));
        $enrolments = (clone $enrolmentsQuery)->latest()->get();
        $selected = $enrolments->firstWhere('id', (int) $this->selectedEnrolmentId);
        $plans = $this->accessiblePlans()->with(['studentRecord.user', 'enrolment.programme', 'courseEnrolments.course', 'objectives'])->latest()->get();
        $certificates = Certificate::query()->with(['learningPlan.studentRecord.user', 'course'])->where('school_id', $schoolId)
            ->whereIn('learning_plan_id', $plans->pluck('id'))->latest('issued_at')->get();
        $portfolioItems = StudentPortfolioItem::query()->where('school_id', $schoolId)->whereIn('student_id', $plans->pluck('studentRecord.user.id')->filter())->whereNotNull('pl_learning_plan_id')->approved()->latest()->limit(20)->get();
        $charges = $this->canViewFinance() ? ($selected?->financialCharges ?? collect()) : collect();
        $supportAwards = $this->canViewFinance() ? FinancialSupportAward::query()->with(['enrolment.studentRecord.user', 'financialCharge.invoiceRecord', 'histories.actor'])->where('school_id', $schoolId)
            ->when(! ($this->canReport() || $this->canManageFinance()), fn ($query) => $query->whereIn('enrolment_id', $enrolments->pluck('id')))->latest()->get() : collect();

        $reportEnrolments = Enrolment::query()->where('school_id', $schoolId)
            ->when($this->pathwayFilter, fn ($query) => $query->where('pathway_id', $this->pathwayFilter))
            ->when($this->statusFilter, fn ($query) => $query->where('status', $this->statusFilter))
            ->when($this->dateFrom, fn ($query) => $query->whereDate('enrolled_at', '>=', $this->dateFrom))
            ->when($this->dateTo, fn ($query) => $query->whereDate('enrolled_at', '<=', $this->dateTo));
        $metrics = [
            'enrolled' => (clone $reportEnrolments)->count(),
            'active_plans' => LearningPlan::query()->where('school_id', $schoolId)->where('status', 'active')->count(),
            'pending_requests' => LearningRequest::query()->where('school_id', $schoolId)->whereIn('status', ['submitted', 'under_review', 'assessment_required', 'awaiting_parent_consent', 'awaiting_approval'])->count(),
            'pending_consent' => LearningRequest::query()->where('school_id', $schoolId)->where('status', 'awaiting_parent_consent')->count(),
            'pending_approval' => LearningRequest::query()->where('school_id', $schoolId)->where('status', 'awaiting_approval')->count(),
            'programmes' => Programme::query()->where('school_id', $schoolId)->where('status', 'active')->count(),
            'tutors' => TutorProfile::query()->where('school_id', $schoolId)->where('is_active', true)->count(),
            'upcoming_lessons' => LearningSession::query()->where('school_id', $schoolId)->where('starts_at', '>=', now())->where('status', 'scheduled')->count(),
            'attendance_rate' => round((float) SessionAttendance::query()->join('pl_learning_sessions', 'pl_learning_sessions.id', '=', 'pl_session_attendance.learning_session_id')->where('pl_learning_sessions.school_id', $schoolId)->selectRaw("100 * SUM(pl_session_attendance.status = 'present') / NULLIF(COUNT(*), 0) AS rate")->value('rate'), 1),
            'outstanding_minor' => FinancialCharge::query()->where('pl_financial_charges.school_id', $schoolId)->join('fee_invoice_records', 'fee_invoice_records.id', '=', 'pl_financial_charges.fee_invoice_record_id')->selectRaw('COALESCE(SUM(GREATEST(fee_invoice_records.amount + fee_invoice_records.fine - fee_invoice_records.paid - fee_invoice_records.waiver, 0)), 0) total')->value('total'),
            'pending_support' => FinancialSupportAward::query()->where('school_id', $schoolId)->where('status', 'pending')->count(),
            'payments_minor' => FeePaymentTransaction::query()->where('fee_payment_transactions.school_id', $schoolId)->where('type', 'payment')->whereIn('fee_invoice_record_id', FinancialCharge::query()->where('school_id', $schoolId)->select('fee_invoice_record_id'))->sum('amount'),
            'achieved_objectives' => LearningObjective::query()->whereHas('learningPlan', fn ($query) => $query->where('school_id', $schoolId))->where('progress_status', 'achieved')->count(),
            'certificates' => Certificate::query()->where('school_id', $schoolId)->whereNull('revoked_at')->count(),
        ];
        $pathways = Pathway::query()->where('school_id', $schoolId)->orderBy('name')->get();
        $canManageFinance = $this->canManageFinance();
        $canViewFinance = $this->canViewFinance();
        $canReport = $this->canReport();

        return view('livewire.personalised-learning.operations-hub', compact('enrolments', 'selected', 'plans', 'charges', 'supportAwards', 'certificates', 'portfolioItems', 'metrics', 'pathways', 'canManageFinance', 'canViewFinance', 'canReport'))->layout('layouts.dashboard')->title('Personalised Learning Operations');
    }
}
