<?php

namespace App\Livewire\PersonalisedLearning;

use App\Models\ClassPilot\LearningSession;
use App\Models\ClassPilot\Material;
use App\Models\ClassPilot\Message;
use App\Models\ClassPilot\Usage;
use App\Models\PersonalisedLearning\AiProgressSuggestion;
use App\Models\PersonalisedLearning\Course;
use App\Models\PersonalisedLearning\LearningObjective;
use App\Models\PersonalisedLearning\LearningPlan;
use App\Models\PersonalisedLearning\Lesson;
use App\Models\PersonalisedLearning\TutorProfile;
use App\Services\ClassPilot\Exceptions\ClassPilotException;
use App\Services\ClassPilot\Manager;
use App\Services\PersonalisedLearning\PersonalisedAiService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;
use Livewire\Component;

class AiLearningHub extends Component
{
    public string $planId = '';

    public string $courseId = '';

    public string $lessonId = '';

    public string $objectiveId = '';

    public string $question = '';

    public ?int $activeSessionId = null;

    public string $resourceType = 'lesson_notes';

    public string $resourceRequest = '';

    public array $reviewNotes = [];

    public array $feedbackComments = [];

    public ?string $notice = null;

    public ?string $error = null;

    public function mount(): void
    {
        $user = auth()->user();
        abort_unless($user->canAny([
            'use personalised learning ai tutor', 'manage personalised learning resources', 'manage personalised learning plans',
            'manage assigned learning plans', 'deliver personalised learning',
        ]), 403);
        if ($user->hasRole('student')) {
            $this->planId = (string) (LearningPlan::query()->where('student_record_id', $user->studentRecord?->id)->where('status', 'active')->value('id') ?? '');
        }
    }

    public function updatedPlanId(): void
    {
        $this->reset(['courseId', 'lessonId', 'objectiveId', 'activeSessionId']);
    }

    public function updatedCourseId(): void
    {
        $this->reset(['lessonId', 'activeSessionId']);
    }

    public function askTutor(PersonalisedAiService $service): void
    {
        abort_unless($this->isStudent(), 403);
        $data = $this->validate(['planId' => ['required', 'integer'], 'courseId' => ['nullable', 'integer'], 'lessonId' => ['nullable', 'integer'], 'question' => ['required', 'string', 'min:3', 'max:2000']]);
        $this->execute(function () use ($service, $data): void {
            $message = $service->askTutor(auth()->user(), LearningPlan::query()->findOrFail($data['planId']), $this->course(), $this->lesson(), $data['question'], $this->activeSessionId);
            $this->activeSessionId = $message->class_pilot_session_id;
            $this->question = '';
        });
    }

    public function newConversation(): void
    {
        $this->activeSessionId = null;
        $this->question = '';
        $this->notice = 'A new learner-owned conversation is ready.';
        $this->error = null;
    }

    public function openConversation(int $sessionId): void
    {
        $session = LearningSession::query()->where('school_id', auth()->user()->school_id)->where('user_id', auth()->id())
            ->where('feature', 'personalised_tutor')->findOrFail($sessionId);
        $this->activeSessionId = $session->id;
        $this->planId = (string) $session->learning_plan_id;
        $this->courseId = (string) ($session->personalised_course_id ?? '');
        $this->lessonId = (string) ($session->personalised_lesson_id ?? '');
        $this->notice = 'Conversation reopened.';
    }

    public function feedback(int $messageId, bool $helpful, PersonalisedAiService $service): void
    {
        $validated = $this->validate(["feedbackComments.{$messageId}" => ['nullable', 'string', 'max:2000']]);
        $service->recordFeedback(auth()->user(), Message::query()->findOrFail($messageId), $helpful, data_get($validated, "feedbackComments.{$messageId}"));
        $this->notice = 'Feedback saved. Thank you.';
    }

    public function generateResource(PersonalisedAiService $service): void
    {
        abort_unless($this->canCreateResources(), 403);
        $data = $this->validate([
            'planId' => ['required', 'integer'], 'courseId' => ['nullable', 'integer'], 'lessonId' => ['nullable', 'integer'], 'objectiveId' => ['nullable', 'integer'],
            'resourceType' => ['required', Rule::in(['lesson_notes', 'worksheet', 'quiz', 'differentiated_exercises', 'teaching_activity', 'examples', 'progress_report_draft'])],
            'resourceRequest' => ['required', 'string', 'min:10', 'max:3000'],
        ]);
        $this->execute(function () use ($service, $data): void {
            $service->generateResource(auth()->user(), LearningPlan::query()->findOrFail($data['planId']), $this->course(), $this->lesson(), $this->objective(), $data['resourceType'], $data['resourceRequest']);
            $this->resourceRequest = '';
            $this->notice = 'AI resource saved as a draft. A human must review it before approval.';
        });
    }

    public function reviewResource(int $materialId, string $decision, PersonalisedAiService $service): void
    {
        $key = 'material-'.$materialId;
        $validated = $this->validate(["reviewNotes.{$key}" => ['nullable', 'string', 'max:5000']]);
        $service->reviewResource(auth()->user(), Material::query()->findOrFail($materialId), $decision, data_get($validated, "reviewNotes.{$key}"));
        $this->notice = 'Resource review recorded. No assignment, grade or learning plan was changed.';
    }

