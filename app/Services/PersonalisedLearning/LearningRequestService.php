<?php

namespace App\Services\PersonalisedLearning;

use App\Models\ParentRecord;
use App\Models\PersonalisedLearning\Enrolment;
use App\Models\PersonalisedLearning\LearningRequest;
use App\Models\PersonalisedLearning\Pathway;
use App\Models\PersonalisedLearning\Programme;
use App\Models\PersonalisedLearning\RequestApproval;
use App\Models\StudentRecord;
use App\Models\Subject;
use App\Models\User;
use App\Services\AuditTrail;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LearningRequestService
{
    private const ALLOWED_TRANSITIONS = [
        'draft' => ['submitted', 'withdrawn'],
        'submitted' => ['under_review', 'rejected', 'withdrawn', 'cancelled'],
        'under_review' => ['assessment_required', 'awaiting_parent_consent', 'awaiting_approval', 'approved', 'rejected', 'cancelled'],
        'assessment_required' => ['under_review', 'awaiting_parent_consent', 'awaiting_approval', 'rejected', 'cancelled'],
        'awaiting_parent_consent' => ['under_review', 'awaiting_approval', 'approved', 'rejected', 'withdrawn', 'cancelled'],
        'awaiting_approval' => ['under_review', 'awaiting_parent_consent', 'approved', 'rejected', 'withdrawn', 'cancelled'],
        'approved' => ['active', 'cancelled'],
        'active' => ['cancelled'],
        'rejected' => [],
        'withdrawn' => [],
        'cancelled' => [],
    ];

    public function saveDraft(User $actor, array $data, ?LearningRequest $request = null): LearningRequest
    {
        return DB::transaction(function () use ($actor, $data, $request): LearningRequest {
            $studentRecord = StudentRecord::query()->whereHas('user', fn ($query) => $query->where('school_id', $actor->school_id))
                ->findOrFail($data['student_record_id']);
            $pathway = Pathway::query()->withoutGlobalScopes()->where('school_id', $actor->school_id)
                ->where('is_active', true)->findOrFail($data['pathway_id']);
            $subjectId = filled($data['subject_id'] ?? null)
                ? Subject::query()->where('school_id', $actor->school_id)->findOrFail($data['subject_id'])->id
                : null;
            $programme = filled($data['programme_id'] ?? null)
                ? Programme::query()->withoutGlobalScopes()->where('school_id', $actor->school_id)->findOrFail($data['programme_id'])
                : null;

            if ($request) {
                $locked = LearningRequest::query()->lockForUpdate()->findOrFail($request->id);
                if ($locked->status !== 'draft' || $locked->requested_by !== $actor->id || $locked->school_id !== $actor->school_id) {
                    throw new AuthorizationException('Only the requester can edit their own draft.');
                }
                $request = $locked;
            } else {
                $request = new LearningRequest([
                    'school_id' => $actor->school_id,
                    'requested_by' => $actor->id,
                    'requester_type' => $data['requester_type'],
                    'status' => 'draft',
                ]);
            }

            $request->fill([
                'student_record_id' => $studentRecord->id,
                'programme_id' => $programme?->id,
                'pathway_id' => $pathway->id,
                'subject_id' => $subjectId,
                'learning_area' => trim($data['learning_area'] ?? '') ?: null,
                'reason' => trim($data['reason']),
                'learning_needs' => trim($data['learning_needs'] ?? '') ?: null,
                'interests' => trim($data['interests'] ?? '') ?: null,
                'preferred_delivery_methods' => array_values(array_unique($data['preferred_delivery_methods'] ?? [])),
                'recommended_intervention' => trim($data['recommended_intervention'] ?? '') ?: null,
                'suggested_objectives' => trim($data['suggested_objectives'] ?? '') ?: null,
                'confidential_observations' => $data['requester_type'] === 'teacher' ? (trim($data['confidential_observations'] ?? '') ?: null) : null,
                'additional_comments' => trim($data['additional_comments'] ?? '') ?: null,
                'assigned_coordinator_id' => $programme?->coordinators()->value('users.id'),
                'requires_parent_consent' => $programme?->requires_parent_consent ?? true,
                'requires_coordinator_approval' => $programme?->requires_coordinator_approval ?? true,
                'requires_admin_approval' => $programme?->requires_admin_approval ?? false,
                'requires_financial_clearance' => $programme?->requires_financial_clearance ?? false,
                'quoted_fee' => $programme?->pricing_type === 'free' ? null : $programme?->price,
                'currency' => $programme?->currency ?? 'NGN',
                'financial_status' => $programme?->requires_financial_clearance ? 'pending' : 'not_required',
            ])->save();

            if ($request->wasRecentlyCreated) {
                $this->history($request, null, 'draft', $actor, 'Request draft created.', true);
            }

            app(AuditTrail::class)->record(
                (int) $actor->school_id,
                'personalised_learning',
                $request->wasRecentlyCreated ? 'pl.request_draft_created' : 'pl.request_draft_updated',
                $request->wasRecentlyCreated ? 'Created a personalised learning request draft.' : 'Updated a personalised learning request draft.',
                $request,
                metadata: ['student_record_id' => $request->student_record_id, 'requester_type' => $request->requester_type],
                actor: $actor,
                subjectLabel: 'Learning request #'.$request->id,
            );

            return $request->fresh();
        });
    }

    public function submit(User $actor, LearningRequest $request): LearningRequest
    {
        return DB::transaction(function () use ($actor, $request): LearningRequest {
            $request = LearningRequest::query()->lockForUpdate()->findOrFail($request->id);
            $this->ensureSameSchool($actor, $request);
            if ($request->requested_by !== $actor->id || $request->status !== 'draft') {
                throw new AuthorizationException('Only the requester can submit this draft.');
            }
            $request->submitted_at = now();
            $request->save();
            $this->transition($request, 'submitted', $actor, 'Request submitted for school review.', true);

            return $request->fresh();
        });
    }

    public function beginReview(User $actor, LearningRequest $request): LearningRequest
    {
        return DB::transaction(function () use ($actor, $request): LearningRequest {
            $request = LearningRequest::query()->lockForUpdate()->findOrFail($request->id);
            $this->ensureSameSchool($actor, $request);
            if (! in_array($request->status, ['submitted', 'assessment_required'], true)) {
                throw ValidationException::withMessages(['workflow' => 'This request is not waiting for review.']);
            }
            $request->update(['current_reviewer_id' => $actor->id, 'review_started_at' => $request->review_started_at ?? now()]);
            $this->transition($request, 'under_review', $actor, 'School review started.', true);

            return $request->fresh();
        });
    }

    public function addReview(User $actor, LearningRequest $request, array $data): LearningRequest
    {
        return DB::transaction(function () use ($actor, $request, $data): LearningRequest {
            $request = LearningRequest::query()->lockForUpdate()->findOrFail($request->id);
            $this->ensureSameSchool($actor, $request);
            if (! in_array($request->status, ['under_review', 'assessment_required'], true)) {
                throw ValidationException::withMessages(['workflow' => 'This request cannot be reviewed in its current status.']);
            }
            $request->reviews()->create([
                'reviewer_id' => $actor->id,
                'recommendation' => $data['recommendation'],
                'comments' => trim($data['comments'] ?? '') ?: null,
                'confidential_notes' => trim($data['confidential_notes'] ?? '') ?: null,
                'proposed_plan_summary' => trim($data['proposed_plan_summary'] ?? '') ?: null,
                'next_action_on' => $data['next_action_on'] ?? null,
            ]);
            $request->update([
                'current_reviewer_id' => $actor->id,
                'school_feedback' => trim($data['comments'] ?? '') ?: $request->school_feedback,
                'proposed_plan_summary' => trim($data['proposed_plan_summary'] ?? '') ?: $request->proposed_plan_summary,
            ]);

            if ($data['recommendation'] === 'assessment_required') {
                $this->transition($request, 'assessment_required', $actor, $data['comments'] ?: 'A baseline assessment is required.', true);
            } elseif ($data['recommendation'] === 'request_consent') {
                $this->transition($request, 'awaiting_parent_consent', $actor, $data['comments'] ?: 'Parent consent is required.', true);
            } elseif ($data['recommendation'] === 'proceed_to_approval') {
                $this->advance($request, $actor, $data['comments'] ?: 'Review completed.');
            }

            return $request->fresh();
        });
    }

    public function recordConsent(User $parent, LearningRequest $request, string $decision, string $statement): LearningRequest
    {
        return DB::transaction(function () use ($parent, $request, $decision, $statement): LearningRequest {
            $request = LearningRequest::query()->lockForUpdate()->with('studentRecord')->findOrFail($request->id);
            $this->ensureSameSchool($parent, $request);
            if ($request->status !== 'awaiting_parent_consent') {
                throw ValidationException::withMessages(['workflow' => 'This request is not waiting for parent consent.']);
            }
            $linkExists = ParentRecord::query()->active()->where('user_id', $parent->id)
                ->where('student_id', $request->studentRecord?->user_id)->whereNotNull('verified_at')->exists();
            if (! $linkExists || $parent->school_id !== $request->school_id) {
                throw new AuthorizationException('You are not an authorised guardian for this student.');
            }
            if (! in_array($decision, ['granted', 'declined'], true)) {
                throw ValidationException::withMessages(['consentDecision' => 'Select a valid consent decision.']);
            }
            $version = ((int) $request->consents()->where('parent_id', $parent->id)->max('version')) + 1;
            $request->consents()->create([
                'student_record_id' => $request->student_record_id,
                'parent_id' => $parent->id,
                'version' => $version,
                'decision' => $decision,
                'statement' => trim($statement),
                'terms_version' => '1.0',
                'decided_at' => now(),
                'ip_address' => request()?->ip(),
                'user_agent' => str((string) request()?->userAgent())->limit(1000, ''),
            ]);

            if ($decision === 'declined') {
                $request->update(['rejection_reason' => 'Parent consent was declined.', 'decided_at' => now(), 'closed_at' => now()]);
                $this->transition($request, 'rejected', $parent, 'Parent consent was declined.', true);
            } else {
                $this->advance($request, $parent, 'Parent consent was granted.');
            }

            app(AuditTrail::class)->record(
                (int) $request->school_id,
                'personalised_learning',
                'pl.parent_consent_recorded',
                'A guardian recorded a personalised learning consent decision.',
                $request,
                metadata: ['student_record_id' => $request->student_record_id, 'decision' => $decision, 'version' => $version],
                actor: $parent,
                subjectLabel: 'Learning request #'.$request->id,
            );

            return $request->fresh();
        });
    }

    public function recordApproval(User $actor, LearningRequest $request, string $stage, string $decision, ?string $comments): LearningRequest
    {
        return DB::transaction(function () use ($actor, $request, $stage, $decision, $comments): LearningRequest {
            if (! in_array($stage, ['coordinator', 'administrator'], true) || ! in_array($decision, ['approved', 'rejected', 'escalated'], true)) {
                throw ValidationException::withMessages(['approval' => 'Invalid approval decision.']);
            }
            $request = LearningRequest::query()->lockForUpdate()->findOrFail($request->id);
            $this->ensureSameSchool($actor, $request);
            if ($request->status !== 'awaiting_approval') {
                throw ValidationException::withMessages(['workflow' => 'This request is not waiting for approval.']);
            }
            $required = $stage === 'coordinator' ? $request->requires_coordinator_approval : $request->requires_admin_approval;
            if (! $required) {
                throw ValidationException::withMessages(['approval' => ucfirst($stage).' approval is not required for this request.']);
            }
            if ($decision === 'approved' && $request->hasApproval($stage)) {
                throw ValidationException::withMessages(['approval' => ucfirst($stage).' approval has already been recorded.']);
            }
            RequestApproval::query()->create([
                'learning_request_id' => $request->id,
                'stage' => $stage,
                'decision' => $decision,
                'decided_by' => $actor->id,
                'comments' => trim($comments ?? '') ?: null,
                'decided_at' => now(),
            ]);

            if ($decision === 'rejected') {
                $request->update(['rejection_reason' => trim($comments ?? '') ?: ucfirst($stage).' approval was declined.', 'decided_at' => now(), 'closed_at' => now()]);
                $this->transition($request, 'rejected', $actor, $request->rejection_reason, true);
            } elseif ($decision === 'escalated') {
                $request->update(['requires_coordinator_approval' => false, 'requires_admin_approval' => true]);
                $this->history($request, $request->status, $request->status, $actor, $comments ?: 'Request escalated for administrator review.', true);
            } else {
                $this->advance($request, $actor, ucfirst($stage).' approval recorded.');
            }

            return $request->fresh();
        });
    }

    public function markFinancialClearance(User $actor, LearningRequest $request, string $status, ?string $comment): LearningRequest
    {
        return DB::transaction(function () use ($actor, $request, $status, $comment): LearningRequest {
            if (! in_array($status, ['cleared', 'waived', 'sponsored'], true)) {
                throw ValidationException::withMessages(['financialStatus' => 'Invalid financial clearance status.']);
            }
            $request = LearningRequest::query()->lockForUpdate()->findOrFail($request->id);
            $this->ensureSameSchool($actor, $request);
            if ($request->status !== 'awaiting_approval' || ! $request->requires_financial_clearance) {
                throw ValidationException::withMessages(['workflow' => 'This request is not waiting for financial clearance.']);
            }
            $request->update(['financial_status' => $status]);
            $this->history($request, $request->status, $request->status, $actor, $comment ?: 'Financial requirement marked '.$status.'.', true);
            $this->advance($request, $actor, 'Financial requirement marked '.$status.'.');

            return $request->fresh();
        });
    }

    public function activate(User $actor, LearningRequest $request): LearningRequest
    {
        return DB::transaction(function () use ($actor, $request): LearningRequest {
            $request = LearningRequest::query()->lockForUpdate()->findOrFail($request->id);
            $this->ensureSameSchool($actor, $request);
            if ($request->status !== 'approved' || ! $request->enrolment) {
                throw ValidationException::withMessages(['workflow' => 'Only an approved enrolment can be activated.']);
            }
            if ($request->requires_financial_clearance && ! in_array($request->financial_status, ['cleared', 'waived', 'sponsored'], true)) {
                throw ValidationException::withMessages(['workflow' => 'Payment or an approved financial-support decision is required before activation.']);
            }
            $request->enrolment()->update(['status' => 'active', 'activated_at' => now()]);
            $request->update(['activated_at' => now()]);
            $this->transition($request, 'active', $actor, 'Personalised learning enrolment activated.', true);

            return $request->fresh();
        });
    }

    public function withdraw(User $actor, LearningRequest $request): LearningRequest
    {
        return DB::transaction(function () use ($actor, $request): LearningRequest {
            $request = LearningRequest::query()->lockForUpdate()->findOrFail($request->id);
            $this->ensureSameSchool($actor, $request);
            if ($request->requested_by !== $actor->id || ! in_array($request->status, ['draft', 'submitted', 'awaiting_parent_consent', 'awaiting_approval'], true)) {
                throw new AuthorizationException('This request cannot be withdrawn by this account.');
            }
            $request->update(['closed_at' => now()]);
            $this->transition($request, 'withdrawn', $actor, 'Request withdrawn by the requester.', true);

            return $request->fresh();
        });
    }

    public function reject(User $actor, LearningRequest $request, string $reason): LearningRequest
    {
        return DB::transaction(function () use ($actor, $request, $reason): LearningRequest {
            $request = LearningRequest::query()->lockForUpdate()->findOrFail($request->id);
            $this->ensureSameSchool($actor, $request);
            if (! in_array($request->status, ['submitted', 'under_review', 'assessment_required', 'awaiting_parent_consent', 'awaiting_approval'], true)) {
                throw ValidationException::withMessages(['workflow' => 'This request can no longer be rejected.']);
            }
            $request->update(['rejection_reason' => trim($reason), 'decided_at' => now(), 'closed_at' => now()]);
            $this->transition($request, 'rejected', $actor, trim($reason), true);

            return $request->fresh();
        });
    }

    private function advance(LearningRequest $request, User $actor, string $comment): void
    {
        if ($request->requires_parent_consent && ! $request->hasGrantedConsent()) {
            $this->transition($request, 'awaiting_parent_consent', $actor, $comment, true);

            return;
        }
        if (($request->requires_coordinator_approval && ! $request->hasApproval('coordinator'))
            || ($request->requires_admin_approval && ! $request->hasApproval('administrator'))
            || ($request->requires_financial_clearance && ! in_array($request->financial_status, ['cleared', 'waived', 'sponsored'], true))) {
            $this->transition($request, 'awaiting_approval', $actor, $comment, true);

            return;
        }

        if ($request->status !== 'approved') {
            $request->update(['decided_at' => now()]);
            $this->transition($request, 'approved', $actor, $comment, true);
        }
        Enrolment::query()->firstOrCreate(
            ['learning_request_id' => $request->id],
            [
                'school_id' => $request->school_id,
                'student_record_id' => $request->student_record_id,
                'programme_id' => $request->programme_id,
                'pathway_id' => $request->pathway_id,
                'status' => 'approved',
                'approval_snapshot' => [
                    'parent_consent' => $request->hasGrantedConsent(),
                    'coordinator_approval' => $request->hasApproval('coordinator'),
                    'administrator_approval' => $request->hasApproval('administrator'),
                    'financial_status' => $request->financial_status,
                    'quoted_fee' => $request->quoted_fee,
                    'currency' => $request->currency,
                ],
                'created_by' => $actor->id,
                'enrolled_at' => now(),
            ],
        );
    }

    private function transition(LearningRequest $request, string $toStatus, User $actor, ?string $comment, bool $parentVisible): void
    {
        $fromStatus = $request->status;
        if ($fromStatus === $toStatus) {
            return;
        }
        if (! in_array($toStatus, self::ALLOWED_TRANSITIONS[$fromStatus] ?? [], true)) {
            throw ValidationException::withMessages(['workflow' => "Cannot move this request from {$fromStatus} to {$toStatus}."]);
        }
        $request->update(['status' => $toStatus]);
        $this->history($request, $fromStatus, $toStatus, $actor, $comment, $parentVisible);
        app(AuditTrail::class)->record(
            (int) $request->school_id,
            'personalised_learning',
            'pl.request_status_changed',
            'Changed a personalised learning request status.',
            $request,
            ['status' => $fromStatus],
            ['status' => $toStatus],
            ['student_record_id' => $request->student_record_id],
            $actor,
            'Learning request #'.$request->id,
        );
    }

    private function history(LearningRequest $request, ?string $fromStatus, string $toStatus, User $actor, ?string $comment, bool $parentVisible): void
    {
        $request->histories()->create([
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'changed_by' => $actor->id,
            'comment' => trim($comment ?? '') ?: null,
            'is_parent_visible' => $parentVisible,
            'occurred_at' => now(),
        ]);
    }

    private function ensureSameSchool(User $actor, LearningRequest $request): void
    {
        if (! $actor->school_id || (int) $actor->school_id !== (int) $request->school_id) {
            throw new AuthorizationException('This request belongs to another school.');
        }
    }
}
