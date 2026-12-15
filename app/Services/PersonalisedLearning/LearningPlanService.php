<?php

namespace App\Services\PersonalisedLearning;

use App\Models\PersonalisedLearning\Enrolment;
use App\Models\PersonalisedLearning\LearningObjective;
use App\Models\PersonalisedLearning\LearningPlan;
use App\Models\PersonalisedLearning\TutorAssignment;
use App\Models\PersonalisedLearning\TutorProfile;
use App\Models\User;
use App\Services\AuditTrail;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LearningPlanService
{
    public function createPlan(User $actor, Enrolment $enrolment, array $data): LearningPlan
    {
        return DB::transaction(function () use ($actor, $enrolment, $data): LearningPlan {
            $enrolment = Enrolment::query()->withoutGlobalScopes()->lockForUpdate()->with('learningRequest')->findOrFail($enrolment->id);
            $this->ensureSchool($actor, (int) $enrolment->school_id);
            if (! in_array($enrolment->status, ['approved', 'active'], true)) {
                throw ValidationException::withMessages(['enrolment' => 'A learning plan requires an approved enrolment.']);
            }
            if (LearningPlan::query()->withoutGlobalScopes()->where('enrolment_id', $enrolment->id)->exists()) {
                throw ValidationException::withMessages(['enrolment' => 'This enrolment already has a learning plan.']);
            }

            $request = $enrolment->learningRequest;
            $plan = LearningPlan::query()->withoutGlobalScopes()->create([
                'school_id' => $enrolment->school_id,
                'enrolment_id' => $enrolment->id,
                'student_record_id' => $enrolment->student_record_id,
                'pathway_id' => $enrolment->pathway_id,
                'subject_id' => $data['subject_id'] ?? $request?->subject_id,
                'learning_area' => trim($data['learning_area'] ?? '') ?: $request?->learning_area,
                'status' => 'draft',
                'current_version' => 1,
                'review_frequency' => trim($data['review_frequency'] ?? '') ?: null,
                'start_date' => $data['start_date'] ?? null,
                'target_completion_date' => $data['target_completion_date'] ?? null,
                'next_review_date' => $data['next_review_date'] ?? null,
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ]);
            $this->createVersion($plan, $actor, $data, 1);
            $this->audit($actor, $plan, 'pl.learning_plan_created', 'Created an individual learning plan.', ['version' => 1]);

            return $plan->fresh(['versions']);
        });
    }

    public function revisePlan(User $actor, LearningPlan $plan, array $data): LearningPlan
    {
        return DB::transaction(function () use ($actor, $plan, $data): LearningPlan {
            $plan = LearningPlan::query()->withoutGlobalScopes()->lockForUpdate()->findOrFail($plan->id);
            $this->ensureSchool($actor, (int) $plan->school_id);
            if ($plan->status === 'archived') {
                throw ValidationException::withMessages(['plan' => 'An archived plan cannot be revised.']);
            }
            $version = $plan->current_version + 1;
            $this->createVersion($plan, $actor, $data, $version);
            $plan->update([
                'current_version' => $version,
                'subject_id' => $data['subject_id'] ?? $plan->subject_id,
                'learning_area' => trim($data['learning_area'] ?? '') ?: $plan->learning_area,
                'review_frequency' => trim($data['review_frequency'] ?? '') ?: null,
                'start_date' => $data['start_date'] ?? null,
                'target_completion_date' => $data['target_completion_date'] ?? null,
                'next_review_date' => $data['next_review_date'] ?? null,
                'updated_by' => $actor->id,
            ]);
            $this->audit($actor, $plan, 'pl.learning_plan_revised', 'Created a new individual learning plan version.', ['version' => $version]);

            return $plan->fresh(['versions']);
        });
    }

    public function changeStatus(User $actor, LearningPlan $plan, string $status): LearningPlan
    {
        return DB::transaction(function () use ($actor, $plan, $status): LearningPlan {
            if (! array_key_exists($status, LearningPlan::STATUSES)) {
                throw ValidationException::withMessages(['status' => 'Select a valid learning plan status.']);
            }
            $plan = LearningPlan::query()->withoutGlobalScopes()->lockForUpdate()->findOrFail($plan->id);
            $this->ensureSchool($actor, (int) $plan->school_id);
            if ($status === 'active' && ($plan->versions()->doesntExist() || $plan->objectives()->doesntExist())) {
                throw ValidationException::withMessages(['status' => 'Add the plan details and at least one measurable objective before activation.']);
            }
            $old = $plan->status;
            $plan->update([
                'status' => $status,
                'activated_at' => $status === 'active' ? ($plan->activated_at ?? now()) : $plan->activated_at,
                'completed_at' => $status === 'completed' ? now() : null,
                'archived_at' => $status === 'archived' ? now() : null,
                'updated_by' => $actor->id,
            ]);
            $this->audit($actor, $plan, 'pl.learning_plan_status_changed', 'Changed an individual learning plan status.', ['from' => $old, 'to' => $status]);

            return $plan->fresh();
        });
    }

    public function addObjective(User $actor, LearningPlan $plan, array $data): LearningObjective
    {
        return DB::transaction(function () use ($actor, $plan, $data): LearningObjective {
            $plan = LearningPlan::query()->withoutGlobalScopes()->lockForUpdate()->findOrFail($plan->id);
            $this->ensureSchool($actor, (int) $plan->school_id);
            $objective = $plan->objectives()->create([
                'title' => trim($data['title']),
                'description' => trim($data['description'] ?? '') ?: null,
                'target_outcome' => trim($data['target_outcome']),
                'priority' => $data['priority'],
                'target_date' => $data['target_date'] ?? null,
                'assessment_method' => trim($data['assessment_method'] ?? '') ?: null,
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ]);
            $this->audit($actor, $plan, 'pl.learning_objective_created', 'Added a measurable learning objective.', ['objective_id' => $objective->id]);

            return $objective;
        });
    }

    public function recordObjectiveProgress(User $actor, LearningObjective $objective, array $data): LearningObjective
    {
        return DB::transaction(function () use ($actor, $objective, $data): LearningObjective {
            $objective = LearningObjective::query()->lockForUpdate()->with('learningPlan')->findOrFail($objective->id);
            $this->ensureSchool($actor, (int) $objective->learningPlan->school_id);
            if (! array_key_exists($data['status'], LearningObjective::STATUSES)) {
                throw ValidationException::withMessages(['objectiveStatus' => 'Select a valid progress status.']);
            }
            $percentage = (int) $data['progress_percentage'];
            if ($percentage < 0 || $percentage > 100) {
                throw ValidationException::withMessages(['objectiveProgressPercentage' => 'Progress must be between 0 and 100.']);
            }
            $objective->progressEntries()->create([
                'from_status' => $objective->progress_status,
                'to_status' => $data['status'],
                'progress_percentage' => $percentage,
                'evidence' => trim($data['evidence']),
                'evidence_url' => trim($data['evidence_url'] ?? '') ?: null,
                'recorded_by' => $actor->id,
                'recorded_at' => now(),
            ]);
            $objective->update([
                'progress_status' => $data['status'],
                'progress_percentage' => $percentage,
                'completed_at' => $data['status'] === 'achieved' ? now() : null,
                'updated_by' => $actor->id,
            ]);

            return $objective->fresh(['progressEntries.recordedBy']);
        });
    }

    public function addBaseline(User $actor, LearningPlan $plan, array $data): LearningPlan
    {
        return DB::transaction(function () use ($actor, $plan, $data): LearningPlan {
            $plan = LearningPlan::query()->withoutGlobalScopes()->lockForUpdate()->findOrFail($plan->id);
            $this->ensureSchool($actor, (int) $plan->school_id);
            if (filled($data['score'] ?? null) && filled($data['maximum_score'] ?? null) && (float) $data['score'] > (float) $data['maximum_score']) {
                throw ValidationException::withMessages(['baselineScore' => 'The score cannot exceed the maximum score.']);
            }
            $plan->baselines()->create([
                'assessment_type' => trim($data['assessment_type']),
                'subject_id' => $data['subject_id'] ?? $plan->subject_id,
                'questions_or_criteria' => trim($data['questions_or_criteria']),
                'student_performance' => trim($data['student_performance']),
                'score' => filled($data['score'] ?? null) ? $data['score'] : null,
                'maximum_score' => filled($data['maximum_score'] ?? null) ? $data['maximum_score'] : null,
                'teacher_observations' => trim($data['teacher_observations'] ?? '') ?: null,
                'assessment_date' => $data['assessment_date'],
                'assessed_by' => $actor->id,
            ]);

            return $plan->fresh(['baselines']);
        });
    }

    public function addProgressReview(User $actor, LearningPlan $plan, array $data): LearningPlan
    {
        return DB::transaction(function () use ($actor, $plan, $data): LearningPlan {
            $plan = LearningPlan::query()->withoutGlobalScopes()->lockForUpdate()->findOrFail($plan->id);
            $this->ensureSchool($actor, (int) $plan->school_id);
            $plan->progressReviews()->create([
                'plan_version' => $plan->current_version,
                'progress_made' => trim($data['progress_made']),
                'objectives_achieved' => trim($data['objectives_achieved'] ?? '') ?: null,
                'areas_for_attention' => trim($data['areas_for_attention'] ?? '') ?: null,
                'recommended_changes' => trim($data['recommended_changes'] ?? '') ?: null,
                'teacher_comments' => trim($data['teacher_comments'] ?? '') ?: null,
                'parent_feedback' => trim($data['parent_feedback'] ?? '') ?: null,
                'reviewed_on' => $data['reviewed_on'],
                'next_review_date' => $data['next_review_date'] ?? null,
                'reviewed_by' => $actor->id,
            ]);
            $plan->update(['next_review_date' => $data['next_review_date'] ?? null, 'updated_by' => $actor->id]);

            return $plan->fresh(['progressReviews']);
        });
    }

    public function assignTutor(User $actor, LearningPlan $plan, TutorProfile $tutor, array $data): TutorAssignment
    {
        return DB::transaction(function () use ($actor, $plan, $tutor, $data): TutorAssignment {
            $plan = LearningPlan::query()->withoutGlobalScopes()->lockForUpdate()->with('enrolment')->findOrFail($plan->id);
            $tutor = TutorProfile::query()->withoutGlobalScopes()->lockForUpdate()->with('programmes')->findOrFail($tutor->id);
            $this->ensureSchool($actor, (int) $plan->school_id);
            if ((int) $tutor->school_id !== (int) $plan->school_id || ! $tutor->is_active || $tutor->verification_status !== 'verified' || $tutor->user?->locked) {
                throw ValidationException::withMessages(['tutorProfileId' => 'Only an active, verified tutor from this school can be assigned.']);
            }
            if ($tutor->tutor_type === 'external' && $plan->enrolment?->programme_id && ! $tutor->programmes->contains('id', $plan->enrolment->programme_id)) {
                throw ValidationException::withMessages(['tutorProfileId' => 'This external tutor is not approved for the enrolment programme.']);
            }
            $activeStudentCount = $tutor->assignments()->where('status', 'active')->distinct()->count('learning_plan_id');
            $alreadyAssigned = $tutor->assignments()->where('status', 'active')->where('learning_plan_id', $plan->id)->exists();
            if (! $alreadyAssigned && $activeStudentCount >= $tutor->student_capacity) {
                throw ValidationException::withMessages(['tutorProfileId' => 'This tutor has reached their configured teaching capacity.']);
            }
            if ($data['role'] === 'primary') {
                TutorAssignment::query()->where('learning_plan_id', $plan->id)->where('role', 'primary')->where('status', 'active')->get()->each(function (TutorAssignment $assignment) use ($actor): void {
                    $assignment->update(['status' => 'reassigned', 'ends_on' => now()->toDateString(), 'ended_by' => $actor->id, 'end_reason' => 'A new primary tutor was assigned.']);
                });
            }
            $assignment = TutorAssignment::query()->create([
                'school_id' => $plan->school_id,
                'learning_plan_id' => $plan->id,
                'tutor_profile_id' => $tutor->id,
                'role' => $data['role'],
                'assignment_type' => $data['assignment_type'],
                'status' => 'active',
                'weekly_hours' => filled($data['weekly_hours'] ?? null) ? $data['weekly_hours'] : null,
                'availability_snapshot' => $tutor->availability,
                'starts_on' => $data['starts_on'],
                'assigned_by' => $actor->id,
            ]);
            if ($data['role'] === 'primary') {
                $plan->update(['primary_tutor_profile_id' => $tutor->id, 'updated_by' => $actor->id]);
            }
            $this->audit($actor, $plan, 'pl.tutor_assigned', 'Assigned a tutor to an individual learning plan.', ['tutor_profile_id' => $tutor->id, 'role' => $data['role']]);

            return $assignment->fresh(['tutorProfile.user']);
        });
    }

    public function endTutorAssignment(User $actor, TutorAssignment $assignment, string $reason): TutorAssignment
    {
        return DB::transaction(function () use ($actor, $assignment, $reason): TutorAssignment {
            $assignment = TutorAssignment::query()->withoutGlobalScopes()->lockForUpdate()->with('learningPlan')->findOrFail($assignment->id);
            $this->ensureSchool($actor, (int) $assignment->school_id);
            if ($assignment->status !== 'active') {
                throw ValidationException::withMessages(['endAssignmentReason' => 'This tutor assignment has already ended.']);
            }
            $assignment->update(['status' => 'ended', 'ends_on' => now()->toDateString(), 'ended_by' => $actor->id, 'end_reason' => trim($reason)]);
            if ($assignment->role === 'primary' && $assignment->learningPlan?->primary_tutor_profile_id === $assignment->tutor_profile_id) {
                $assignment->learningPlan->update(['primary_tutor_profile_id' => null, 'updated_by' => $actor->id]);
            }
            $this->audit($actor, $assignment->learningPlan, 'pl.tutor_assignment_ended', 'Ended a tutor assignment while preserving its history.', ['tutor_profile_id' => $assignment->tutor_profile_id, 'reason' => trim($reason)]);

            return $assignment->fresh();
        });
    }

    private function createVersion(LearningPlan $plan, User $actor, array $data, int $version): void
    {
        $plan->versions()->create([
            'version' => $version,
            'identified_learning_needs' => trim($data['identified_learning_needs']),
            'recommended_teaching_approach' => trim($data['recommended_teaching_approach']),
            'learning_resources' => trim($data['learning_resources'] ?? '') ?: null,
            'learning_timetable' => trim($data['learning_timetable'] ?? '') ?: null,
            'assessment_criteria' => trim($data['assessment_criteria']),
            'expected_outcomes' => trim($data['expected_outcomes']),
            'revision_reason' => trim($data['revision_reason'] ?? '') ?: null,
            'created_by' => $actor->id,
            'effective_from' => now(),
        ]);
    }

    private function ensureSchool(User $actor, int $schoolId): void
    {
        if (! $actor->school_id || (int) $actor->school_id !== $schoolId) {
            throw new AuthorizationException('This personalised learning record belongs to another school.');
        }
    }

    private function audit(User $actor, LearningPlan $plan, string $event, string $description, array $metadata): void
    {
        app(AuditTrail::class)->record((int) $plan->school_id, 'personalised_learning', $event, $description, $plan, metadata: $metadata, actor: $actor, subjectLabel: 'Learning plan #'.$plan->id);
    }
}
