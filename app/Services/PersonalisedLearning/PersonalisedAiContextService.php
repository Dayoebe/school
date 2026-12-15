<?php

namespace App\Services\PersonalisedLearning;

use App\Models\PersonalisedLearning\Course;
use App\Models\PersonalisedLearning\LearningPlan;
use App\Models\PersonalisedLearning\Lesson;
use App\Models\StudentRecord;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class PersonalisedAiContextService
{
    public function forStudent(User $actor, LearningPlan $plan, ?Course $course = null, ?Lesson $lesson = null): array
    {
        $student = StudentRecord::query()->where('user_id', $actor->id)->firstOrFail();
        abort_unless((int) $plan->student_record_id === (int) $student->id, 403);

        return $this->build($actor, $plan, $course, $lesson);
    }

    public function forStaff(User $actor, LearningPlan $plan, ?Course $course = null, ?Lesson $lesson = null): array
    {
        $this->authorizeStaff($actor, $plan);

        return $this->build($actor, $plan, $course, $lesson);
    }

    public function authorizeStaff(User $actor, LearningPlan $plan): void
    {
        $assigned = $plan->tutorAssignments()->where('status', 'active')
            ->whereHas('tutorProfile', fn ($query) => $query->where('user_id', $actor->id))->exists();
        abort_unless((int) $actor->school_id === (int) $plan->school_id
            && ($actor->can('manage personalised learning plans') || $assigned && $actor->canAny(['manage assigned learning plans', 'manage personalised learning resources', 'deliver personalised learning'])), 403);
    }

    private function build(User $actor, LearningPlan $plan, ?Course $course, ?Lesson $lesson): array
    {
        $plan = LearningPlan::query()->withoutGlobalScopes()->with([
            'pathway', 'studentRecord.user', 'objectives.assessmentEvidence' => fn ($query) => $query->latest('assessed_at')->limit(20),
        ])->findOrFail($plan->id);
        abort_unless((int) $actor->school_id === (int) $plan->school_id && in_array($plan->status, ['active', 'paused'], true), 403);

        if ($course) {
            abort_unless(app(PersonalisedLearningAccessService::class)->studentHasCourse($course->id, $plan->student_record_id), 403);
            if ($lesson && ! $course->modules()->whereHas('lessons', fn ($query) => $query->whereKey($lesson->id))->exists()) {
                throw ValidationException::withMessages(['lessonId' => 'Select a lesson from the assigned course.']);
            }
        } elseif ($lesson) {
            throw ValidationException::withMessages(['lessonId' => 'Select a course before selecting a lesson.']);
        }

        $student = $plan->studentRecord;
        $yearGroup = $student->getClassForYear($actor->school?->academic_year_id)?->name ?? $student->baseClass?->name;
        $objectiveData = $plan->objectives->map(fn ($objective) => [
            'title' => $objective->title, 'target_outcome' => $objective->target_outcome,
            'status' => $objective->progress_status, 'progress_percentage' => $objective->progress_percentage,
            'recent_assessment_evidence' => $objective->assessmentEvidence->take(3)->map(fn ($evidence) => [
                'percentage' => $evidence->percentage, 'status' => $evidence->status, 'assessed_on' => $evidence->assessed_at?->toDateString(),
            ])->values()->all(),
        ])->values()->all();
        $lessonData = null;
        if ($lesson) {
            $progress = $lesson->progress()->where('student_record_id', $student->id)->first();
            $lessonData = ['title' => $lesson->title, 'summary' => $lesson->summary, 'learning_objectives' => $lesson->learning_objectives,
                'progress_status' => $progress?->status, 'progress_percentage' => $progress?->progress_percentage];
        }
        $snapshot = [
            'year_group' => $yearGroup, 'pathway' => $plan->pathway?->name, 'learning_area' => $plan->learning_area,
            'objectives' => $objectiveData, 'assigned_course' => $course?->only(['title', 'learning_area', 'difficulty', 'learning_objectives']),
            'current_lesson' => $lessonData,
        ];
        $encoded = json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $limit = max(2000, (int) config('class-pilot.max_context_characters', 12000));

        return [
            'grounded' => true,
            'text' => mb_substr($encoded ?: '{}', 0, $limit),
            'sources' => [['type' => 'personalised_learning_plan', 'plan_id' => $plan->id, 'course_id' => $course?->id, 'lesson_id' => $lesson?->id]],
            'snapshot' => $snapshot,
        ];
    }
}
