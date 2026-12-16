<?php

namespace App\Services\PersonalisedLearning;

use App\Models\ClassPilot\LearningSession;
use App\Models\ClassPilot\Material;
use App\Models\ClassPilot\Message;
use App\Models\ClassPilot\MessageFeedback;
use App\Models\PersonalisedLearning\AiProgressSuggestion;
use App\Models\PersonalisedLearning\Course;
use App\Models\PersonalisedLearning\LearningObjective;
use App\Models\PersonalisedLearning\LearningPlan;
use App\Models\PersonalisedLearning\Lesson;
use App\Models\User;
use App\Services\AuditTrail;
use App\Services\ClassPilot\Manager;
use Illuminate\Validation\ValidationException;

class PersonalisedAiService
{
    public function __construct(
        private Manager $manager,
        private PersonalisedAiContextService $context,
    ) {}

    public function askTutor(User $actor, LearningPlan $plan, ?Course $course, ?Lesson $lesson, string $question, ?int $sessionId = null): Message
    {
        abort_unless($actor->hasRole('student') && $actor->can('use personalised learning ai tutor'), 403);
        $context = $this->context->forStudent($actor, $plan, $course, $lesson);
        $session = $sessionId
            ? LearningSession::query()->where('school_id', $actor->school_id)->where('user_id', $actor->id)->where('feature', 'personalised_tutor')->findOrFail($sessionId)
            : LearningSession::query()->create([
                'school_id' => $actor->school_id, 'user_id' => $actor->id, 'student_record_id' => $plan->student_record_id,
                'learning_plan_id' => $plan->id, 'personalised_course_id' => $course?->id, 'personalised_lesson_id' => $lesson?->id,
                'audience' => 'student', 'feature' => 'personalised_tutor', 'title' => mb_substr(trim($question), 0, 120), 'last_activity_at' => now(),
            ]);
        abort_unless((int) $session->learning_plan_id === (int) $plan->id, 403);
        $history = $session->messages()->latest()->limit(10)->get()->reverse()->values()
            ->map(fn (Message $message) => ['role' => $message->role, 'content' => $message->content])->all();
        Message::query()->create(['class_pilot_session_id' => $session->id, 'user_id' => $actor->id, 'role' => 'user', 'content' => $question]);
        $response = $this->manager->generate($actor, 'personalised_tutor', [
            'question' => $question, 'conversation_history' => $history,
            'instruction' => 'Continue this learner-owned conversation using only the bounded personalised-learning context.',
        ], $context);
        $message = Message::query()->create([
            'class_pilot_session_id' => $session->id, 'role' => 'assistant', 'content' => $response['answer'],
            'metadata' => ['response' => $response, 'context_sources' => $context['sources']],
        ]);
        $session->update(['last_activity_at' => now()]);

        return $message;
    }

    public function generateResource(User $actor, LearningPlan $plan, ?Course $course, ?Lesson $lesson, ?LearningObjective $objective, string $resourceType, string $request): Material
    {
        abort_unless($actor->can('manage personalised learning resources'), 403);
        $context = $this->context->forStaff($actor, $plan, $course, $lesson);
        if ($objective && (int) $objective->learning_plan_id !== (int) $plan->id) {
            throw ValidationException::withMessages(['objectiveId' => 'Select an objective from this learning plan.']);
        }
        $response = $this->manager->generate($actor, 'personalised_teacher_resource', [
            'resource_type' => $resourceType, 'teacher_request' => $request,
            'objective' => $objective?->only(['title', 'description', 'target_outcome', 'progress_status', 'progress_percentage']),
            'instruction' => 'Create a draft only. A teacher must review it before approval.',
        ], $context);

        return Material::query()->create([
            'school_id' => $actor->school_id, 'author_id' => $actor->id, 'academic_year_id' => $actor->school?->academic_year_id,
            'semester_id' => $actor->school?->semester_id, 'learning_plan_id' => $plan->id, 'personalised_course_id' => $course?->id,
            'course_module_id' => $lesson?->course_module_id, 'personalised_lesson_id' => $lesson?->id, 'learning_objective_id' => $objective?->id,
            'type' => 'personalised_'.$resourceType, 'title' => $response['title'], 'topic' => $objective?->title ?? $plan->learning_area,
            'status' => 'draft', 'content' => $response, 'curriculum_sources' => $context['sources'],
        ]);
    }

