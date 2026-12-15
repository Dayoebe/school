<?php

namespace App\Services\PersonalisedLearning;

use App\Models\Assessment\Assessment;
use App\Models\Assignment;
use App\Models\PersonalisedLearning\AssessmentEvidence;
use App\Models\PersonalisedLearning\AssessmentLink;
use App\Models\PersonalisedLearning\Course;
use App\Models\PersonalisedLearning\LearningObjective;
use App\Models\PersonalisedLearning\LearningPlan;
use App\Models\PersonalisedLearning\ProgressReport;
use App\Models\User;
use App\Services\AuditTrail;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AssessmentProgressService
{
    public function linkAssessment(User $actor, Course $course, array $data): AssessmentLink
    {
        return DB::transaction(function () use ($actor, $course, $data): AssessmentLink {
            $course = Course::query()->withoutGlobalScopes()->lockForUpdate()->findOrFail($course->id);
            $this->authorizeCourseManager($actor, $course);
            $sourceType = $data['source_type'];
            $assignment = null;
            $assessment = null;
            if ($sourceType === 'assignment') {
                $assignment = Assignment::query()->where('school_id', $course->school_id)->findOrFail($data['source_id']);
            } elseif ($sourceType === 'cbt_assessment') {
                $assessment = Assessment::query()->whereKey($data['source_id'])
                    ->whereHas('course.classGroup', fn ($query) => $query->where('school_id', $course->school_id))->firstOrFail();
            } else {
                throw ValidationException::withMessages(['sourceType' => 'Select a supported assessment source.']);
            }
            if (filled($data['course_module_id'] ?? null) && ! $course->modules()->whereKey($data['course_module_id'])->exists()) {
                throw ValidationException::withMessages(['courseModuleId' => 'Select a module from this course.']);
            }
            if (filled($data['lesson_id'] ?? null) && ! $course->modules()->whereHas('lessons', fn ($query) => $query->whereKey($data['lesson_id']))->exists()) {
                throw ValidationException::withMessages(['lessonId' => 'Select a lesson from this course.']);
            }
            $objectiveIds = collect($data['objective_ids'])->map(fn ($id) => (int) $id)->unique()->values();
            $objectives = LearningObjective::query()->with('learningPlan')->whereIn('id', $objectiveIds)->get();
            if ($objectives->count() !== $objectiveIds->count() || $objectives->contains(fn (LearningObjective $objective) => (int) $objective->learningPlan->school_id !== (int) $course->school_id || ! app(PersonalisedLearningAccessService::class)->studentHasCourse($course->id, $objective->learningPlan->student_record_id))) {
                throw ValidationException::withMessages(['objectiveIds' => 'Every objective must belong to a learner assigned to this course.']);
            }
            $sourceColumn = $sourceType === 'assignment' ? 'assignment_id' : 'assessment_id';
            $link = AssessmentLink::query()->withoutGlobalScopes()->firstOrCreate([
                'course_id' => $course->id,
                $sourceColumn => $data['source_id'],
            ], [
                'school_id' => $course->school_id, 'course_module_id' => $data['course_module_id'] ?? null,
                'lesson_id' => $data['lesson_id'] ?? null, 'source_type' => $sourceType,
                'assignment_id' => $assignment?->id, 'assessment_id' => $assessment?->id,
                'title' => $assignment?->title ?? $assessment?->title, 'status' => 'active', 'created_by' => $actor->id,
            ]);
            $link->objectives()->sync($objectiveIds->mapWithKeys(fn ($id) => [$id => ['weight' => 100]])->all());
            $this->audit($actor, $course, 'pl.assessment_linked', 'Linked an existing assessment to personalised learning objectives.', ['assessment_link_id' => $link->id, 'source_type' => $sourceType]);

            return $link->fresh(['objectives.learningPlan', 'assignment', 'assessment']);
        });
    }

    public function syncEvidence(User $actor, AssessmentLink $link): int
    {
        return DB::transaction(function () use ($actor, $link): int {
            $link = AssessmentLink::query()->withoutGlobalScopes()->lockForUpdate()->with(['course', 'objectives.learningPlan', 'assignment.questions', 'assessment.questions'])->findOrFail($link->id);
            $this->authorizeCourseManager($actor, $link->course);
            $created = $link->source_type === 'assignment'
                ? $this->syncAssignmentEvidence($actor, $link)
                : $this->syncCbtEvidence($actor, $link);
            $this->audit($actor, $link->course, 'pl.assessment_evidence_synced', 'Imported published or teacher-graded assessment evidence.', ['assessment_link_id' => $link->id, 'created' => $created]);

            return $created;
        });
    }

    public function createProgressReport(User $actor, LearningPlan $plan, array $data): ProgressReport
    {
        return DB::transaction(function () use ($actor, $plan, $data): ProgressReport {
            $plan = LearningPlan::query()->withoutGlobalScopes()->lockForUpdate()->with('objectives')->findOrFail($plan->id);
            $this->authorizePlanStaff($actor, $plan);
            $version = (int) ProgressReport::query()->withoutGlobalScopes()->where('learning_plan_id', $plan->id)->max('version') + 1;
            $report = ProgressReport::query()->withoutGlobalScopes()->create([
                'school_id' => $plan->school_id, 'learning_plan_id' => $plan->id, 'version' => $version,
                'title' => trim($data['title']), 'period_starts_on' => $data['period_starts_on'], 'period_ends_on' => $data['period_ends_on'],
                'progress_summary' => trim($data['progress_summary']), 'achievements' => trim($data['achievements'] ?? '') ?: null,
                'areas_for_attention' => trim($data['areas_for_attention'] ?? '') ?: null,
                'recommended_next_steps' => trim($data['recommended_next_steps'] ?? '') ?: null,
                'teacher_comments' => trim($data['teacher_comments'] ?? '') ?: null,
                'confidential_observations' => trim($data['confidential_observations'] ?? '') ?: null,
                'status' => 'draft', 'created_by' => $actor->id,
            ]);
            foreach ($plan->objectives as $objective) {
                $evidence = AssessmentEvidence::query()->withoutGlobalScopes()->where('learning_objective_id', $objective->id)
                    ->whereBetween('assessed_at', [$data['period_starts_on'].' 00:00:00', $data['period_ends_on'].' 23:59:59'])->orderBy('assessed_at')->get();
                $latest = $evidence->last();
                $report->objectives()->create([
                    'learning_objective_id' => $objective->id, 'objective_title' => $objective->title,
                    'progress_status' => $objective->progress_status, 'progress_percentage' => $objective->progress_percentage,
                    'evidence_count' => $evidence->count(), 'latest_assessment_percentage' => $latest?->percentage,
                    'evidence_summary' => $evidence->isEmpty() ? null : $evidence->map(fn ($item) => $item->assessed_at->format('j M').': '.($item->percentage !== null ? $item->percentage.'%' : $item->status))->join('; '),
                ]);
            }
            $this->audit($actor, $plan, 'pl.progress_report_created', 'Created a draft personalised progress report.', ['report_id' => $report->id, 'version' => $version]);

            return $report->fresh('objectives');
        });
    }

    public function publishReport(User $actor, ProgressReport $report): ProgressReport
    {
        return DB::transaction(function () use ($actor, $report): ProgressReport {
            $report = ProgressReport::query()->withoutGlobalScopes()->lockForUpdate()->with('learningPlan')->findOrFail($report->id);
            $this->authorizePlanStaff($actor, $report->learningPlan);
            if ($report->status !== 'draft') {
                throw ValidationException::withMessages(['report' => 'Only a draft report can be published.']);
            }
            $report->update(['status' => 'published', 'published_by' => $actor->id, 'published_at' => now()]);
            $this->audit($actor, $report->learningPlan, 'pl.progress_report_published', 'Published a personalised progress report for family visibility.', ['report_id' => $report->id, 'version' => $report->version]);

            return $report->fresh('objectives');
        });
    }

    private function syncAssignmentEvidence(User $actor, AssessmentLink $link): int
    {
        $assignment = $link->assignment;
        $maximum = (float) ($assignment->max_score ?: $assignment->questions->sum('points'));
        $created = 0;
        $submissions = $assignment->submissions()->whereNotNull('graded_at')->with('studentRecord')->get();
        foreach ($submissions as $submission) {
            foreach ($link->objectives->where('learningPlan.student_record_id', $submission->student_record_id) as $objective) {
                $key = 'assignment:'.$submission->id.':'.($submission->graded_at?->format('U.u') ?? $submission->updated_at->format('U.u'));
                $score = $submission->score !== null ? (float) $submission->score : null;
                $evidence = AssessmentEvidence::query()->withoutGlobalScopes()->firstOrCreate(
                    ['assessment_link_id' => $link->id, 'learning_objective_id' => $objective->id, 'source_attempt_key' => $key],
                    ['school_id' => $link->school_id, 'student_record_id' => $submission->student_record_id, 'attempt_number' => 1,
                        'score' => $score, 'maximum_score' => $maximum ?: null, 'percentage' => $score !== null && $maximum > 0 ? round($score / $maximum * 100, 2) : null,
                        'status' => 'teacher_graded', 'feedback' => $submission->feedback,
                        'evidence_snapshot' => ['submission_id' => $submission->id, 'graded_by' => $submission->graded_by],
                        'assessed_at' => $submission->graded_at, 'synced_by' => $actor->id]
                );
                $created += $evidence->wasRecentlyCreated ? 1 : 0;
            }
        }

        return $created;
    }

    private function syncCbtEvidence(User $actor, AssessmentLink $link): int
    {
        $assessment = $link->assessment;
        if (! $assessment->results_published_at) {
            throw ValidationException::withMessages(['assessment' => 'Publish the CBT results before importing them into formal progress evidence.']);
        }
        $maximum = (float) ($assessment->max_score ?: $assessment->questions->sum('points'));
        $created = 0;
        $attempts = $assessment->studentAnswers()->whereNotNull('submitted_at')->with('user.studentRecord')->get()->groupBy(fn ($answer) => $answer->user_id.':'.$answer->attempt_number);
        foreach ($attempts as $answers) {
            $first = $answers->first();
            $studentRecord = $first->user?->studentRecord;
            if (! $studentRecord) {
                continue;
            }
            foreach ($link->objectives->where('learningPlan.student_record_id', $studentRecord->id) as $objective) {
                $score = (float) $answers->sum('points_earned');
                $attemptNumber = (int) $first->attempt_number;
                $evidence = AssessmentEvidence::query()->withoutGlobalScopes()->firstOrCreate(
                    ['assessment_link_id' => $link->id, 'learning_objective_id' => $objective->id, 'source_attempt_key' => "cbt:{$assessment->id}:user:{$first->user_id}:attempt:{$attemptNumber}"],
                    ['school_id' => $link->school_id, 'student_record_id' => $studentRecord->id, 'attempt_number' => $attemptNumber,
                        'score' => $score, 'maximum_score' => $maximum ?: null, 'percentage' => $maximum > 0 ? round($score / $maximum * 100, 2) : null,
                        'status' => 'results_published', 'evidence_snapshot' => ['assessment_id' => $assessment->id, 'answer_count' => $answers->count()],
                        'assessed_at' => $answers->max('submitted_at'), 'synced_by' => $actor->id]
                );
                $created += $evidence->wasRecentlyCreated ? 1 : 0;
            }
        }

        return $created;
    }

    private function authorizeCourseManager(User $actor, Course $course): void
    {
        $canDeliver = $actor->can('deliver personalised learning')
            && app(PersonalisedLearningAccessService::class)->canViewCourse($actor, $course);
        if ((int) $actor->school_id !== (int) $course->school_id || (! $actor->can('manage personalised learning courses') && ! $canDeliver)) {
            abort(403);
        }
    }

    private function authorizePlanStaff(User $actor, LearningPlan $plan): void
    {
        if ((int) $actor->school_id !== (int) $plan->school_id || (! $actor->can('manage personalised learning plans') && ! $plan->tutorAssignments()->where('status', 'active')->whereHas('tutorProfile', fn ($query) => $query->where('user_id', $actor->id))->exists())) {
            abort(403);
        }
    }

    private function audit(User $actor, $subject, string $event, string $description, array $metadata): void
    {
        app(AuditTrail::class)->record((int) $actor->school_id, 'personalised_learning', $event, $description, $subject, metadata: $metadata, actor: $actor);
    }
}
