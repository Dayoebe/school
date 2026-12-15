<?php

namespace App\Livewire\PersonalisedLearning;

use App\Models\ParentRecord;
use App\Models\PersonalisedLearning\Enrolment;
use App\Models\PersonalisedLearning\LearningObjective;
use App\Models\PersonalisedLearning\LearningPlan;
use App\Models\PersonalisedLearning\TutorProfile;
use App\Models\StudentRecord;
use App\Models\Subject;
use App\Services\PersonalisedLearning\LearningPlanService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithPagination;

class LearningPlans extends Component
{
    use WithPagination;

    public string $search = '';

    public string $statusFilter = 'current';

    public ?int $selectedPlanId = null;

    public bool $showPlanForm = false;

    public ?int $editingPlanId = null;

    public string $enrolmentId = '';

    public string $subjectId = '';

    public string $learningArea = '';

    public string $reviewFrequency = '';

    public string $startDate = '';

    public string $targetCompletionDate = '';

    public string $nextReviewDate = '';

    public string $identifiedLearningNeeds = '';

    public string $recommendedTeachingApproach = '';

    public string $learningResources = '';

    public string $learningTimetable = '';

    public string $assessmentCriteria = '';

    public string $expectedOutcomes = '';

    public string $revisionReason = '';

    public string $objectiveTitle = '';

    public string $objectiveDescription = '';

    public string $objectiveTargetOutcome = '';

    public string $objectivePriority = 'medium';

    public string $objectiveTargetDate = '';

    public string $objectiveAssessmentMethod = '';

    public string $progressObjectiveId = '';

    public string $objectiveStatus = 'in_progress';

    public int $objectiveProgressPercentage = 0;

    public string $objectiveEvidence = '';

    public string $objectiveEvidenceUrl = '';

    public string $baselineAssessmentType = '';

    public string $baselineCriteria = '';

    public string $baselinePerformance = '';

    public string $baselineScore = '';

    public string $baselineMaximumScore = '';

    public string $baselineObservations = '';

    public string $baselineAssessmentDate = '';

    public string $reviewProgressMade = '';

    public string $reviewObjectivesAchieved = '';

    public string $reviewAreasForAttention = '';

    public string $reviewRecommendedChanges = '';

    public string $reviewTeacherComments = '';

    public string $reviewParentFeedback = '';

    public string $reviewedOn = '';

    public string $reviewNextDate = '';

    public string $tutorProfileId = '';

    public string $tutorRole = 'primary';

    public string $assignmentType = 'one_to_one';

    public string $weeklyHours = '';

    public string $tutorStartsOn = '';

    public string $endAssignmentReason = '';

    public function mount(): void
    {
        Gate::authorize('viewAny', LearningPlan::class);
        $this->selectedPlanId = $this->visiblePlans()->latest()->value('id');
        $this->baselineAssessmentDate = now()->toDateString();
        $this->reviewedOn = now()->toDateString();
        $this->tutorStartsOn = now()->toDateString();
    }

    public function selectPlan(int $planId): void
    {
        $plan = $this->visiblePlans()->findOrFail($planId);
        Gate::authorize('view', $plan);
        $this->selectedPlanId = $plan->id;
        $this->resetValidation();
    }

    public function openCreate(int $enrolmentId): void
    {
        Gate::authorize('create', LearningPlan::class);
        $enrolment = $this->availableEnrolments()->firstWhere('id', $enrolmentId);
        abort_unless($enrolment, 404);
        $this->resetPlanForm();
        $this->enrolmentId = (string) $enrolment->id;
        $this->subjectId = (string) ($enrolment->learningRequest?->subject_id ?? '');
        $this->learningArea = (string) $enrolment->learningRequest?->learning_area;
        $this->identifiedLearningNeeds = (string) $enrolment->learningRequest?->learning_needs;
        $this->recommendedTeachingApproach = (string) $enrolment->learningRequest?->recommended_intervention;
        $this->expectedOutcomes = (string) $enrolment->learningRequest?->suggested_objectives;
        $this->startDate = now()->toDateString();
        $this->showPlanForm = true;
    }

