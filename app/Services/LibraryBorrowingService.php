<?php

namespace App\Services;

use App\Models\LibraryBorrowingSetting;
use App\Models\SchoolResource;
use App\Models\SchoolResourceLoan;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LibraryBorrowingService
{
    public function __construct(
        private readonly AuditTrail $audit,
        private readonly LibraryLoanNotificationService $notifications,
    ) {}

    public function request(SchoolResource $book, User $student): SchoolResourceLoan
    {
        $this->assertSameSchool($book, $student);
        $settings = LibraryBorrowingSetting::forSchool((int) $book->school_id);

        if (! $student->hasRole('student') || ! $student->studentRecord) {
            throw ValidationException::withMessages(['book' => 'Only an enrolled student can request a library book.']);
        }
        if (! $settings->student_requests_enabled) {
            throw ValidationException::withMessages(['book' => 'Student borrowing requests are currently disabled.']);
        }

        $loan = DB::transaction(function () use ($book, $student, $settings): SchoolResourceLoan {
            $lockedBook = SchoolResource::query()->lockForUpdate()->findOrFail($book->id);
            $this->assertBookCanCirculate($lockedBook);
            $this->assertWithinLimit($student, $settings, 1);

            $duplicate = SchoolResourceLoan::query()
                ->where('school_resource_id', $lockedBook->id)
                ->where('borrower_id', $student->id)
                ->whereIn('status', [SchoolResourceLoan::PENDING, SchoolResourceLoan::APPROVED, SchoolResourceLoan::BORROWED])
                ->exists();
            if ($duplicate) {
                throw ValidationException::withMessages(['book' => 'You already have an active request or loan for this book.']);
            }

            $loan = $lockedBook->loans()->create([
                'borrower_id' => $student->id,
                'quantity' => 1,
                'status' => $settings->requests_require_approval ? SchoolResourceLoan::PENDING : SchoolResourceLoan::APPROVED,
                'requested_at' => now(),
                'approved_at' => $settings->requests_require_approval ? null : now(),
            ]);

            if (! $settings->requests_require_approval) {
                $this->issueLocked($lockedBook, $loan, $student, now(), now()->addDays($settings->default_loan_days));
            }

            return $loan->fresh(['resource', 'borrower']);
        }, 3);

        $this->audit->record((int) $book->school_id, 'library', 'library.requested', 'A student requested a library book.', $loan, metadata: ['book_id' => $book->id], actor: $student, subjectLabel: $book->name);
        $loan->status === SchoolResourceLoan::BORROWED
            ? $this->notifications->notifyBorrower($loan, 'issued')
            : $this->notifications->notifyStaffOfRequest($loan);

        return $loan;
    }

    public function approve(SchoolResourceLoan $loan, User $actor): SchoolResourceLoan
    {
        $this->assertStaffAccess($loan, $actor);
        $updated = DB::transaction(function () use ($loan, $actor): SchoolResourceLoan {
            $locked = SchoolResourceLoan::query()->lockForUpdate()->findOrFail($loan->id);
            if ($locked->status !== SchoolResourceLoan::PENDING) {
                throw ValidationException::withMessages(['loan' => 'Only a pending request can be approved.']);
            }
            $locked->update(['status' => SchoolResourceLoan::APPROVED, 'approved_at' => now(), 'approved_by' => $actor->id]);

            return $locked->fresh(['resource', 'borrower']);
        }, 3);

        $this->audit->record((int) $updated->resource->school_id, 'library', 'library.approved', 'A library borrowing request was approved.', $updated, actor: $actor, subjectLabel: $updated->resource->name);
        $this->notifications->notifyBorrower($updated, 'approved');

        return $updated;
    }

    public function reject(SchoolResourceLoan $loan, User $actor, string $reason): SchoolResourceLoan
    {
        $this->assertStaffAccess($loan, $actor);
        $updated = DB::transaction(function () use ($loan, $actor, $reason): SchoolResourceLoan {
            $locked = SchoolResourceLoan::query()->lockForUpdate()->findOrFail($loan->id);
            if (! in_array($locked->status, [SchoolResourceLoan::PENDING, SchoolResourceLoan::APPROVED], true)) {
                throw ValidationException::withMessages(['loan' => 'This request can no longer be rejected.']);
            }
            $locked->update([
                'status' => SchoolResourceLoan::REJECTED,
                'rejected_at' => now(),
                'rejected_by' => $actor->id,
                'rejection_reason' => trim($reason),
            ]);

            return $locked->fresh(['resource', 'borrower']);
        }, 3);

        $this->audit->record((int) $updated->resource->school_id, 'library', 'library.rejected', 'A library borrowing request was rejected.', $updated, metadata: ['reason' => trim($reason)], actor: $actor, subjectLabel: $updated->resource->name);
        $this->notifications->notifyBorrower($updated, 'rejected');

        return $updated;
    }

    public function issue(
        SchoolResource $book,
        User $student,
        User $actor,
        CarbonInterface $issuedAt,
        CarbonInterface $dueAt,
        int $quantity = 1,
        ?SchoolResourceLoan $approvedLoan = null,
    ): SchoolResourceLoan {
        $this->assertSameSchool($book, $student);
        abort_unless($actor->can('manage school resources') && (int) $actor->school_id === (int) $book->school_id, 403);
        if ($dueAt->lt($issuedAt)) {
            throw ValidationException::withMessages(['dueAt' => 'The return date must be on or after the borrowing date.']);
        }

        $settings = LibraryBorrowingSetting::forSchool((int) $book->school_id);
        $issued = DB::transaction(function () use ($book, $student, $actor, $issuedAt, $dueAt, $quantity, $approvedLoan, $settings): SchoolResourceLoan {
            $lockedBook = SchoolResource::query()->lockForUpdate()->findOrFail($book->id);
            $this->assertBookCanCirculate($lockedBook);
            $this->assertWithinLimit($student, $settings, $quantity, $approvedLoan?->id);

            $duplicate = SchoolResourceLoan::query()
                ->outstanding()
                ->where('school_resource_id', $lockedBook->id)
                ->where('borrower_id', $student->id)
                ->when($approvedLoan, fn ($query) => $query->where('id', '!=', $approvedLoan->id))
                ->exists();
            if ($duplicate) {
                throw ValidationException::withMessages(['borrowerId' => 'This student already has an outstanding copy of this book.']);
            }

            if ($approvedLoan) {
                $loan = SchoolResourceLoan::query()->lockForUpdate()->findOrFail($approvedLoan->id);
                if ($loan->status !== SchoolResourceLoan::APPROVED || (int) $loan->borrower_id !== (int) $student->id || (int) $loan->school_resource_id !== (int) $lockedBook->id) {
                    throw ValidationException::withMessages(['loan' => 'The approved request no longer matches this issue.']);
                }
                $loan->quantity = $quantity;
            } else {
                $loan = new SchoolResourceLoan(['borrower_id' => $student->id, 'quantity' => $quantity]);
                $loan->resource()->associate($lockedBook);
            }

            $this->issueLocked($lockedBook, $loan, $actor, $issuedAt, $dueAt);

            return $loan->fresh(['resource', 'borrower']);
        }, 3);

        $this->audit->record((int) $book->school_id, 'library', 'library.issued', 'A library book was issued.', $issued, metadata: ['quantity' => $quantity, 'due_at' => $dueAt->toIso8601String()], actor: $actor, subjectLabel: $book->name);
        $this->notifications->notifyBorrower($issued, 'issued');

        return $issued;
    }

    public function return(SchoolResourceLoan $loan, User $actor, string $condition, ?string $notes = null): SchoolResourceLoan
    {
        $this->assertStaffAccess($loan, $actor);
        if (! in_array($condition, ['good', 'fair', 'damaged', 'lost'], true)) {
            throw ValidationException::withMessages(['returnCondition' => 'Select a valid return condition.']);
        }

        $resourceId = (int) $loan->school_resource_id;
        $returned = DB::transaction(function () use ($loan, $actor, $condition, $notes, $resourceId): SchoolResourceLoan {
            $book = SchoolResource::query()->withTrashed()->lockForUpdate()->findOrFail($resourceId);
            $locked = SchoolResourceLoan::query()->lockForUpdate()->findOrFail($loan->id);
            if ($locked->status !== SchoolResourceLoan::BORROWED || $locked->returned_at) {
                throw ValidationException::withMessages(['loan' => 'This loan has already been returned or was never issued.']);
            }

            $locked->update([
                'status' => SchoolResourceLoan::RETURNED,
                'returned_at' => now(),
                'received_by' => $actor->id,
                'condition_on_return' => $condition,
                'notes' => trim((string) $notes) ?: $locked->notes,
            ]);

            if (in_array($condition, ['good', 'fair'], true)) {
                $book->available_quantity = min($book->quantity, $book->available_quantity + $locked->quantity);
                $book->save();
            }

            return $locked->fresh(['resource' => fn ($query) => $query->withTrashed(), 'borrower']);
        }, 3);

        $this->audit->record((int) $returned->resource->school_id, 'library', 'library.returned', 'A library return was recorded.', $returned, metadata: ['condition' => $condition, 'inventory_restored' => in_array($condition, ['good', 'fair'], true)], actor: $actor, subjectLabel: $returned->resource->name);
        $this->notifications->notifyBorrower($returned, 'returned');

        return $returned;
    }

    private function issueLocked(SchoolResource $book, SchoolResourceLoan $loan, User $actor, CarbonInterface $issuedAt, CarbonInterface $dueAt): void
    {
        if ($loan->quantity < 1 || $book->available_quantity < $loan->quantity) {
            throw ValidationException::withMessages(['quantity' => 'The requested number of copies is not available.']);
        }
        if ($loan->exists && $loan->status === SchoolResourceLoan::BORROWED) {
            throw ValidationException::withMessages(['loan' => 'This book has already been issued.']);
        }

        $loan->fill([
            'status' => SchoolResourceLoan::BORROWED,
            'issued_at' => $issuedAt,
            'due_at' => $dueAt,
            'issued_by' => $actor->id,
        ])->save();
        $book->decrement('available_quantity', $loan->quantity);
    }

    private function assertWithinLimit(User $student, LibraryBorrowingSetting $settings, int $quantity, ?int $exceptLoanId = null): void
    {
        $active = SchoolResourceLoan::query()->outstanding()
            ->where('borrower_id', $student->id)
            ->when($exceptLoanId, fn ($query) => $query->where('id', '!=', $exceptLoanId))
            ->sum('quantity');
        if ($active + $quantity > $settings->maximum_active_books) {
            throw ValidationException::withMessages(['borrowerId' => "This student may have at most {$settings->maximum_active_books} books at once."]);
        }
    }

    private function assertBookCanCirculate(SchoolResource $book): void
    {
        if ($book->type !== 'library' || $book->archived_at || in_array($book->condition, ['damaged', 'retired'], true)) {
            throw ValidationException::withMessages(['book' => 'This book is not available for circulation.']);
        }
        if ($book->available_quantity < 1) {
            throw ValidationException::withMessages(['book' => 'No copy of this book is currently available.']);
        }
    }

    private function assertSameSchool(SchoolResource $book, User $student): void
    {
        abort_unless((int) $book->school_id === (int) $student->school_id, 404);
    }

    private function assertStaffAccess(SchoolResourceLoan $loan, User $actor): void
    {
        $loan->loadMissing('resource');
        abort_unless($actor->can('manage school resources') && (int) $actor->school_id === (int) $loan->resource->school_id, 403);
    }
}