    public function generateProgressAdvice(User $actor, LearningPlan $plan, ?LearningObjective $objective = null): AiProgressSuggestion
    {
        abort_unless($actor->canAny(['manage personalised learning plans', 'manage assigned learning plans', 'deliver personalised learning']), 403);
        $context = $this->context->forStaff($actor, $plan);
        if ($objective && (int) $objective->learning_plan_id !== (int) $plan->id) {
            throw ValidationException::withMessages(['objectiveId' => 'Select an objective from this learning plan.']);
        }
        $response = $this->manager->generate($actor, 'personalised_progress_advice', [
            'focus_objective' => $objective?->only(['title', 'target_outcome', 'progress_status', 'progress_percentage']),
            'instruction' => 'Return advisory recommendations for human review. Do not modify any record.',
        ], $context);

        return AiProgressSuggestion::query()->create([
            'school_id' => $actor->school_id, 'learning_plan_id' => $plan->id, 'learning_objective_id' => $objective?->id,
            'status' => 'pending_review', 'record_snapshot' => $context['snapshot'], 'suggestions' => $response, 'generated_by' => $actor->id,
        ]);
    }

    public function reviewResource(User $actor, Material $material, string $decision, ?string $notes): Material
    {
        abort_unless($actor->can('manage personalised learning resources') && (int) $actor->school_id === (int) $material->school_id, 403);
        abort_unless(str_starts_with($material->type, 'personalised_') && in_array($decision, ['approved', 'rejected'], true), 422);
        $this->context->authorizeStaff($actor, $material->learningPlan()->firstOrFail());
        abort_unless($material->status === 'draft', 422, 'Only a draft resource can be reviewed.');
        $material->update(['status' => $decision, 'approved_by' => $actor->id, 'approved_at' => now(), 'review_notes' => $notes]);
        app(AuditTrail::class)->record((int) $actor->school_id, 'personalised_learning', 'pl.ai_resource_reviewed', 'A human reviewed an AI-generated personalised learning resource.', $material, metadata: ['decision' => $decision], actor: $actor);

        return $material;
    }

    public function reviewSuggestion(User $actor, AiProgressSuggestion $suggestion, string $decision, ?string $notes): AiProgressSuggestion
    {
        abort_unless(in_array($decision, ['accepted', 'dismissed'], true), 422);
        $plan = $suggestion->learningPlan;
        $this->context->authorizeStaff($actor, $plan);
        abort_unless($suggestion->status === 'pending_review', 422, 'This suggestion has already been reviewed.');
        $suggestion->update(['status' => $decision, 'reviewed_by' => $actor->id, 'review_notes' => $notes, 'reviewed_at' => now()]);
        app(AuditTrail::class)->record((int) $actor->school_id, 'personalised_learning', 'pl.ai_suggestion_reviewed', 'A human reviewed an advisory AI progress suggestion. No learning plan was changed.', $suggestion, metadata: ['decision' => $decision], actor: $actor);

        return $suggestion;
    }

    public function recordFeedback(User $actor, Message $message, bool $helpful, ?string $comment = null): MessageFeedback
    {
        $owned = $message->session()->where('school_id', $actor->school_id)->where('user_id', $actor->id)->exists();
        abort_unless($owned && $message->role === 'assistant', 403);

        return MessageFeedback::query()->updateOrCreate(
            ['message_id' => $message->id, 'user_id' => $actor->id],
            ['helpful' => $helpful, 'comment' => filled($comment) ? trim($comment) : null],
        );
    }
}