    public function openRevision(): void
    {
        $plan = $this->selectedPlan();
        Gate::authorize('update', $plan);
        $version = $plan->versions->first();
        $this->resetPlanForm();
        $this->editingPlanId = $plan->id;
        $this->enrolmentId = (string) $plan->enrolment_id;
        $this->subjectId = (string) ($plan->subject_id ?? '');
        $this->learningArea = (string) $plan->learning_area;
        $this->reviewFrequency = (string) $plan->review_frequency;
        $this->startDate = $plan->start_date?->toDateString() ?? '';
        $this->targetCompletionDate = $plan->target_completion_date?->toDateString() ?? '';
        $this->nextReviewDate = $plan->next_review_date?->toDateString() ?? '';
        $this->identifiedLearningNeeds = (string) $version?->identified_learning_needs;
        $this->recommendedTeachingApproach = (string) $version?->recommended_teaching_approach;
        $this->learningResources = (string) $version?->learning_resources;
        $this->learningTimetable = (string) $version?->learning_timetable;
        $this->assessmentCriteria = (string) $version?->assessment_criteria;
        $this->expectedOutcomes = (string) $version?->expected_outcomes;
        $this->showPlanForm = true;
    }

    public function savePlan(LearningPlanService $service): void
    {
        $rules = [
            'subjectId' => ['nullable', 'integer', Rule::exists('subjects', 'id')->where('school_id', auth()->user()->school_id)],
            'learningArea' => ['nullable', 'string', 'max:180'],
            'reviewFrequency' => ['required', 'string', 'max:60'],
            'startDate' => ['required', 'date'],
            'targetCompletionDate' => ['nullable', 'date', 'after_or_equal:startDate'],
            'nextReviewDate' => ['nullable', 'date', 'after_or_equal:startDate'],
            'identifiedLearningNeeds' => ['required', 'string', 'min:10', 'max:30000'],
            'recommendedTeachingApproach' => ['required', 'string', 'min:10', 'max:30000'],
            'learningResources' => ['nullable', 'string', 'max:30000'],
            'learningTimetable' => ['nullable', 'string', 'max:30000'],
            'assessmentCriteria' => ['required', 'string', 'min:10', 'max:30000'],
            'expectedOutcomes' => ['required', 'string', 'min:10', 'max:30000'],
            'revisionReason' => [$this->editingPlanId ? 'required' : 'nullable', 'string', 'max:10000'],
        ];
        if (! $this->editingPlanId) {
            $rules['enrolmentId'] = ['required', 'integer', Rule::in($this->availableEnrolments()->pluck('id')->all())];
            Gate::authorize('create', LearningPlan::class);
        }
        $validated = $this->validate($rules);
        $data = [
            'subject_id' => filled($validated['subjectId']) ? (int) $validated['subjectId'] : null,
            'learning_area' => $validated['learningArea'],
            'review_frequency' => $validated['reviewFrequency'],
            'start_date' => $validated['startDate'],
            'target_completion_date' => $validated['targetCompletionDate'] ?: null,
            'next_review_date' => $validated['nextReviewDate'] ?: null,
            'identified_learning_needs' => $validated['identifiedLearningNeeds'],
            'recommended_teaching_approach' => $validated['recommendedTeachingApproach'],
            'learning_resources' => $validated['learningResources'],
            'learning_timetable' => $validated['learningTimetable'],
            'assessment_criteria' => $validated['assessmentCriteria'],
            'expected_outcomes' => $validated['expectedOutcomes'],
            'revision_reason' => $validated['revisionReason'],
        ];
        if ($this->editingPlanId) {
            $plan = $this->selectedPlan();
            Gate::authorize('update', $plan);
            $plan = $service->revisePlan(auth()->user(), $plan, $data);
            $message = 'A new plan version was created. Earlier versions remain unchanged.';
        } else {
            $enrolment = Enrolment::query()->findOrFail($validated['enrolmentId']);
            $plan = $service->createPlan(auth()->user(), $enrolment, $data);
            $message = 'Individual learning plan created as a draft.';
        }
        $this->selectedPlanId = $plan->id;
        $this->resetPlanForm();
        session()->flash('success', $message);
    }

    public function changeStatus(string $status, LearningPlanService $service): void
    {
        $plan = $this->selectedPlan();
        Gate::authorize('update', $plan);
        $service->changeStatus(auth()->user(), $plan, $status);
        session()->flash('success', 'Learning plan status updated.');
    }

    public function addObjective(LearningPlanService $service): void
    {
        $plan = $this->selectedPlan();
        Gate::authorize('update', $plan);
        $validated = $this->validate([
            'objectiveTitle' => ['required', 'string', 'max:255'],
            'objectiveDescription' => ['nullable', 'string', 'max:10000'],
            'objectiveTargetOutcome' => ['required', 'string', 'min:5', 'max:10000'],
            'objectivePriority' => ['required', Rule::in(array_keys(LearningObjective::PRIORITIES))],
            'objectiveTargetDate' => ['nullable', 'date'],
            'objectiveAssessmentMethod' => ['nullable', 'string', 'max:255'],
        ]);
        $service->addObjective(auth()->user(), $plan, [
            'title' => $validated['objectiveTitle'], 'description' => $validated['objectiveDescription'],
            'target_outcome' => $validated['objectiveTargetOutcome'], 'priority' => $validated['objectivePriority'],
            'target_date' => $validated['objectiveTargetDate'] ?: null, 'assessment_method' => $validated['objectiveAssessmentMethod'],
        ]);
        $this->reset(['objectiveTitle', 'objectiveDescription', 'objectiveTargetOutcome', 'objectiveTargetDate', 'objectiveAssessmentMethod']);
        $this->objectivePriority = 'medium';
        session()->flash('success', 'Measurable objective added.');
    }

