<?php

namespace App\Livewire\PersonalisedLearning;

use App\Models\ParentRecord;
use App\Models\PersonalisedLearning\LearningRequest;
use App\Models\PersonalisedLearning\Pathway;
use App\Models\PersonalisedLearning\Programme;
use App\Models\StudentRecord;
use App\Models\Subject;
use App\Models\User;
use App\Services\PersonalisedLearning\LearningRequestService;
use App\Services\PersonalisedLearning\RequestNotificationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithPagination;

class Requests extends Component
{
    use WithPagination;

    public string $search = '';

    public string $statusFilter = 'active';

    public ?int $selectedRequestId = null;

    public bool $showRequestForm = false;

    public ?int $editingRequestId = null;

    public string $studentRecordId = '';

    public string $programmeId = '';

    public string $pathwayId = '';

    public string $subjectId = '';

    public string $learningArea = '';

    public string $reason = '';

    public string $learningNeeds = '';

    public string $interests = '';

    public array $preferredDeliveryMethods = [];

    public string $recommendedIntervention = '';

    public string $suggestedObjectives = '';

    public string $confidentialObservations = '';

    public string $additionalComments = '';

    public string $reviewRecommendation = 'proceed_to_approval';

    public string $reviewComments = '';

    public string $reviewConfidentialNotes = '';

    public string $proposedPlanSummary = '';

    public string $reviewNextActionOn = '';

    public string $consentDecision = 'granted';

    public string $consentStatement = '';

    public bool $consentConfirmed = false;

    public string $approvalComments = '';

    public string $rejectionReason = '';

    public string $financialStatus = 'cleared';

    public string $financialComment = '';

