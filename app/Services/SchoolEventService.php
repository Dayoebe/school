<?php

namespace App\Services;

use App\Models\ParentRecord;
use App\Models\SchoolEvent;
use App\Models\SchoolEventResponse;
use App\Models\SchoolEventResponseHistory;
use App\Models\StudentRecord;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SchoolEventService
{
    public function publish(SchoolEvent $event, User $actor): SchoolEvent
    {
        $this->assertManager($event, $actor);
        if ($event->status !== 'draft' || $event->starts_at->isPast()) {
            throw ValidationException::withMessages(['event' => 'Only a future draft event can be published.']);
        }
        if ($event->response_deadline?->isAfter($event->starts_at)) {
            throw ValidationException::withMessages(['event' => 'The response deadline must be before the event starts.']);
        }

        return DB::transaction(function () use ($event, $actor): SchoolEvent {
            $locked = SchoolEvent::query()->lockForUpdate()->findOrFail($event->id);
            if ($locked->status !== 'draft') {
                throw ValidationException::withMessages(['event' => 'This event is no longer a draft.']);
            }
            $locked->update(['status' => 'published', 'published_at' => now(), 'published_by' => $actor->id]);
            $this->syncParticipants($locked);

            return $locked->fresh(['classes']);
        });
    }

    public function syncParticipants(SchoolEvent $event): int
    {
        if ((! $event->requires_rsvp && ! $event->requires_consent && ! $event->requires_emergency_contact)
            || ! array_intersect($event->audiences ?: [], ['all', 'parent', 'student'])) {
            return 0;
        }

        $classIds = $event->classes()->pluck('my_classes.id');
        $recordIds = collect();
        if ($classIds->isEmpty()) {
            $recordIds = StudentRecord::activeStudentRecordIdsForSchoolAcademicYear(
                (int) $event->school_id,
                $event->school?->academic_year_id
            );
        } else {
            foreach ($classIds as $classId) {
                $recordIds = $recordIds->merge(StudentRecord::activeStudentRecordIdsForSchoolAcademicYear(
                    (int) $event->school_id,
                    $event->school?->academic_year_id,
                    (int) $classId
                ));
            }
        }

        $recordIds = $recordIds->unique()->values();
        foreach ($recordIds as $recordId) {
            SchoolEventResponse::query()->firstOrCreate(
                ['school_event_id' => $event->id, 'student_record_id' => $recordId],
                ['participation_status' => 'pending', 'consent_status' => $event->requires_consent ? 'pending' : 'not_required']
            );
        }

        return $recordIds->count();
    }

    public function respond(SchoolEventResponse $response, User $guardian, array $data): SchoolEventResponse
    {
        $response->loadMissing(['event', 'studentRecord.user']);
        $event = $response->event;
        $student = $response->studentRecord->user;
        if ($event->status !== 'published' || $event->starts_at->isPast() || $event->response_deadline?->isPast()) {
            throw ValidationException::withMessages(['response' => 'Responses are closed for this event.']);
        }

        $link = ParentRecord::query()
            ->active()
            ->where('user_id', $guardian->id)
            ->where('student_id', $student->id)
            ->whereNotNull('verified_at')
            ->first();
        if (! $link || (int) $guardian->school_id !== (int) $event->school_id || (int) $student->school_id !== (int) $event->school_id) {
            throw ValidationException::withMessages(['response' => 'You are not authorised to respond for this student.']);
        }
        if ($event->requires_consent && ! $link->can_consent_events) {
            throw ValidationException::withMessages(['consentStatus' => 'This guardian relationship is not authorised to give event consent.']);
        }

        $participation = (string) ($data['participation_status'] ?? '');
        $consent = $event->requires_consent ? (string) ($data['consent_status'] ?? '') : 'not_required';
        if (! in_array($participation, ['attending', 'not_attending'], true)
            || ! in_array($consent, ['not_required', 'granted', 'declined'], true)) {
            throw ValidationException::withMessages(['response' => 'Select a valid participation and consent response.']);
        }
        if ($event->requires_consent && $consent === 'declined') {
            $participation = 'not_attending';
        }
        if ($event->requires_emergency_contact && $participation === 'attending'
            && (blank($data['emergency_contact_name'] ?? null) || blank($data['emergency_contact_phone'] ?? null))) {
            throw ValidationException::withMessages(['emergencyContactName' => 'An emergency contact name and phone number are required.']);
        }

        return DB::transaction(function () use ($response, $event, $guardian, $data, $participation, $consent): SchoolEventResponse {
            $lockedEvent = SchoolEvent::query()->lockForUpdate()->findOrFail($event->id);
            $lockedResponse = SchoolEventResponse::query()->lockForUpdate()->findOrFail($response->id);
            if ($lockedEvent->status !== 'published' || $lockedEvent->starts_at->isPast() || $lockedEvent->response_deadline?->isPast()) {
                throw ValidationException::withMessages(['response' => 'Responses are closed for this event.']);
            }

            $finalParticipation = $participation;
            if ($participation === 'attending' && $lockedEvent->capacity) {
                $attending = SchoolEventResponse::query()
                    ->where('school_event_id', $lockedEvent->id)
                    ->where('participation_status', 'attending')
                    ->whereKeyNot($lockedResponse->id)
                    ->count();
                if ($attending >= $lockedEvent->capacity) {
                    $finalParticipation = 'waitlisted';
                }
            }

            $lockedResponse->update([
                'guardian_id' => $guardian->id,
                'participation_status' => $finalParticipation,
                'consent_status' => $consent,
                'consented_by' => $lockedEvent->requires_consent ? $guardian->id : null,
                'consented_at' => $lockedEvent->requires_consent ? now() : null,
                'emergency_contact_name' => filled($data['emergency_contact_name'] ?? null) ? trim($data['emergency_contact_name']) : null,
                'emergency_contact_phone' => filled($data['emergency_contact_phone'] ?? null) ? trim($data['emergency_contact_phone']) : null,
                'emergency_contact_relationship' => filled($data['emergency_contact_relationship'] ?? null) ? trim($data['emergency_contact_relationship']) : null,
                'guardian_note' => filled($data['guardian_note'] ?? null) ? trim($data['guardian_note']) : null,
                'responded_at' => now(),
            ]);
            $this->recordHistory($lockedResponse, $guardian, 'guardian_response');

            return $lockedResponse->fresh();
        });
    }

    public function cancel(SchoolEvent $event, User $actor, string $reason): void
    {
        $this->assertManager($event, $actor);
        if ($event->status !== 'published' || mb_strlen(trim($reason)) < 5) {
            throw ValidationException::withMessages(['cancellationReason' => 'A published event needs a clear cancellation reason.']);
        }
        $event->update([
            'status' => 'cancelled', 'cancellation_reason' => trim($reason),
            'cancelled_at' => now(), 'cancelled_by' => $actor->id,
        ]);
    }

    public function markAttendance(SchoolEventResponse $response, User $actor, string $status): void
    {
        $response->loadMissing('event');
        $this->assertManager($response->event, $actor);
        if ($response->event->starts_at->isFuture() || ! in_array($response->event->status, ['published', 'completed'], true)) {
            throw ValidationException::withMessages(['attendance' => 'Attendance can be confirmed only after a published event starts.']);
        }
        if (! in_array($status, ['present', 'absent', 'excused'], true)) {
            throw ValidationException::withMessages(['attendance' => 'Select a valid attendance status.']);
        }
        $response->update(['attendance_status' => $status, 'attendance_confirmed_by' => $actor->id, 'attendance_confirmed_at' => now()]);
        $this->recordHistory($response, $actor, 'attendance_confirmed');
    }

    public function complete(SchoolEvent $event, User $actor): void
    {
        $this->assertManager($event, $actor);
        if ($event->status !== 'published' || $event->starts_at->isFuture()) {
            throw ValidationException::withMessages(['event' => 'A published event can be completed only after it starts.']);
        }
        $event->update(['status' => 'completed']);
    }

    private function recordHistory(SchoolEventResponse $response, User $actor, string $action): void
    {
        SchoolEventResponseHistory::query()->create([
            'school_id' => $response->event()->value('school_id'),
            'school_event_response_id' => $response->id,
            'actor_id' => $actor->id,
            'action' => $action,
            'snapshot' => $response->only([
                'guardian_id', 'participation_status', 'consent_status', 'consented_by', 'consented_at',
                'emergency_contact_name', 'emergency_contact_phone', 'emergency_contact_relationship',
                'guardian_note', 'responded_at', 'attendance_status', 'attendance_confirmed_by', 'attendance_confirmed_at',
            ]),
        ]);
    }

    private function assertManager(SchoolEvent $event, User $actor): void
    {
        abort_unless((int) $event->school_id === (int) $actor->school_id && $actor->can('manage school events'), 403);
    }
}
