<?php

namespace App\Livewire\PersonalisedLearning;

use App\Models\Assessment\Assessment;
use App\Models\Assignment;
use App\Models\PersonalisedLearning\AssessmentLink;
use App\Models\PersonalisedLearning\Course;
use App\Models\PersonalisedLearning\LearningObjective;
use App\Models\PersonalisedLearning\LearningPlan;
use App\Models\PersonalisedLearning\ProgressReport;
use App\Models\PersonalisedLearning\TutorProfile;
use App\Services\PersonalisedLearning\AssessmentProgressService;
use App\Services\PersonalisedLearning\PersonalisedLearningAccessService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;
use Livewire\Component;

class AssessmentProgressHub extends Component
{
    public string $courseId = '';

    public string $sourceType = 'assignment';

    public string $sourceId = '';

    public string $courseModuleId = '';

    public string $lessonId = '';

    public array $objectiveIds = [];

    public string $reportPlanId = '';

    public string $reportTitle = '';

    public string $periodStartsOn = '';

    public string $periodEndsOn = '';

    public string $progressSummary = '';

    public string $achievements = '';

    public string $areasForAttention = '';

    public string $recommendedNextSteps = '';

    public string $teacherComments = '';

    public string $confidentialObservations = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->canAny([
            'view personalised learning', 'manage personalised learning courses', 'deliver personalised learning',
            'manage personalised learning plans', 'manage assigned learning plans', 'view personalised learning reports',
        ]), 403);
        $this->periodStartsOn = now()->startOfMonth()->toDateString();
        $this->periodEndsOn = now()->toDateString();
    }

    public function updatedCourseId(): void
    {
        $this->reset(['courseModuleId', 'lessonId', 'objectiveIds']);
    }

    public function updatedSourceType(): void
    {
        $this->reset('sourceId');
    }

    public function linkAssessment(AssessmentProgressService $service): void
    {
        abort_unless($this->canManageAssessments(), 403);
        $schoolId = (int) auth()->user()->school_id;
        $validated = $this->validate([
            'courseId' => ['required', Rule::exists('pl_courses', 'id')->where('school_id', $schoolId)],
            'sourceType' => ['required', Rule::in(array_keys(AssessmentLink::SOURCE_TYPES))],
            'sourceId' => ['required', 'integer'],
            'courseModuleId' => ['nullable', 'integer'],
            'lessonId' => ['nullable', 'integer'],
            'objectiveIds' => ['required', 'array', 'min:1'],
            'objectiveIds.*' => ['integer'],
        ]);
        $service->linkAssessment(auth()->user(), Course::query()->findOrFail($validated['courseId']), [
            'source_type' => $validated['sourceType'], 'source_id' => (int) $validated['sourceId'],
            'course_module_id' => filled($validated['courseModuleId']) ? (int) $validated['courseModuleId'] : null,
            'lesson_id' => filled($validated['lessonId']) ? (int) $validated['lessonId'] : null,
            'objective_ids' => $validated['objectiveIds'],
        ]);
        $this->reset(['sourceId', 'courseModuleId', 'lessonId', 'objectiveIds']);
        session()->flash('success', 'Assessment linked to the selected individual objectives. Existing grades were not changed.');
    }

    public function syncEvidence(int $linkId, AssessmentProgressService $service): void
    {
        abort_unless($this->canManageAssessments(), 403);
        $created = $service->syncEvidence(auth()->user(), AssessmentLink::query()->findOrFail($linkId));
        session()->flash('success', $created > 0 ? "{$created} new immutable evidence record(s) imported." : 'Evidence is already up to date. No attempt history was duplicated.');
    }

    public function createReport(AssessmentProgressService $service): void
    {
        abort_unless($this->canManageReports(), 403);
        $validated = $this->validate([
            'reportPlanId' => ['required', 'integer'], 'reportTitle' => ['required', 'string', 'max:255'],
            'periodStartsOn' => ['required', 'date'], 'periodEndsOn' => ['required', 'date', 'after_or_equal:periodStartsOn'],
            'progressSummary' => ['required', 'string', 'min:10', 'max:50000'],
            'achievements' => ['nullable', 'string', 'max:50000'], 'areasForAttention' => ['nullable', 'string', 'max:50000'],
            'recommendedNextSteps' => ['nullable', 'string', 'max:50000'], 'teacherComments' => ['nullable', 'string', 'max:50000'],
            'confidentialObservations' => ['nullable', 'string', 'max:50000'],
        ]);
        $service->createProgressReport(auth()->user(), LearningPlan::query()->findOrFail($validated['reportPlanId']), [
            'title' => $validated['reportTitle'], 'period_starts_on' => $validated['periodStartsOn'], 'period_ends_on' => $validated['periodEndsOn'],
            'progress_summary' => $validated['progressSummary'], 'achievements' => $validated['achievements'],
            'areas_for_attention' => $validated['areasForAttention'], 'recommended_next_steps' => $validated['recommendedNextSteps'],
            'teacher_comments' => $validated['teacherComments'], 'confidential_observations' => $validated['confidentialObservations'],
        ]);
        $this->reset(['reportPlanId', 'reportTitle', 'progressSummary', 'achievements', 'areasForAttention', 'recommendedNextSteps', 'teacherComments', 'confidentialObservations']);
        session()->flash('success', 'Draft progress report created with an objective and evidence snapshot. Review it before publishing.');
    }

    public function publishReport(int $reportId, AssessmentProgressService $service): void
    {
        abort_unless($this->canManageReports(), 403);
        $service->publishReport(auth()->user(), ProgressReport::query()->findOrFail($reportId));
        session()->flash('success', 'Progress report published. The learner and verified parent can now view it.');
    }

    public function render()
    {
        $user = auth()->user();
        $access = app(PersonalisedLearningAccessService::class);
        $studentIds = $access->studentRecordIds($user);
        $staffView = $this->canManageAssessments() || $this->canManageReports() || $user->can('view personalised learning reports');
        $canManageAssessments = $this->canManageAssessments();
        $canManageReports = $this->canManageReports();
        $tutor = TutorProfile::query()->where('user_id', $user->id)->first();

        $courses = collect();
        $plans = collect();
        $links = collect();
        if ($staffView) {
            $courses = Course::query()->with(['modules.lessons', 'instructor.user'])
                ->when(! $user->can('manage personalised learning courses'), fn (Builder $query) => $query->where(fn (Builder $visible) => $visible
                    ->where('instructor_profile_id', $tutor?->id ?? 0)
                    ->orWhereHas('groups', fn ($groups) => $groups->where('tutor_profile_id', $tutor?->id ?? 0))))
                ->orderBy('title')->get();
            $plans = LearningPlan::query()->whereIn('status', ['active', 'paused'])
                ->when(! $user->can('manage personalised learning plans'), fn (Builder $query) => $query->whereHas('tutorAssignments', fn ($assignments) => $assignments->where('tutor_profile_id', $tutor?->id ?? 0)->where('status', 'active')))
                ->with(['studentRecord.user', 'objectives'])->orderByDesc('updated_at')->get();
            $links = AssessmentLink::query()->whereIn('course_id', $courses->modelKeys())
                ->with(['course', 'module', 'lesson', 'objectives.learningPlan.studentRecord.user', 'evidence.studentRecord.user'])
                ->latest()->get();
        }

        $reports = ProgressReport::query()
            ->when(! $staffView, fn (Builder $query) => $query->select([
                'id', 'school_id', 'learning_plan_id', 'version', 'title', 'period_starts_on', 'period_ends_on',
                'progress_summary', 'achievements', 'areas_for_attention', 'recommended_next_steps', 'teacher_comments',
                'status', 'published_at', 'created_at', 'updated_at',
            ]))
            ->when($staffView, fn (Builder $query) => $query->whereIn('learning_plan_id', $plans->modelKeys()))
            ->when(! $staffView, fn (Builder $query) => $query->where('status', 'published')->whereHas('learningPlan', fn ($plansQuery) => $plansQuery->whereIn('student_record_id', $studentIds)))
            ->with(['learningPlan.studentRecord.user', 'objectives'])->latest('period_ends_on')->latest('version')->get();

        $assignments = $this->canManageAssessments()
            ? Assignment::query()->where('school_id', $user->school_id)->latest()->limit(200)->get()
            : collect();
        $assessments = $this->canManageAssessments()
            ? Assessment::query()->whereHas('course.classGroup', fn ($query) => $query->where('school_id', $user->school_id))->latest()->limit(200)->get()
            : collect();

        $selectedCourse = $courses->firstWhere('id', (int) $this->courseId);
        $objectives = collect();
        if ($selectedCourse) {
            $learnerIds = $selectedCourse->enrolments()->where('status', 'active')->with('learningPlan')->get()->pluck('learningPlan.student_record_id')
                ->merge($selectedCourse->groups()->with('members')->get()->flatMap(fn ($group) => $group->members->where('status', 'active')->pluck('student_record_id')))
                ->filter()->unique();
            $objectives = LearningObjective::query()->whereHas('learningPlan', fn ($query) => $query->whereIn('student_record_id', $learnerIds))
                ->with('learningPlan.studentRecord.user')->orderBy('learning_plan_id')->get();
        }

        return view('livewire.personalised-learning.assessment-progress-hub', compact(
            'staffView', 'canManageAssessments', 'canManageReports', 'courses', 'plans', 'links', 'reports', 'assignments', 'assessments', 'selectedCourse', 'objectives'
        ))->layout('layouts.dashboard', [
            'description' => 'Connect existing assignments and CBT results to individual objectives and publish privacy-safe progress reports.',
            'icon' => 'fas fa-chart-line', 'title' => 'Personalised Learning Progress',
        ]);
    }

    private function canManageAssessments(): bool
    {
        return auth()->user()->canAny(['manage personalised learning courses', 'deliver personalised learning']);
    }

    private function canManageReports(): bool
    {
        return auth()->user()->canAny(['manage personalised learning plans', 'manage assigned learning plans', 'deliver personalised learning']);
    }
}
