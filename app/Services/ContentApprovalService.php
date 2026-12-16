<?php

namespace App\Services;

use App\Models\ContentReview;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ContentApprovalService
{
    public function submit(Model $subject, User $submitter, string $workflow, array $snapshot = []): ContentReview
    {
        $schoolId = (int) $subject->getAttribute('school_id');
        $this->assertSameSchool($schoolId, $submitter);

        return DB::transaction(function () use ($subject, $submitter, $workflow, $snapshot, $schoolId): ContentReview {
            $reviews = ContentReview::query()->forSchool($schoolId)
                ->where('subject_type', $subject->getMorphClass())->where('subject_id', $subject->getKey())
                ->where('workflow', $workflow)->lockForUpdate();
            if ($pending = (clone $reviews)->pending()->latest('id')->first()) {
                return $pending;
            }

            $review = ContentReview::query()->create([
                'school_id' => $schoolId, 'subject_type' => $subject->getMorphClass(), 'subject_id' => $subject->getKey(),
                'workflow' => $workflow, 'status' => 'pending',
                'submission_version' => ((int) (clone $reviews)->max('submission_version')) + 1,
                'submitted_by' => $submitter->id, 'submitted_at' => now(), 'snapshot' => $snapshot ?: null,
            ]);
            if ($subject->isFillable('review_status')) {
                $subject->update(['review_status' => 'pending']);
            }

            return $review;
        });
    }

    public function decide(ContentReview $review, User $reviewer, string $status, ?string $note = null): ContentReview
    {
        $this->assertSameSchool((int) $review->school_id, $reviewer);
        if (! $reviewer->can('moderate community content')) {
            throw ValidationException::withMessages(['review' => 'You are not authorised to moderate community content.']);
        }
        if ((int) $review->submitted_by === (int) $reviewer->id) {
            throw ValidationException::withMessages(['review' => 'A different authorised user must review this submission.']);
        }
        if (! in_array($status, ['approved', 'rejected', 'changes_requested'], true)) {
            throw ValidationException::withMessages(['review' => 'Select a valid review decision.']);
        }
        if ($status !== 'approved' && blank($note)) {
            throw ValidationException::withMessages(['review' => 'A decision note is required when content is not approved.']);
        }

        return DB::transaction(function () use ($review, $reviewer, $status, $note): ContentReview {
            $locked = ContentReview::query()->lockForUpdate()->findOrFail($review->id);
            if ($locked->status !== 'pending') {
                throw ValidationException::withMessages(['review' => 'This submission has already been reviewed.']);
            }
            $locked->update([
                'status' => $status, 'decided_by' => $reviewer->id, 'decided_at' => now(),
                'decision_note' => filled($note) ? trim((string) $note) : null,
            ]);
            $subject = $locked->subject;
            if ($subject && $subject->isFillable('review_status')) {
                $subject->update(['review_status' => $status]);
            }

            return $locked->fresh();
        });
    }

    private function assertSameSchool(int $schoolId, User $user): void
    {
        if ($schoolId <= 0 || $schoolId !== (int) $user->school_id) {
            throw ValidationException::withMessages(['review' => 'Content review must stay within the current school.']);
        }
    }
}
