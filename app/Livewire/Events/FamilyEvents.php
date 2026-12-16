<?php

namespace App\Livewire\Events;

use App\Models\ParentRecord;
use App\Models\SchoolEventResponse;
use App\Models\StudentRecord;
use App\Services\SchoolEventService;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Component;

class FamilyEvents extends Component
{
    public ?int $editingResponseId = null;

    public string $participationStatus = 'attending';

    public string $consentStatus = 'granted';

    public string $emergencyContactName = '';

    public string $emergencyContactPhone = '';

    public string $emergencyContactRelationship = '';

    public string $guardianNote = '';

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('view family events') && auth()->user()->hasRole('parent'), 403);
        abort_unless(auth()->user()?->school_id, 403);
    }

    public function openResponse(int $responseId): void
    {
        $response = $this->responsesQuery()->findOrFail($responseId);
        $this->editingResponseId = $response->id;
        $this->participationStatus = in_array($response->participation_status, ['attending', 'not_attending'], true) ? $response->participation_status : 'attending';
        $this->consentStatus = in_array($response->consent_status, ['granted', 'declined'], true) ? $response->consent_status : 'granted';
        $this->emergencyContactName = (string) $response->emergency_contact_name;
        $this->emergencyContactPhone = (string) $response->emergency_contact_phone;
        $this->emergencyContactRelationship = (string) $response->emergency_contact_relationship;
        $this->guardianNote = (string) $response->guardian_note;
    }

    public function submit(SchoolEventService $events): void
    {
        $data = $this->validate([
            'participationStatus' => ['required', 'in:attending,not_attending'],
            'consentStatus' => ['required', 'in:granted,declined'],
            'emergencyContactName' => ['nullable', 'string', 'max:180'],
            'emergencyContactPhone' => ['nullable', 'string', 'max:50'],
            'emergencyContactRelationship' => ['nullable', 'string', 'max:80'],
            'guardianNote' => ['nullable', 'string', 'max:2000'],
        ]);
        $response = $this->responsesQuery()->findOrFail($this->editingResponseId);
        $events->respond($response, auth()->user(), [
            'participation_status' => $data['participationStatus'], 'consent_status' => $data['consentStatus'],
            'emergency_contact_name' => $data['emergencyContactName'], 'emergency_contact_phone' => $data['emergencyContactPhone'],
            'emergency_contact_relationship' => $data['emergencyContactRelationship'], 'guardian_note' => $data['guardianNote'],
        ]);
        $this->reset(['editingResponseId', 'emergencyContactName', 'emergencyContactPhone', 'emergencyContactRelationship', 'guardianNote']);
        $this->participationStatus = 'attending';
        $this->consentStatus = 'granted';
        session()->flash('success', 'Your response was recorded.');
    }

    public function render()
    {
        $responses = $this->responsesQuery()->with(['event.classes', 'studentRecord.user'])
            ->whereHas('event', fn (Builder $q) => $q->where('starts_at', '>=', now()->subDay()))
            ->get()->sortBy('event.starts_at');
        $editingResponse = $this->editingResponseId ? $responses->firstWhere('id', $this->editingResponseId) : null;

        return view('livewire.events.family-events', compact('responses', 'editingResponse'))
            ->layout('layouts.dashboard', [
                'description' => 'Review school events and respond separately for each linked child.',
                'icon' => 'fas fa-calendar-check',
                'breadcrumbs' => [['href' => route('dashboard'), 'text' => 'Dashboard'], ['href' => route('events.family'), 'text' => 'Family Events', 'active' => true]],
            ])->title('Family Events');
    }

    private function responsesQuery(): Builder
    {
        $links = ParentRecord::query()->active()->where('user_id', auth()->id())->whereNotNull('verified_at')->get(['student_id', 'can_consent_events']);
        $recordIds = StudentRecord::query()->whereIn('user_id', $links->pluck('student_id'))->pluck('id');
        $consentRecordIds = StudentRecord::query()->whereIn('user_id', $links->where('can_consent_events', true)->pluck('student_id'))->pluck('id');

        return SchoolEventResponse::query()->whereIn('student_record_id', $recordIds)
            ->where(function (Builder $query) use ($consentRecordIds): void {
                $query->whereHas('event', fn (Builder $event) => $event->where('requires_consent', false))
                    ->orWhere(function (Builder $consent) use ($consentRecordIds): void {
                        $consent->whereIn('student_record_id', $consentRecordIds)
                            ->whereHas('event', fn (Builder $event) => $event->where('requires_consent', true));
                    });
            })
            ->whereHas('event', fn (Builder $query) => $query->forSchool((int) auth()->user()->school_id)->whereIn('status', ['published', 'cancelled']));
    }
}
