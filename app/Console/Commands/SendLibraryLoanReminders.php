<?php

namespace App\Console\Commands;

use App\Models\LibraryBorrowingSetting;
use App\Models\SchoolResourceLoan;
use App\Services\LibraryLoanNotificationService;
use Illuminate\Console\Command;

class SendLibraryLoanReminders extends Command
{
    protected $signature = 'library:send-loan-reminders {--days=2 : Days before the due date for the approaching-deadline alert}';

    protected $description = 'Create deduplicated due-soon and overdue library loan notifications';

    public function handle(LibraryLoanNotificationService $notifications): int
    {
        $days = max(0, (int) $this->option('days'));
        $sent = 0;

        LibraryBorrowingSetting::query()->where('overdue_notifications_enabled', true)->pluck('school_id')->each(function ($schoolId) use ($notifications, $days, &$sent): void {
            SchoolResourceLoan::query()
                ->outstanding()
                ->whereHas('resource', fn ($query) => $query->withTrashed()->where('school_id', $schoolId)->where('type', 'library'))
                ->whereNotNull('due_at')
                ->where('due_at', '<=', now()->addDays($days)->endOfDay())
                ->with(['resource' => fn ($query) => $query->withTrashed(), 'borrower'])
                ->chunkById(100, function ($loans) use ($notifications, &$sent): void {
                    foreach ($loans as $loan) {
                        $notifications->notifyBorrower($loan, $loan->due_at->isPast() ? 'overdue' : 'due_soon');
                        $sent++;
                    }
                });
        });

        $this->info("Processed {$sent} library reminder candidate(s); duplicate alerts were skipped.");

        return self::SUCCESS;
    }
}