    public function prepareProgress(int $objectiveId): void
    {
        $plan = $this->selectedPlan();
        Gate::authorize('update', $plan);
        $objective = $plan->objectives->firstWhere('id', $objectiveId);
        abort_unless($objective, 404);
        $this->progressObjectiveId = (string) $objective->id;
        $this->objectiveStatus = $objective->progress_status;
        $this->objectiveProgressPercentage = $objective->progress_percentage;
    }

    public function recordObjectiveProgress(LearningPlanService $service): void
    {
        $plan = $this->selectedPlan();
        Gate::authorize('update', $plan);
        $validated = $this->validate([
            'progressObjectiveId' => ['required', 'integer', Rule::in($plan->objectives->modelKeys())],
            'objectiveStatus' => ['required', Rule::in(array_keys(LearningObjective::STATUSES))],
            'objectiveProgressPercentage' => ['required', 'integer', 'min:0', 'max:100'],
            'objectiveEvidence' => ['required', 'string', 'min:5', 'max:20000'],
            'objectiveEvidenceUrl' => ['nullable', 'url', 'max:1000'],
        ]);
        $objective = $plan->objectives->firstWhere('id', (int) $validated['progressObjectiveId']);
        $service->recordObjectiveProgress(auth()->user(), $objective, [
            'status' => $validated['objectiveStatus'], 'progress_percentage' => $validated['objectiveProgressPercentage'],
            'evidence' => $validated['objectiveEvidence'], 'evidence_url' => $validated['objectiveEvidenceUrl'],
        ]);
        $this->reset(['progressObjectiveId', 'objectiveEvidence', 'objectiveEvidenceUrl', 'objectiveProgressPercentage']);
        $this->objectiveStatus = 'in_progress';
        session()->flash('success', 'Objective progress and evidence recorded.');
    }

    public function addBaseline(LearningPlanService $service): void
    {
        $plan = $this->selectedPlan();
        Gate::authorize('update', $plan);
        $validated = $this->validate([
            'baselineAssessmentType' => ['required', 'string', 'max:100'],
            'baselineCriteria' => ['required', 'string', 'min:5', 'max:30000'],
            'baselinePerformance' => ['required', 'string', 'min:5', 'max:30000'],
            'baselineScore' => ['nullable', 'numeric', 'min:0'],
            'baselineMaximumScore' => ['nullable', 'numeric', 'gt:0'],
            'baselineObservations' => ['nullable', 'string', 'max:30000'],
            'baselineAssessmentDate' => ['required', 'date', 'before_or_equal:today'],
        ]);
        $service->addBaseline(auth()->user(), $plan, [
            'assessment_type' => $validated['baselineAssessmentType'], 'subject_id' => $plan->subject_id,
            'questions_or_criteria' => $validated['baselineCriteria'], 'student_performance' => $validated['baselinePerformance'],
            'score' => $validated['baselineScore'], 'maximum_score' => $validated['baselineMaximumScore'],
            'teacher_observations' => $validated['baselineObservations'], 'assessment_date' => $validated['baselineAssessmentDate'],
        ]);
        $this->reset(['baselineAssessmentType', 'baselineCriteria', 'baselinePerformance', 'baselineScore', 'baselineMaximumScore', 'baselineObservations']);
        $this->baselineAssessmentDate = now()->toDateString();
        session()->flash('success', 'Baseline assessment preserved as a historical record.');
    }