    public function mount(): void
    {
        Gate::authorize('viewAny', LearningRequest::class);
        $this->reviewNextActionOn = now()->addWeek()->toDateString();
        $this->selectedRequestId = $this->visibleRequests()->latest()->value('id');
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedProgrammeId(): void
    {
        if (filled($this->programmeId)) {
            $programme = $this->availableProgrammes()->firstWhere('id', (int) $this->programmeId);
            $pathwayIds = $programme?->pathways->modelKeys() ?? [];
            if ($pathwayIds !== [] && ! in_array((int) $this->pathwayId, $pathwayIds, true)) {
                $this->pathwayId = (string) $pathwayIds[0];
            }
            $this->preferredDeliveryMethods = array_values(array_intersect($this->preferredDeliveryMethods, $programme?->delivery_methods ?? []));
        }
    }

    public function openRequestForm(): void
    {
        Gate::authorize('create', LearningRequest::class);
        $this->resetRequestForm();
        if (auth()->user()->hasRole('student')) {
            $this->studentRecordId = (string) auth()->user()->studentRecord?->id;
        }
        $this->showRequestForm = true;
    }

    public function editDraft(int $requestId): void
    {
        $request = $this->visibleRequests()->findOrFail($requestId);
        Gate::authorize('update', $request);
        $this->resetRequestForm();
        $this->editingRequestId = $request->id;
        $this->studentRecordId = (string) $request->student_record_id;
        $this->programmeId = (string) ($request->programme_id ?? '');
        $this->pathwayId = (string) $request->pathway_id;
        $this->subjectId = (string) ($request->subject_id ?? '');
        $this->learningArea = (string) $request->learning_area;
        $this->reason = $request->reason;
        $this->learningNeeds = (string) $request->learning_needs;
        $this->interests = (string) $request->interests;
        $this->preferredDeliveryMethods = $request->preferred_delivery_methods ?? [];
        $this->recommendedIntervention = (string) $request->recommended_intervention;
        $this->suggestedObjectives = (string) $request->suggested_objectives;
        $this->confidentialObservations = (string) $request->confidential_observations;
        $this->additionalComments = (string) $request->additional_comments;
        $this->showRequestForm = true;
    }

    public function saveDraft(LearningRequestService $service): void
    {
        $request = $this->persistDraft($service);
        $this->selectedRequestId = $request->id;
        $this->showRequestForm = false;
        $this->resetRequestForm();
        session()->flash('success', 'Learning request saved as a draft.');
    }

    public function submitRequest(LearningRequestService $service, RequestNotificationService $notifications): void
    {
        $request = $this->persistDraft($service);
        $request = $service->submit(auth()->user(), $request);
        $result = $notifications->sendStatusUpdate($request, 'submitted');
        $this->selectedRequestId = $request->id;
        $this->showRequestForm = false;
        $this->resetRequestForm();
        $this->flashNotificationResult('Learning request submitted for school review.', $result);
    }

    public function selectRequest(int $requestId): void
    {
        $request = $this->visibleRequests()->findOrFail($requestId);
        Gate::authorize('view', $request);
        $this->selectedRequestId = $request->id;
        $this->resetValidation();
    }

    public function beginReview(LearningRequestService $service, RequestNotificationService $notifications): void
    {
        $request = $this->selectedRequest();
        Gate::authorize('review', $request);
        $request = $service->beginReview(auth()->user(), $request);
        $this->flashNotificationResult('Review started.', $notifications->sendStatusUpdate($request, 'review_started'));
    }

    public function saveReview(LearningRequestService $service, RequestNotificationService $notifications): void
    {
        $request = $this->selectedRequest();
        Gate::authorize('review', $request);
        $validated = $this->validate([
            'reviewRecommendation' => ['required', Rule::in(['continue_review', 'assessment_required', 'request_consent', 'proceed_to_approval'])],
            'reviewComments' => ['nullable', 'string', 'max:10000'],
            'reviewConfidentialNotes' => ['nullable', 'string', 'max:10000'],
            'proposedPlanSummary' => ['nullable', 'string', 'max:15000'],
            'reviewNextActionOn' => ['nullable', 'date', 'after_or_equal:today'],
        ]);
        $request = $service->addReview(auth()->user(), $request, [
            'recommendation' => $validated['reviewRecommendation'],
            'comments' => $validated['reviewComments'],
            'confidential_notes' => $validated['reviewConfidentialNotes'],
            'proposed_plan_summary' => $validated['proposedPlanSummary'],
            'next_action_on' => $validated['reviewNextActionOn'],
        ]);
        $this->reset(['reviewComments', 'reviewConfidentialNotes', 'proposedPlanSummary']);
        $this->reviewRecommendation = 'proceed_to_approval';
        $this->reviewNextActionOn = now()->addWeek()->toDateString();
        $this->flashNotificationResult('Review recorded.', $notifications->sendStatusUpdate($request, 'review_updated'));
    }

    public function recordConsent(LearningRequestService $service, RequestNotificationService $notifications): void
    {
        $request = $this->selectedRequest();
        Gate::authorize('consent', $request);
        $this->validate([
            'consentDecision' => ['required', Rule::in(['granted', 'declined'])],
            'consentStatement' => ['required', 'string', 'min:10', 'max:5000'],
            'consentConfirmed' => ['accepted'],
        ]);
        $request = $service->recordConsent(auth()->user(), $request, $this->consentDecision, $this->consentStatement);
        $this->reset(['consentStatement', 'consentConfirmed']);
        $this->consentDecision = 'granted';
        $this->flashNotificationResult('Consent decision recorded.', $notifications->sendStatusUpdate($request, 'consent_recorded'));
    }

    public function recordApproval(string $stage, string $decision, LearningRequestService $service, RequestNotificationService $notifications): void
    {
        $request = $this->selectedRequest();
        Gate::authorize('approve', $request);
        if ($stage === 'administrator') {
            abort_unless(auth()->user()->can('approve personalised learning'), 403);
        } else {
            abort_unless(auth()->user()->canAny(['coordinate personalised learning', 'approve personalised learning']), 403);
        }
        $this->validate(['approvalComments' => ['nullable', 'string', 'max:10000']]);
        $request = $service->recordApproval(auth()->user(), $request, $stage, $decision, $this->approvalComments);
        $this->approvalComments = '';
        $this->flashNotificationResult('Approval decision recorded.', $notifications->sendStatusUpdate($request, 'approval_recorded'));
    }

    public function markFinancialClearance(LearningRequestService $service, RequestNotificationService $notifications): void
    {
        abort_unless(auth()->user()->can('manage personalised learning finance'), 403);
        $request = $this->selectedRequest();
        $this->validate([
            'financialStatus' => ['required', Rule::in(['cleared', 'waived', 'sponsored'])],
            'financialComment' => ['required', 'string', 'min:3', 'max:5000'],
        ]);
        $request = $service->markFinancialClearance(auth()->user(), $request, $this->financialStatus, $this->financialComment);
        $this->financialComment = '';
        $this->flashNotificationResult('Financial requirement updated.', $notifications->sendStatusUpdate($request, 'financial_clearance'));
    }

    public function activateEnrolment(LearningRequestService $service, RequestNotificationService $notifications): void
    {
        $request = $this->selectedRequest();
        Gate::authorize('approve', $request);
        $request = $service->activate(auth()->user(), $request);
        $this->flashNotificationResult('Enrolment activated.', $notifications->sendStatusUpdate($request, 'activated'));
    }

    public function rejectRequest(LearningRequestService $service, RequestNotificationService $notifications): void
    {
        $request = $this->selectedRequest();
        Gate::authorize('review', $request);
        $this->validate(['rejectionReason' => ['required', 'string', 'min:5', 'max:10000']]);
        $request = $service->reject(auth()->user(), $request, $this->rejectionReason);
        $this->rejectionReason = '';
        $this->flashNotificationResult('Request rejected.', $notifications->sendStatusUpdate($request, 'rejected'));
    }

    public function withdrawRequest(LearningRequestService $service, RequestNotificationService $notifications): void
    {
        $request = $this->selectedRequest();
        $request = $service->withdraw(auth()->user(), $request);
        $this->flashNotificationResult('Request withdrawn.', $notifications->sendStatusUpdate($request, 'withdrawn'));
    }

    protected function persistDraft(LearningRequestService $service): LearningRequest
    {
        Gate::authorize('create', LearningRequest::class);
        $studentIds = $this->requestableStudents()->pluck('id')->all();
        $programmeIds = $this->availableProgrammes()->pluck('id')->all();
        $pathwayIds = Pathway::query()->where('is_active', true)->pluck('id')->all();
        $subjectIds = Subject::query()->where('school_id', auth()->user()->school_id)->active()->pluck('id')->all();
        $requesterType = $this->requesterType();
        $validated = $this->validate([
            'studentRecordId' => ['required', 'integer', Rule::in($studentIds)],
            'programmeId' => ['nullable', 'integer', Rule::in($programmeIds)],
            'pathwayId' => ['required', 'integer', Rule::in($pathwayIds)],
            'subjectId' => ['nullable', 'integer', Rule::in($subjectIds)],
            'learningArea' => ['nullable', 'string', 'max:180'],
            'reason' => ['required', 'string', 'min:10', 'max:10000'],
            'learningNeeds' => ['nullable', 'string', 'max:10000'],
            'interests' => ['nullable', 'string', 'max:10000'],
            'preferredDeliveryMethods' => ['required', 'array', 'min:1'],
            'preferredDeliveryMethods.*' => [Rule::in(array_keys(Programme::DELIVERY_METHODS))],
            'recommendedIntervention' => [$requesterType === 'teacher' ? 'required' : 'nullable', 'string', 'max:10000'],
            'suggestedObjectives' => ['nullable', 'string', 'max:10000'],
            'confidentialObservations' => [$requesterType === 'teacher' ? 'required' : 'nullable', 'string', 'max:15000'],
            'additionalComments' => ['nullable', 'string', 'max:10000'],
        ]);
        $request = $this->editingRequestId ? $this->visibleRequests()->findOrFail($this->editingRequestId) : null;
        if ($request) {
            Gate::authorize('update', $request);
        }

        return $service->saveDraft(auth()->user(), [
            'student_record_id' => (int) $validated['studentRecordId'],
            'programme_id' => filled($validated['programmeId']) ? (int) $validated['programmeId'] : null,
            'pathway_id' => (int) $validated['pathwayId'],
            'subject_id' => filled($validated['subjectId']) ? (int) $validated['subjectId'] : null,
            'requester_type' => $requesterType,
            'learning_area' => $validated['learningArea'], 'reason' => $validated['reason'],
            'learning_needs' => $validated['learningNeeds'], 'interests' => $validated['interests'],
            'preferred_delivery_methods' => $validated['preferredDeliveryMethods'],
            'recommended_intervention' => $validated['recommendedIntervention'],
            'suggested_objectives' => $validated['suggestedObjectives'],
            'confidential_observations' => $validated['confidentialObservations'],
            'additional_comments' => $validated['additionalComments'],
        ], $request);
    }

    protected function selectedRequest(): LearningRequest
    {
        abort_unless($this->selectedRequestId, 404);
        $request = $this->visibleRequests()->with($this->requestRelations())->findOrFail($this->selectedRequestId);
        Gate::authorize('view', $request);

        return $request;
    }

    protected function visibleRequests(): Builder
    {
        $user = auth()->user();
        $query = LearningRequest::query()->where('school_id', $user->school_id);
        if ($this->canReview()) {
            return $query;
        }
        if ($user->hasRole('student')) {
            return $query->where('student_record_id', $user->studentRecord?->id ?? 0);
        }
        if ($user->hasRole('parent')) {
            return $query->whereIn('student_record_id', $this->parentStudentRecordIds($user));
        }

        return $query->where('requested_by', $user->id);
    }

    protected function requestableStudents(): Collection
    {
        $user = auth()->user();
        if ($user->hasRole('student')) {
            return collect([$user->studentRecord])->filter();
        }
        if ($user->hasRole('parent')) {
            $ids = $this->parentStudentRecordIds($user);

            return StudentRecord::query()->whereIn('id', $ids)->with(['user', 'baseClass'])->get()->sortBy('user.name')->values();
        }
        if ($user->can('recommend personalised learning')) {
            $classIds = DB::table('class_teacher')->where('teacher_id', $user->id)->pluck('class_id')
                ->merge(DB::table('subject_teacher')->where('user_id', $user->id)->where('school_id', $user->school_id)->whereNotNull('my_class_id')->pluck('my_class_id'));
            $generalSubjects = DB::table('subject_teacher')->where('user_id', $user->id)->where('school_id', $user->school_id)->where('is_general', true)->pluck('subject_id');
            $classIds = $classIds->merge(DB::table('class_subject')->whereIn('subject_id', $generalSubjects)->pluck('my_class_id'))->unique();
            $recordIds = $classIds->flatMap(fn ($classId) => StudentRecord::activeStudentRecordIdsForSchoolAcademicYear((int) $user->school_id, $user->school?->academic_year_id, (int) $classId))->unique();

            return StudentRecord::query()->whereIn('id', $recordIds)->with(['user', 'baseClass'])->get()->sortBy('user.name')->values();
        }

        return collect();
    }

    protected function parentStudentRecordIds(User $parent): Collection
    {
        $studentUserIds = ParentRecord::query()->active()->where('user_id', $parent->id)->whereNotNull('verified_at')->pluck('student_id');

        return StudentRecord::query()->whereIn('user_id', $studentUserIds)
            ->whereHas('user', fn (Builder $query) => $query->where('school_id', $parent->school_id))
            ->pluck('id');
    }

    protected function availableProgrammes(): Collection
    {
        $query = Programme::query()->available()->with('pathways');
        $record = filled($this->studentRecordId) ? $this->requestableStudents()->firstWhere('id', (int) $this->studentRecordId) : null;
        $classId = $record?->getClassForYear(auth()->user()->school?->academic_year_id)?->id ?? $record?->my_class_id;
        if ($classId) {
            $query->where(fn (Builder $query) => $query->whereDoesntHave('targetClasses')->orWhereHas('targetClasses', fn (Builder $classes) => $classes->where('my_classes.id', $classId)));
        }

        return $query->orderBy('name')->get();
    }

    protected function requesterType(): string
    {
        if (auth()->user()->hasRole('parent')) {
            return 'parent';
        }
        if (auth()->user()->hasRole('student')) {
            return 'student';
        }

        return 'teacher';
    }

    protected function canReview(): bool
    {
        return auth()->user()->canAny(['review personalised learning requests', 'approve personalised learning', 'coordinate personalised learning']);
    }

    protected function canSeeConfidential(?LearningRequest $request): bool
    {
        return $this->canReview() || ($request?->requester_type === 'teacher' && $request->requested_by === auth()->id());
    }

    protected function requestRelations(): array
    {
        return ['studentRecord.user', 'programme', 'pathway', 'subject', 'requester', 'coordinator', 'reviewer', 'histories.changedBy', 'reviews.reviewer', 'consents.parent', 'approvals.decidedBy', 'enrolment'];
    }

    protected function resetRequestForm(): void
    {
        $this->reset([
            'editingRequestId', 'studentRecordId', 'programmeId', 'pathwayId', 'subjectId',
            'learningArea', 'reason', 'learningNeeds', 'interests', 'preferredDeliveryMethods',
            'recommendedIntervention', 'suggestedObjectives', 'confidentialObservations', 'additionalComments',
        ]);
        $this->resetValidation();
    }

    protected function flashNotificationResult(string $message, array $result): void
    {
        if ($result['failed'] > 0) {
            session()->flash('warning', $message.' '.$result['failed'].' email notification'.($result['failed'] === 1 ? '' : 's').' could not be delivered.');
        } else {
            session()->flash('success', $message.($result['sent'] > 0 ? ' Notifications queued for '.$result['sent'].' recipient'.($result['sent'] === 1 ? '' : 's').'.' : ''));
        }
    }

    public function render()
    {
        $query = $this->visibleRequests()->with(['studentRecord.user', 'programme', 'pathway', 'requester']);
        if ($this->search !== '') {
            $query->where(fn (Builder $query) => $query->whereHas('studentRecord.user', fn (Builder $student) => $student->where('name', 'like', '%'.$this->search.'%'))
                ->orWhereHas('programme', fn (Builder $programme) => $programme->where('name', 'like', '%'.$this->search.'%'))
                ->orWhere('learning_area', 'like', '%'.$this->search.'%'));
        }
        if ($this->statusFilter === 'active') {
            $query->whereNotIn('status', ['rejected', 'withdrawn', 'cancelled']);
        } elseif ($this->statusFilter !== 'all') {
            $query->where('status', $this->statusFilter);
        }
        $selectedRequest = $this->selectedRequestId ? $this->visibleRequests()->with($this->requestRelations())->find($this->selectedRequestId) : null;
        if ($selectedRequest) {
            Gate::authorize('view', $selectedRequest);
        }

        return view('livewire.personalised-learning.requests', [
            'requests' => $query->latest()->paginate(12),
            'selectedRequest' => $selectedRequest,
            'requestableStudents' => $this->requestableStudents(),
            'programmes' => $this->availableProgrammes(),
            'pathways' => Pathway::query()->where('is_active', true)->orderBy('sort_order')->get(),
            'subjects' => Subject::query()->where('school_id', auth()->user()->school_id)->active()->orderBy('name')->get(['id', 'name']),
            'canCreate' => Gate::allows('create', LearningRequest::class),
            'canReview' => $this->canReview(),
            'canSeeConfidential' => $this->canSeeConfidential($selectedRequest),
            'requesterType' => $this->requesterType(),
        ])->layout('layouts.dashboard', [
            'description' => 'Request, review and approve personalised learning support and enrichment.',
            'icon' => 'fas fa-clipboard-check',
            'breadcrumbs' => [
                ['href' => route('dashboard'), 'text' => 'Dashboard'],
                ['href' => route('personalised-learning.index'), 'text' => 'Personalised Learning'],
                ['href' => route('personalised-learning.requests'), 'text' => 'Requests', 'active' => true],
            ],
        ])->title('Personalised Learning Requests');
    }
}
