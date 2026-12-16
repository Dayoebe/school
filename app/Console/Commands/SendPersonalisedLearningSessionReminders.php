<?php

namespace App\Console\Commands;

use App\Models\PersonalisedLearning\LearningSession;
use App\Services\PersonalisedLearning\SessionNotificationService;
use Illuminate\Console\Command;

class SendPersonalisedLearningSessionReminders extends Command
{
    protected $signature = 'personalised-learning:send-session-reminders {--hours=24 : Reminder window in hours}';

    protected $description = 'Send deduplicated reminders for upcoming personalised learning sessions';

    public function handle(SessionNotificationService $notifications): int
    {
        $hours = max(1, (int) $this->option('hours'));
        $sent = 0;
        $failed = 0;
        LearningSession::query()->withoutGlobalScopes()->where('status', 'scheduled')
            ->whereBetween('starts_at', [now(), now()->addHours($hours)])
            ->chunkById(50, function ($sessions) use ($notifications, &$sent, &$failed): void {
                foreach ($sessions as $session) {
                    $result = $notifications->sendReminder($session);
                    $sent += $result['sent'];
                    $failed += $result['failed'];
                }
            });
        $this->info("Personalised learning session reminders: {$sent} sent, {$failed} failed.");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