    public function addProgressReview(LearningPlanService $service): void
    {
        $plan = $this->selectedPlan();
        Gate::authorize('update', $plan);
        $validated = $this->validate([
            'reviewProgressMade' => ['required', 'string', 'min:5', 'max:30000'],
            'reviewObjectivesAchieved' => ['nullable', 'string', 'max:30000'],
            'reviewAreasForAttention' => ['nullable', 'string', 'max:30000'],
            'reviewRecommendedChanges' => ['nullable', 'string', 'max:30000'],
            'reviewTeacherComments' => ['nullable', 'string', 'max:30000'],
            'reviewParentFeedback' => ['nullable', 'string', 'max:30000'],
            'reviewedOn' => ['required', 'date', 'before_or_equal:today'],
            'reviewNextDate' => ['nullable', 'date', 'after:reviewedOn'],
        ]);
        $service->addProgressReview(auth()->user(), $plan, [
            'progress_made' => $validated['reviewProgressMade'], 'objectives_achieved' => $validated['reviewObjectivesAchieved'],
            'areas_for_attention' => $validated['reviewAreasForAttention'], 'recommended_changes' => $validated['reviewRecommendedChanges'],
            'teacher_comments' => $validated['reviewTeacherComments'], 'parent_feedback' => $validated['reviewParentFeedback'],
            'reviewed_on' => $validated['reviewedOn'], 'next_review_date' => $validated['reviewNextDate'] ?: null,
        ]);
        $this->reset(['reviewProgressMade', 'reviewObjectivesAchieved', 'reviewAreasForAttention', 'reviewRecommendedChanges', 'reviewTeacherComments', 'reviewParentFeedback', 'reviewNextDate']);
        $this->reviewedOn = now()->toDateString();
        session()->flash('success', 'Progress review recorded without changing earlier reviews.');
    }

    public function assignTutor(LearningPlanService $service): void
    {
        $plan = $this->selectedPlan();
        Gate::authorize('assignTutor', $plan);
        $tutorIds = $this->availableTutors($plan)->pluck('id')->all();
        $validated = $this->validate([
            'tutorProfileId' => ['required', 'integer', Rule::in($tutorIds)],
            'tutorRole' => ['required', Rule::in(['primary', 'support'])],
            'assignmentType' => ['required', Rule::in(['one_to_one', 'group', 'course_instructor'])],
            'weeklyHours' => ['nullable', 'numeric', 'min:0.25', 'max:80'],
            'tutorStartsOn' => ['required', 'date'],
        ]);
        $tutor = TutorProfile::query()->findOrFail($validated['tutorProfileId']);
        $service->assignTutor(auth()->user(), $plan, $tutor, [
            'role' => $validated['tutorRole'], 'assignment_type' => $validated['assignmentType'],
            'weekly_hours' => $validated['weeklyHours'], 'starts_on' => $validated['tutorStartsOn'],
        ]);
        $this->reset(['tutorProfileId', 'weeklyHours']);
        $this->tutorRole = 'primary';
        $this->assignmentType = 'one_to_one';
        session()->flash('success', 'Tutor assigned. Earlier primary assignments remain in the history.');
    }

    public function endTutorAssignment(int $assignmentId, LearningPlanService $service): void
    {
        $plan = $this->selectedPlan();
        Gate::authorize('assignTutor', $plan);
        $this->validate(['endAssignmentReason' => ['required', 'string', 'min:5', 'max:5000']]);
        $assignment = $plan->tutorAssignments->firstWhere('id', $assignmentId);
        abort_unless($assignment, 404);
        $service->endTutorAssignment(auth()->user(), $assignment, $this->endAssignmentReason);
        $this->endAssignmentReason = '';
        session()->flash('success', 'Tutor assignment ended. Its history remains available.');
    }

    protected function selectedPlan(): LearningPlan
    {
        abort_unless($this->selectedPlanId, 404);
        $plan = $this->visiblePlans()->with($this->planRelations())->findOrFail($this->selectedPlanId);
        Gate::authorize('view', $plan);

        return $plan;
    }

    protected function visiblePlans(): Builder
    {
        $user = auth()->user();
        $query = LearningPlan::query()->where('school_id', $user->school_id);
        if ($user->can('manage personalised learning plans')) {
            return $query;
        }
        if ($user->can('manage assigned learning plans')) {
            return $query->whereHas('tutorAssignments', fn (Builder $assignment) => $assignment->where('status', 'active')->whereHas('tutorProfile', fn (Builder $tutor) => $tutor->where('user_id', $user->id)));
        }
        if ($user->hasRole('student')) {
            return $query->where('student_record_id', $user->studentRecord?->id ?? 0)->whereIn('status', ['active', 'paused', 'completed']);
        }
        if ($user->hasRole('parent')) {
            return $query->whereIn('student_record_id', $this->parentStudentRecordIds())->whereIn('status', ['active', 'paused', 'completed']);
        }

        return $query->whereRaw('1 = 0');
    }

