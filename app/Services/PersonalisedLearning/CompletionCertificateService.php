<?php

namespace App\Services\PersonalisedLearning;

use App\Models\PersonalisedLearning\Certificate;
use App\Models\PersonalisedLearning\CertificateTemplate;
use App\Models\PersonalisedLearning\Course;
use App\Models\PersonalisedLearning\CourseEnrolment;
use App\Models\PersonalisedLearning\LearningPlan;
use App\Models\StudentPortfolioItem;
use App\Models\User;
use App\Services\AuditTrail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CompletionCertificateService
{
    public function issue(User $actor, LearningPlan $plan, ?Course $course = null): Certificate
    {
        abort_unless($actor->canAny(['manage personalised learning plans', 'view personalised learning reports']) && (int) $actor->school_id === (int) $plan->school_id, 403);

        return DB::transaction(function () use ($actor, $plan, $course): Certificate {
            $locked = LearningPlan::query()->with(['studentRecord.user', 'enrolment.programme', 'objectives'])->lockForUpdate()->findOrFail($plan->id);
            $this->assertComplete($locked, $course);
            $existing = Certificate::query()->where('learning_plan_id', $locked->id)
                ->when($course, fn ($query) => $query->where('course_id', $course->id), fn ($query) => $query->whereNull('course_id'))
                ->first();
            if ($existing) {
                return $existing;
            }
            $template = $this->template($actor);
            $student = $locked->studentRecord->user;
            $subject = $course?->title ?: ($locked->enrolment?->programme?->name ?: $locked->learning_area);
            $certificate = Certificate::query()->create([
                'verification_id' => (string) Str::uuid(), 'scope_key' => $locked->id.':'.($course?->id ?: 'plan'), 'school_id' => $locked->school_id,
                'enrolment_id' => $locked->enrolment_id, 'learning_plan_id' => $locked->id,
                'course_id' => $course?->id, 'certificate_template_id' => $template->id,
                'certificate_number' => $this->certificateNumber((int) $locked->school_id),
                'snapshot' => ['student_name' => $student->name, 'programme_name' => $subject, 'learning_area' => $locked->learning_area, 'heading' => $template->heading, 'body' => str_replace(['{student}', '{programme}'], [$student->name, $subject], $template->body_template), 'signatory_name' => $template->signatory_name, 'signatory_title' => $template->signatory_title, 'completion_rules' => $template->completion_rules],
                'issued_by' => $actor->id, 'issued_at' => now(),
            ]);
            StudentPortfolioItem::query()->create([
                'school_id' => $locked->school_id, 'student_id' => $student->id,
                'subject_id' => $locked->subject_id, 'pl_learning_plan_id' => $locked->id,
                'pl_course_id' => $course?->id, 'pl_certificate_id' => $certificate->id,
                'category' => 'certificate', 'title' => 'Completed: '.$subject,
                'description' => 'Verified personalised-learning completion certificate '.$certificate->certificate_number.'.',
                'submission_source' => 'system', 'status' => 'approved', 'visibility' => 'guardians',
                'teacher_comment' => 'Completion criteria verified before issue.', 'submitted_by' => $actor->id,
                'reviewed_by' => $actor->id, 'reviewed_at' => now(),
            ]);
            app(AuditTrail::class)->record((int) $locked->school_id, 'personalised_learning', 'pl.certificate_issued', 'A completion-controlled personalised learning certificate was issued.', $certificate, null, ['certificate_number' => $certificate->certificate_number], actor: $actor, subjectLabel: $student->name);

            return $certificate;
        }, 3);
    }

    public function revoke(User $actor, Certificate $certificate, string $reason): void
    {
        abort_unless($actor->can('manage personalised learning plans') && (int) $actor->school_id === (int) $certificate->school_id, 403);
        if (mb_strlen(trim($reason)) < 10) {
            throw ValidationException::withMessages(['revocationReason' => 'Give a revocation reason of at least 10 characters.']);
        }
        DB::transaction(function () use ($actor, $certificate, $reason): void {
            $locked = Certificate::query()->lockForUpdate()->findOrFail($certificate->id);
            abort_if($locked->revoked_at, 422, 'This certificate is already revoked.');
            $locked->update(['revoked_by' => $actor->id, 'revoked_at' => now(), 'revocation_reason' => trim($reason)]);
            StudentPortfolioItem::query()->where('pl_certificate_id', $locked->id)->update(['status' => 'archived', 'visibility' => 'private', 'archived_by' => $actor->id, 'archived_at' => now()]);
            app(AuditTrail::class)->record((int) $locked->school_id, 'personalised_learning', 'pl.certificate_revoked', 'A personalised learning certificate was revoked without deleting its history.', $locked, null, ['reason' => trim($reason)], actor: $actor);
        });
    }

    private function assertComplete(LearningPlan $plan, ?Course $course): void
    {
        if ($plan->status !== 'completed' || ! $plan->completed_at) {
            throw ValidationException::withMessages(['certificate' => 'Complete the learning plan before issuing a certificate.']);
        }
        if ($plan->objectives->isEmpty() || $plan->objectives->contains(fn ($objective) => $objective->progress_status !== 'achieved' || (int) $objective->progress_percentage < 100)) {
            throw ValidationException::withMessages(['certificate' => 'Every learning objective must be achieved at 100% before certification.']);
        }
        if ($course) {
            $complete = CourseEnrolment::query()->where('learning_plan_id', $plan->id)->where('course_id', $course->id)->where('status', 'completed')->whereNotNull('completed_at')->exists();
            if (! $complete) {
                throw ValidationException::withMessages(['certificate' => 'The selected course is not recorded as completed for this plan.']);
            }
        }
    }

    private function template(User $actor): CertificateTemplate
    {
        return CertificateTemplate::query()->firstOrCreate(
            ['school_id' => $actor->school_id, 'name' => 'Standard completion'],
            ['heading' => 'Certificate of Completion', 'body_template' => 'This certifies that {student} has successfully completed {programme}.', 'signatory_name' => $actor->school?->name, 'signatory_title' => 'School Leadership', 'completion_rules' => ['plan_completed' => true, 'all_objectives_achieved' => true, 'course_completed_when_selected' => true], 'is_active' => true, 'created_by' => $actor->id]
        );
    }

    private function certificateNumber(int $schoolId): string
    {
        do {
            $number = 'WSPL-'.$schoolId.'-'.now()->format('Y').'-'.strtoupper(Str::random(7));
        } while (Certificate::query()->where('certificate_number', $number)->exists());

        return $number;
    }
}
