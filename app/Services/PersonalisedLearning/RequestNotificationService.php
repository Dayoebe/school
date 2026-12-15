<?php

namespace App\Services\PersonalisedLearning;

use App\Mail\PersonalisedLearningRequestMail;
use App\Models\ParentRecord;
use App\Models\PersonalisedLearning\LearningRequest;
use App\Models\PersonalisedLearning\RequestNotificationDelivery;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

class RequestNotificationService
{
    public function sendStatusUpdate(LearningRequest $request, string $event = 'status_changed'): array
    {
        $request->loadMissing(['studentRecord.user', 'programme.coordinators', 'pathway']);
        $recipients = collect();
        $student = $request->studentRecord?->user;
        if ($student) {
            $recipients->push($student);
        }
        $parentIds = ParentRecord::query()->active()->where('student_id', $student?->id ?? 0)
            ->whereNotNull('verified_at')->pluck('user_id');
        $recipients = $recipients->merge(User::query()->whereIn('id', $parentIds)->get());
        if ($request->requester) {
            $recipients->push($request->requester);
        }

        if ($request->status === 'submitted') {
            $staff = User::query()->where('school_id', $request->school_id)->where('locked', false)
                ->permission('review personalised learning requests')->get();
            $recipients = $recipients->merge($staff)->merge($request->programme?->coordinators ?? collect());
        }

        $sent = 0;
        $failed = 0;
        $historyId = $request->histories()->latest('occurred_at')->value('id') ?? 0;
        foreach ($recipients->filter(fn (User $user) => $user->school_id === $request->school_id && ! $user->locked && filled($user->email))->unique('id') as $recipient) {
            $key = "pl-request:{$request->id}:history:{$historyId}:event:{$event}:recipient:{$recipient->id}";
            $delivery = RequestNotificationDelivery::query()->firstOrCreate(
                ['deduplication_key' => $key],
                [
                    'learning_request_id' => $request->id,
                    'recipient_id' => $recipient->id,
                    'event' => $event,
                    'channel' => 'email',
                    'status' => 'pending',
                ],
            );
            if (! $delivery->wasRecentlyCreated) {
                continue;
            }
            try {
                Mail::to($recipient->email)->queue(new PersonalisedLearningRequestMail($request, $recipient, $event));
                $delivery->update(['status' => 'queued', 'sent_at' => now()]);
                $sent++;
            } catch (\Throwable $exception) {
                report($exception);
                $delivery->update(['status' => 'failed', 'failure_message' => str($exception->getMessage())->limit(2000, '')]);
                $failed++;
            }
        }

        return compact('sent', 'failed');
    }
}