    protected function parentStudentRecordIds(): Collection
    {
        $studentUserIds = ParentRecord::query()->active()->where('user_id', auth()->id())->whereNotNull('verified_at')->pluck('student_id');

        return StudentRecord::query()->whereIn('user_id', $studentUserIds)
            ->whereHas('user', fn (Builder $query) => $query->where('school_id', auth()->user()->school_id))->pluck('id');
    }

    protected function availableEnrolments(): Collection
    {
        if (! auth()->user()->can('manage personalised learning plans')) {
            return collect();
        }

        return Enrolment::query()->whereIn('status', ['approved', 'active'])->whereDoesntHave('learningPlan')
            ->with(['studentRecord.user', 'programme', 'pathway', 'learningRequest'])->latest('enrolled_at')->get();
    }

    protected function availableTutors(?LearningPlan $plan): Collection
    {
        if (! $plan) {
            return collect();
        }
        $programmeId = $plan->enrolment?->programme_id;

        return TutorProfile::query()->assignable()->with(['user', 'pathways', 'programmes'])->withCount('activeAssignments')
            ->whereHas('pathways', fn (Builder $query) => $query->where('pl_pathways.id', $plan->pathway_id))
            ->where(fn (Builder $query) => $query->where('tutor_type', 'internal')->orWhereHas('programmes', fn (Builder $programme) => $programme->where('pl_programmes.id', $programmeId ?? 0)))
            ->get()->filter(fn (TutorProfile $tutor) => $tutor->active_assignments_count < $tutor->student_capacity || $tutor->assignments()->where('status', 'active')->where('learning_plan_id', $plan->id)->exists())->values();
    }

    protected function planRelations(): array
    {
        return ['studentRecord.user', 'enrolment.programme', 'pathway', 'subject', 'primaryTutor.user', 'versions.creator', 'objectives.progressEntries.recordedBy', 'baselines.assessor', 'progressReviews.reviewer', 'tutorAssignments.tutorProfile.user', 'tutorAssignments.assignedBy'];
    }

    protected function resetPlanForm(): void
    {
        $this->reset(['showPlanForm', 'editingPlanId', 'enrolmentId', 'subjectId', 'learningArea', 'reviewFrequency', 'startDate', 'targetCompletionDate', 'nextReviewDate', 'identifiedLearningNeeds', 'recommendedTeachingApproach', 'learningResources', 'learningTimetable', 'assessmentCriteria', 'expectedOutcomes', 'revisionReason']);
        $this->resetValidation();
    }

    public function render()
    {
        $query = $this->visiblePlans()->with(['studentRecord.user', 'enrolment.programme', 'pathway', 'primaryTutor.user']);
        if ($this->search !== '') {
            $query->where(fn (Builder $inner) => $inner->whereHas('studentRecord.user', fn (Builder $student) => $student->where('name', 'like', '%'.$this->search.'%'))->orWhere('learning_area', 'like', '%'.$this->search.'%'));
        }
        if ($this->statusFilter === 'current') {
            $query->whereIn('status', ['draft', 'active', 'paused']);
        } elseif ($this->statusFilter !== 'all') {
            $query->where('status', $this->statusFilter);
        }
        $selectedPlan = $this->selectedPlanId ? $this->visiblePlans()->with($this->planRelations())->find($this->selectedPlanId) : null;
        if ($selectedPlan) {
            Gate::authorize('view', $selectedPlan);
        }

        return view('livewire.personalised-learning.learning-plans', [
            'plans' => $query->latest()->paginate(12),
            'selectedPlan' => $selectedPlan,
            'availableEnrolments' => $this->availableEnrolments(),
            'availableTutors' => $this->availableTutors($selectedPlan),
            'subjects' => Subject::query()->where('school_id', auth()->user()->school_id)->active()->orderBy('name')->get(['id', 'name']),
            'canManageAll' => auth()->user()->can('manage personalised learning plans'),
            'canEditSelected' => $selectedPlan ? Gate::allows('update', $selectedPlan) : false,
            'canAssignTutor' => $selectedPlan ? Gate::allows('assignTutor', $selectedPlan) : false,
            'canSeeProfessionalNotes' => auth()->user()->canAny(['manage personalised learning plans', 'manage assigned learning plans']),
        ])->layout('layouts.dashboard', [
            'description' => 'Versioned individual learning plans, objectives, baselines, progress and tutor assignments.',
            'icon' => 'fas fa-person-chalkboard',
            'breadcrumbs' => [
                ['href' => route('dashboard'), 'text' => 'Dashboard'],
                ['href' => route('personalised-learning.index'), 'text' => 'Personalised Learning'],
                ['href' => route('personalised-learning.plans'), 'text' => 'Learning Plans', 'active' => true],
            ],
        ])->title('Individual Learning Plans');
    }
}
