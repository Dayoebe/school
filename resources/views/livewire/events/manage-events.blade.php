<div class="space-y-6">
    @if(session('success'))<div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ $errors->first() }}</div>@endif

    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div><p class="text-xs font-black uppercase tracking-[.18em] text-sky-700">Participation and consent</p><h1 class="mt-1 text-2xl font-black">School events</h1><p class="mt-1 text-sm text-slate-600">Draft, target, publish, collect family responses, and confirm attendance. Reminder delivery is not enabled.</p></div>
            <button wire:click="create" class="rounded-xl bg-sky-700 px-5 py-2.5 text-sm font-bold text-white">Create event</button>
        </div>
        <select wire:model.live="statusFilter" class="mt-4 rounded-xl border-slate-300 text-sm"><option value="all">All statuses</option><option value="draft">Draft</option><option value="published">Published</option><option value="cancelled">Cancelled</option><option value="completed">Completed</option></select>
    </section>

    @if($editingId !== null || $startsAt !== '')
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="flex items-center justify-between"><h2 class="text-xl font-black">{{ $editingId ? 'Edit draft' : 'New event' }}</h2><button wire:click="resetForm" class="text-sm font-bold text-slate-600">Close</button></div>
            <form wire:submit="save" class="mt-5 grid gap-4 md:grid-cols-2">
                <div class="md:col-span-2"><label class="text-sm font-semibold">Title</label><input wire:model="title" class="mt-1 w-full rounded-xl border-slate-300">@error('title')<p class="text-xs text-red-600">{{ $message }}</p>@enderror</div>
                <div><label class="text-sm font-semibold">Category</label><select wire:model="category" class="mt-1 w-full rounded-xl border-slate-300">@foreach(['school_event'=>'School event','parent_meeting'=>'Parent meeting','assembly'=>'Assembly','sports'=>'Sports','excursion'=>'Excursion','celebration'=>'Celebration','academic'=>'Academic','club'=>'Club activity','programme'=>'Special programme'] as $value=>$label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select></div>
                <div><label class="text-sm font-semibold">Location</label><input wire:model="location" class="mt-1 w-full rounded-xl border-slate-300"></div>
                <div><label class="text-sm font-semibold">Starts</label><input type="datetime-local" wire:model="startsAt" class="mt-1 w-full rounded-xl border-slate-300"></div>
                <div><label class="text-sm font-semibold">Ends</label><input type="datetime-local" wire:model="endsAt" class="mt-1 w-full rounded-xl border-slate-300"></div>
                <div><label class="text-sm font-semibold">Response deadline</label><input type="datetime-local" wire:model="responseDeadline" class="mt-1 w-full rounded-xl border-slate-300"></div>
                <div><label class="text-sm font-semibold">Capacity</label><input type="number" min="1" wire:model="capacity" class="mt-1 w-full rounded-xl border-slate-300" placeholder="Unlimited"></div>
                <div class="md:col-span-2"><label class="text-sm font-semibold">Description</label><textarea rows="4" wire:model="description" class="mt-1 w-full rounded-xl border-slate-300"></textarea></div>
                <div class="md:col-span-2"><p class="text-sm font-semibold">Target classes</p><div class="mt-2 flex flex-wrap gap-3">@foreach($classes as $class)<label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model="classIds" value="{{ $class->id }}" class="rounded">{{ $class->name }}</label>@endforeach</div><p class="mt-1 text-xs text-slate-500">Leave blank to target all active students.</p></div>
                <div class="md:col-span-2 flex flex-wrap gap-4">@foreach(['requiresRsvp'=>'Require RSVP','requiresConsent'=>'Require guardian consent','requiresEmergencyContact'=>'Require emergency contact','allDay'=>'All day'] as $field=>$label)<label class="flex items-center gap-2 text-sm font-semibold"><input type="checkbox" wire:model="{{ $field }}" class="rounded">{{ $label }}</label>@endforeach</div>
                <div class="md:col-span-2"><p class="text-sm font-semibold">Audience</p><div class="mt-2 flex flex-wrap gap-4">@foreach(['all'=>'Everyone','parent'=>'Parents','student'=>'Students','staff'=>'Staff','teacher'=>'Teachers'] as $value=>$label)<label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model="audiences" value="{{ $value }}" class="rounded">{{ $label }}</label>@endforeach</div>@error('audiences')<p class="text-xs text-red-600">{{ $message }}</p>@enderror</div>
                <div class="md:col-span-2"><button class="rounded-xl bg-sky-700 px-5 py-2.5 text-sm font-bold text-white">Save draft</button></div>
            </form>
        </section>
    @endif

    <section class="grid gap-4 lg:grid-cols-2">
        @forelse($events as $event)
            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex items-start justify-between gap-3"><div><p class="text-xs font-bold uppercase text-sky-700">{{ str_replace('_',' ',$event->category) }} · {{ ucfirst($event->status) }}</p><h2 class="mt-1 text-lg font-black">{{ $event->title }}</h2><p class="mt-1 text-sm text-slate-600">{{ $event->starts_at->format('D, M j · g:i A') }}@if($event->location) · {{ $event->location }}@endif</p><p class="mt-1 text-xs text-slate-500">{{ $event->classes->isEmpty() ? 'All active classes' : $event->classes->pluck('name')->join(', ') }}</p></div>@if($event->status === 'draft')<button wire:click="edit({{ $event->id }})" class="text-sm font-bold text-sky-700">Edit</button>@endif</div>
                <div class="mt-4 grid grid-cols-3 gap-2 text-center text-xs"><div class="rounded-lg bg-emerald-50 p-2"><strong class="block text-lg text-emerald-800">{{ $event->attending_count }}</strong>Attending</div><div class="rounded-lg bg-amber-50 p-2"><strong class="block text-lg text-amber-800">{{ $event->pending_count }}</strong>Pending</div><div class="rounded-lg bg-slate-50 p-2"><strong class="block text-lg">{{ $event->capacity ?: '∞' }}</strong>Capacity</div></div>
                <div class="mt-4 flex flex-wrap gap-2">@if($event->status === 'draft')<button wire:click="publish({{ $event->id }})" wire:confirm="Publish this event and prepare participant responses?" class="rounded-lg bg-emerald-700 px-3 py-2 text-xs font-bold text-white">Publish</button>@endif<button wire:click="selectEvent({{ $event->id }})" class="rounded-lg border px-3 py-2 text-xs font-bold">Responses</button></div>
                @if($event->status === 'published')<div class="mt-3 flex gap-2"><input wire:model="cancellationReason" placeholder="Cancellation reason" class="min-w-0 flex-1 rounded-lg border-slate-300 text-xs"><button wire:click="cancelEvent({{ $event->id }})" wire:confirm="Cancel this event?" class="rounded-lg border border-red-200 px-3 py-2 text-xs font-bold text-red-700">Cancel</button></div>@endif
                @if($event->status === 'cancelled')<p class="mt-3 rounded-lg bg-red-50 p-2 text-xs text-red-800">{{ $event->cancellation_reason }}</p>@endif
            </article>
        @empty<div class="lg:col-span-2 rounded-2xl border border-dashed p-8 text-center text-sm text-slate-500">No events match this filter.</div>@endforelse
    </section>
    <div>{{ $events->links() }}</div>

    @if($selectedEvent)
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b p-5"><h2 class="text-lg font-black">{{ $selectedEvent->title }} responses</h2><p class="text-sm text-slate-500">{{ $selectedEvent->responses_count }} targeted students</p></div>
            <div class="overflow-x-auto"><table class="min-w-full divide-y text-sm"><thead class="bg-slate-50"><tr><th class="px-4 py-3 text-left">Student</th><th class="px-4 py-3 text-left">Guardian</th><th class="px-4 py-3 text-left">Participation</th><th class="px-4 py-3 text-left">Consent</th><th class="px-4 py-3 text-left">Attendance</th></tr></thead><tbody class="divide-y">
                @foreach($selectedEvent->responses as $response)<tr><td class="px-4 py-3 font-semibold">{{ $response->studentRecord?->user?->name }}</td><td class="px-4 py-3">{{ $response->guardian?->name ?? 'Pending' }}</td><td class="px-4 py-3">{{ ucfirst(str_replace('_',' ',$response->participation_status)) }}</td><td class="px-4 py-3">{{ ucfirst($response->consent_status) }}</td><td class="px-4 py-3"><div class="flex gap-1">@foreach(['present','absent','excused'] as $status)<button wire:click="markAttendance({{ $response->id }}, '{{ $status }}')" class="rounded px-2 py-1 text-xs {{ $response->attendance_status === $status ? 'bg-sky-700 text-white' : 'bg-slate-100' }}">{{ ucfirst($status) }}</button>@endforeach</div></td></tr>@endforeach
            </tbody></table></div>
        </section>
        @if($selectedEvent->status === 'published' && $selectedEvent->starts_at->isPast())<div class="flex justify-end"><button wire:click="completeEvent({{ $selectedEvent->id }})" wire:confirm="Mark this event complete?" class="rounded-xl bg-sky-700 px-5 py-2.5 text-sm font-bold text-white">Mark event complete</button></div>@endif
    @endif
</div>