    public function generateAdvice(PersonalisedAiService $service): void
    {
        abort_unless($this->canReviewProgress(), 403);
        $this->validate(['planId' => ['required', 'integer'], 'objectiveId' => ['nullable', 'integer']]);
        $this->execute(function () use ($service): void {
            $service->generateProgressAdvice(auth()->user(), LearningPlan::query()->findOrFail($this->planId), $this->objective());
            $this->notice = 'Advisory progress suggestions generated for human review. The learning plan remains unchanged.';
        });
    }

    public function reviewAdvice(int $suggestionId, string $decision, PersonalisedAiService $service): void
    {
        $key = 'suggestion-'.$suggestionId;
        $validated = $this->validate(["reviewNotes.{$key}" => ['nullable', 'string', 'max:5000']]);
        $service->reviewSuggestion(auth()->user(), AiProgressSuggestion::query()->findOrFail($suggestionId), $decision, data_get($validated, "reviewNotes.{$key}"));
        $this->notice = 'Suggestion review recorded. Accepting advice does not automatically alter the plan.';
    }

    public function render(Manager $manager)
    {
        $user = auth()->user();
        $student = $this->isStudent();
        $tutor = TutorProfile::query()->where('user_id', $user->id)->first();
        $plans = LearningPlan::query()->whereIn('status', ['active', 'paused'])
            ->when($student, fn (Builder $query) => $query->where('student_record_id', $user->studentRecord?->id ?? 0))
            ->when(! $student && ! $user->can('manage personalised learning plans'), fn (Builder $query) => $query->whereHas('tutorAssignments', fn ($assignments) => $assignments->where('tutor_profile_id', $tutor?->id ?? 0)->where('status', 'active')))
            ->with(['studentRecord.user', 'objectives'])->get();
        $selectedPlan = $plans->firstWhere('id', (int) $this->planId);
        $courses = collect();
        if ($selectedPlan) {
            $courses = Course::query()->where(fn (Builder $query) => $query
                ->whereHas('enrolments', fn ($enrolments) => $enrolments->where('learning_plan_id', $selectedPlan->id)->where('status', 'active'))
                ->orWhereHas('groups.members', fn ($members) => $members->where('learning_plan_id', $selectedPlan->id)->where('status', 'active')))
                ->with('modules.lessons')->get();
        }
        $selectedCourse = $courses->firstWhere('id', (int) $this->courseId);
        $sessions = $student ? LearningSession::query()->where('school_id', $user->school_id)->where('user_id', $user->id)->where('feature', 'personalised_tutor')->with('messages.feedback')->latest('last_activity_at')->limit(12)->get() : collect();
        $activeConversation = $this->activeSessionId ? $sessions->firstWhere('id', $this->activeSessionId) : null;
        $planIds = $plans->modelKeys();
        $materials = $this->canCreateResources() ? Material::query()->whereIn('learning_plan_id', $planIds)->where('type', 'like', 'personalised_%')->with(['learningPlan.studentRecord.user', 'learningObjective'])->latest()->get() : collect();
        $suggestions = $this->canReviewProgress() ? AiProgressSuggestion::query()->whereIn('learning_plan_id', $planIds)->with(['learningPlan.studentRecord.user', 'objective'])->latest()->get() : collect();
        $usageToday = ! $student ? Usage::query()->where('school_id', $user->school_id)->whereDate('created_at', today())->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status') : collect();
        $usageByProvider = ! $student ? Usage::query()->where('school_id', $user->school_id)->whereDate('created_at', today())->selectRaw('provider, count(*) as total')->groupBy('provider')->pluck('total', 'provider') : collect();

        return view('livewire.personalised-learning.ai-learning-hub', compact('student', 'plans', 'selectedPlan', 'courses', 'selectedCourse', 'sessions', 'activeConversation', 'materials', 'suggestions', 'usageToday', 'usageByProvider'))
            ->with(['configured' => $manager->configured(), 'canCreateResources' => $this->canCreateResources(), 'canReviewProgress' => $this->canReviewProgress()])
            ->layout('layouts.dashboard', ['description' => 'Human-controlled AI tutoring, resource drafts and advisory progress support.', 'icon' => 'fas fa-wand-magic-sparkles', 'title' => 'Personalised Learning AI']);
    }

    private function execute(callable $callback): void
    {
        $this->error = null;
        $this->notice = null;
        try {
            $callback();
        } catch (ClassPilotException $exception) {
            $this->error = $exception->getMessage();
        }
    }

    private function course(): ?Course
    {
        return filled($this->courseId) ? Course::query()->findOrFail($this->courseId) : null;
    }

    private function lesson(): ?Lesson
    {
        return filled($this->lessonId) ? Lesson::query()->findOrFail($this->lessonId) : null;
    }

    private function objective(): ?LearningObjective
    {
        return filled($this->objectiveId) ? LearningObjective::query()->findOrFail($this->objectiveId) : null;
    }

    private function isStudent(): bool
    {
        return auth()->user()->hasRole('student');
    }

    private function canCreateResources(): bool
    {
        return ! $this->isStudent() && auth()->user()->can('manage personalised learning resources');
    }

    private function canReviewProgress(): bool
    {
        return ! $this->isStudent() && auth()->user()->canAny(['manage personalised learning plans', 'manage assigned learning plans', 'deliver personalised learning']);
    }
}
