<?php

namespace App\Services;

use App\Models\LibraryLoanNotification;
use App\Models\SchoolResourceLoan;
use App\Models\User;

class LibraryLoanNotificationService
{
    public function notifyBorrower(SchoolResourceLoan $loan, string $event): void
    {
        $loan->loadMissing(['resource', 'borrower']);
        $copy = match ($event) {
            'approved' => ['Borrowing request approved', "Your request for {$loan->resource->name} was approved and is ready to be issued."],
            'rejected' => ['Borrowing request declined', "Your request for {$loan->resource->name} was not approved."],
            'issued' => ['Book issued', "{$loan->resource->name} has been issued to you. Return it by ".($loan->due_at?->format('j M Y') ?? 'the agreed date').'.'],
            'due_soon' => ['Library return due soon', "{$loan->resource->name} is due on ".($loan->due_at?->format('j M Y') ?? 'the agreed date').'.'],
            'overdue' => ['Library book overdue', "{$loan->resource->name} is overdue. Please return it to the library."],
            'returned' => ['Return recorded', "The return of {$loan->resource->name} was recorded successfully."],
            default => ['Library update', "There is an update for {$loan->resource->name}."],
        };

        $this->create($loan, $loan->borrower, $event, $copy[0], $copy[1]);
    }

    public function notifyStaffOfRequest(SchoolResourceLoan $loan): void
    {
        $loan->loadMissing(['resource', 'borrower']);
        User::query()
            ->where('school_id', $loan->resource->school_id)
            ->where('locked', false)
            ->permission('manage school resources')
            ->each(fn (User $recipient) => $this->create(
                $loan,
                $recipient,
                'new_request',
                'New library request',
                "{$loan->borrower->name} requested {$loan->resource->name}."
            ));
    }

    private function create(SchoolResourceLoan $loan, User $recipient, string $event, string $title, string $message): void
    {
        LibraryLoanNotification::query()->firstOrCreate(
            ['deduplication_key' => implode(':', ['library', $loan->id, $event, $recipient->id])],
            [
                'school_resource_loan_id' => $loan->id,
                'recipient_id' => $recipient->id,
                'event' => $event,
                'title' => $title,
                'message' => $message,
            ]
        );
    }
}
