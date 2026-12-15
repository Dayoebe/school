<?php

namespace App\Services\PersonalisedLearning;

use App\Mail\PersonalisedLearningSessionReminderMail;
use App\Models\ParentRecord;
use App\Models\PersonalisedLearning\LearningSession;
use App\Models\PersonalisedLearning\SessionNotificationDelivery;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

class SessionNotificationService
{
    public function sendReminder(LearningSession $session): array
    {
        $session->loadMissing(['course', 'tutor.user', 'learningPlan.studentRecord.user', 'group.members.studentRecord.user']);
        $recipients = collect([$session->tutor?->user]);
        $studentRecords = $session->learning_plan_id
            ? collect([$session->learningPlan?->studentRecord])->filter()
            : $session->group?->members->where('status', 'active')->pluck('studentRecord')->filter();
        foreach ($studentRecords as $studentRecord) {
            $recipients->push($studentRecord->user);
            $recipients = $recipients->merge(ParentRecord::query()->active()
                ->where('student_id', $studentRecord->user_id)->whereNotNull('verified_at')
                ->with('guardian')->get()->pluck('guardian'));
        }

        $sent = 0;
        $failed = 0;
        foreach ($recipients->filter(fn (?User $recipient) => $recipient && ! $recipient->locked && (int) $recipient->school_id === (int) $session->school_id && filled($recipient->email))->unique('id') as $recipient) {
            $key = "pl-session:{$session->id}:reminder:recipient:{$recipient->id}";
            $delivery = SessionNotificationDelivery::query()->firstOrCreate(
                ['deduplication_key' => $key],
                ['learning_session_id' => $session->id, 'recipient_id' => $recipient->id, 'event' => 'session_reminder', 'sent_at' => now()]
            );
            if (! $delivery->wasRecentlyCreated) {
                continue;
            }
            try {
                Mail::to($recipient->email)->send(new PersonalisedLearningSessionReminderMail($session, $recipient));
                $sent++;
            } catch (\Throwable $exception) {
                $delivery->delete();
                report($exception);
                $failed++;
            }
        }

        return compact('sent', 'failed');
    }
}
