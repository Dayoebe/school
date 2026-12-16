<?php

namespace App\Livewire\Events;

use App\Models\MyClass;
use App\Models\SchoolEvent;
use App\Models\SchoolEventResponse;
use App\Services\SchoolEventService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithPagination;

class ManageEvents extends Component
{
    use WithPagination;

    public ?int $editingId = null;

    public ?int $selectedEventId = null;

    public string $title = '';

    public string $description = '';

    public string $category = 'school_event';

    public string $startsAt = '';

    public string $endsAt = '';

    public string $location = '';

    public string $capacity = '';

    public bool $allDay = false;

    public bool $requiresRsvp = true;

    public bool $requiresConsent = false;

    public bool $requiresEmergencyContact = false;

    public string $responseDeadline = '';

    public array $classIds = [];

    public array $audiences = ['parent', 'student'];

    public string $cancellationReason = '';

    public string $statusFilter = 'all';

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('manage school events'), 403);
        abort_unless(auth()->user()?->school_id, 403, 'Select a school before managing events.');
    }

    public function create(): void
    {
        $this->resetForm();
        $this->startsAt = now()->addWeek()->format('Y-m-d\TH:i');
        $this->responseDeadline = now()->addDays(5)->format('Y-m-d\TH:i');
    }

    public function edit(int $eventId): void
    {
        $event = $this->eventsQuery()->where('status', 'draft')->with('classes')->findOrFail($eventId);
        $this->editingId = $event->id;
        $this->title = $event->title;
        $this->description = (string) $event->description;
        $this->category = $event->category;
        $this->startsAt = $event->starts_at->format('Y-m-d\TH:i');
        $this->endsAt = $event->ends_at?->format('Y-m-d\TH:i') ?? '';
        $this->location = (string) $event->location;
        $this->capacity = (string) ($event->capacity ?? '');
        $this->allDay = $event->all_day;
        $this->requiresRsvp = $event->requires_rsvp;
        $this->requiresConsent = $event->requires_consent;
        $this->requiresEmergencyContact = $event->requires_emergency_contact;
        $this->responseDeadline = $event->response_deadline?->format('Y-m-d\TH:i') ?? '';
        $this->classIds = $event->classes->pluck('id')->map(fn ($id) => (string) $id)->all();
        $this->audiences = $event->audiences;
    }

    public function save(): void
    {
        $allowedClassIds = $this->classes()->pluck('id')->map(fn ($id) => (int) $id)->all();
        $data = $this->validate([
            'title' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:10000'],
            'category' => ['required', Rule::in(['school_event', 'parent_meeting', 'assembly', 'sports', 'excursion', 'celebration', 'academic', 'club', 'programme'])],
            'startsAt' => ['required', 'date', 'after:now'],
            'endsAt' => ['nullable', 'date', 'after:startsAt'],
            'location' => ['nullable', 'string', 'max:180'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'allDay' => ['boolean'], 'requiresRsvp' => ['boolean'], 'requiresConsent' => ['boolean'],
            'requiresEmergencyContact' => ['boolean'],
            'responseDeadline' => ['nullable', 'date', 'before:startsAt'],
            'classIds' => ['array'], 'classIds.*' => ['integer', Rule::in($allowedClassIds)],
            'audiences' => ['required', 'array', 'min:1'],
            'audiences.*' => [Rule::in(['all', 'parent', 'student', 'staff', 'teacher'])],
        ]);

        if (($data['requiresConsent'] || $data['requiresEmergencyContact'])
            && ! array_intersect($data['audiences'], ['all', 'parent', 'student'])) {
            $this->addError('audiences', 'Consent and emergency contacts require a family audience.');

            return;
        }

        $event = $this->editingId
            ? $this->eventsQuery()->where('status', 'draft')->findOrFail($this->editingId)
            : new SchoolEvent(['school_id' => auth()->user()->school_id, 'created_by' => auth()->id(), 'status' => 'draft']);
        $event->fill([
            'title' => trim($data['title']), 'description' => trim((string) $data['description']) ?: null,
            'category' => $data['category'], 'starts_at' => $data['startsAt'], 'ends_at' => $data['endsAt'] ?: null,
            'all_day' => $data['allDay'], 'location' => trim((string) $data['location']) ?: null,
            'capacity' => $data['capacity'] !== '' ? (int) $data['capacity'] : null,
            'requires_rsvp' => $data['requiresRsvp'] || $data['requiresConsent'] || $data['requiresEmergencyContact'],
            'requires_consent' => $data['requiresConsent'], 'requires_emergency_contact' => $data['requiresEmergencyContact'],
            'response_deadline' => $data['responseDeadline'] ?: null, 'audiences' => array_values(array_unique($data['audiences'])),
        ])->save();
        $event->classes()->sync(array_map('intval', $data['classIds']));
        $this->resetForm();
        session()->flash('success', 'Event draft saved.');
    }

    public function publish(int $eventId, SchoolEventService $events): void
    {
        $events->publish($this->eventsQuery()->findOrFail($eventId), auth()->user());
        session()->flash('success', 'Event published and participant response records prepared.');
    }

    public function cancelEvent(int $eventId, SchoolEventService $events): void
    {
        $this->validate(['cancellationReason' => ['required', 'string', 'min:5', 'max:2000']]);
        $events->cancel($this->eventsQuery()->findOrFail($eventId), auth()->user(), $this->cancellationReason);
        $this->cancellationReason = '';
        session()->flash('success', 'Event cancelled; the reason and responses remain on record.');
    }

    public function selectEvent(int $eventId): void
    {
        $this->selectedEventId = $this->eventsQuery()->findOrFail($eventId)->id;
    }

    public function markAttendance(int $responseId, string $status, SchoolEventService $events): void
    {
        $response = SchoolEventResponse::query()->whereHas('event', fn (Builder $query) => $query->forSchool((int) auth()->user()->school_id))->findOrFail($responseId);
        $events->markAttendance($response, auth()->user(), $status);
        session()->flash('success', 'Attendance recorded.');
    }

    public function completeEvent(int $eventId, SchoolEventService $events): void
    {
        $events->complete($this->eventsQuery()->findOrFail($eventId), auth()->user());
        session()->flash('success', 'Event marked complete.');
    }

    public function resetForm(): void
    {
        $this->reset(['editingId', 'title', 'description', 'startsAt', 'endsAt', 'location', 'capacity', 'allDay', 'requiresConsent', 'requiresEmergencyContact', 'responseDeadline', 'classIds']);
        $this->category = 'school_event';
        $this->requiresRsvp = true;
        $this->audiences = ['parent', 'student'];
        $this->resetValidation();
    }

    public function render()
    {
        $events = $this->eventsQuery()->with('classes')
            ->withCount([
                'responses as attending_count' => fn (Builder $q) => $q->where('participation_status', 'attending'),
                'responses as pending_count' => fn (Builder $q) => $q->where('participation_status', 'pending'),
            ])
            ->when($this->statusFilter !== 'all', fn (Builder $q) => $q->where('status', $this->statusFilter))
            ->orderByDesc('starts_at')->paginate(12);
        $selectedEvent = $this->selectedEventId ? $this->eventsQuery()
            ->with(['responses.studentRecord.user', 'responses.guardian'])->withCount('responses')->find($this->selectedEventId) : null;
        $classes = $this->classes();

        return view('livewire.events.manage-events', compact('events', 'selectedEvent', 'classes'))
            ->layout('layouts.dashboard', [
                'description' => 'Publish targeted events, collect guardian responses, and record attendance.',
                'icon' => 'fas fa-calendar-check',
                'breadcrumbs' => [['href' => route('dashboard'), 'text' => 'Dashboard'], ['href' => route('events.manage'), 'text' => 'Events', 'active' => true]],
            ])->title('School Events');
    }

    private function eventsQuery(): Builder
    {
        return SchoolEvent::query()->forSchool((int) auth()->user()->school_id);
    }

    private function classes()
    {
        return MyClass::query()->whereHas('classGroup', fn (Builder $q) => $q->where('school_id', auth()->user()->school_id))->instructional()->orderBy('name')->get();
    }
}
