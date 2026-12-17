<div class="space-y-6">
    <div class="rounded-lg border border-gray-200 bg-white shadow-sm">
        <div class="border-b border-gray-200 px-6 py-4">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-2xl font-bold text-gray-900">
                        <i class="fas fa-calendar-week mr-2"></i>Timetable: {{ $currentTimetable->name }}
                    </h2>
                    <div class="mt-1 flex flex-wrap items-center gap-2 text-sm text-gray-500">
                        <span>{{ $currentTimetable->myClass->name }}</span>
                        <span class="rounded-full px-2 py-0.5 text-xs font-bold {{ $currentTimetable->status === 'published' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                            {{ ucfirst($currentTimetable->status ?? 'draft') }} · revision {{ $currentTimetable->revision ?? 1 }}
                        </span>
                    </div>
                </div>
                @if($canUpdateTimetable)
                    <button wire:click="switchMode('list')"
                        class="rounded-lg bg-gray-100 px-4 py-2 font-semibold text-gray-700 hover:bg-gray-200">
                        <i class="fas fa-arrow-left mr-2"></i>Back to List
                    </button>
                @endif
            </div>

            @if(auth()->user()->hasRole('parent') && $classes->count() > 1)
                <div class="mt-4 max-w-md">
                    <label class="mb-2 block text-sm font-semibold text-gray-700">Select child’s class</label>
                    <select wire:model.live="selectedClass"
                        class="w-full rounded-lg border border-gray-300 p-3 focus:border-indigo-500 focus:ring-indigo-500">
                        @foreach($classes as $class)
                            <option value="{{ $class->id }}">{{ $class->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
        </div>

        <div class="space-y-6 p-6">
            @if(session('success'))
                <div class="rounded border border-green-200 bg-green-50 px-4 py-3 text-green-700">
                    <i class="fas fa-check-circle mr-2"></i>{{ session('success') }}
                </div>
            @endif

            @if(session('error'))
                <div class="rounded border border-red-200 bg-red-50 px-4 py-3 text-red-700">
                    <i class="fas fa-exclamation-circle mr-2"></i>{{ session('error') }}
                </div>
            @endif

            @error('timetableRevision')
                <div class="rounded border border-red-300 bg-red-50 px-4 py-3 font-semibold text-red-800"><i class="fas fa-rotate mr-2"></i>{{ $message }}</div>
            @enderror

            @if($canUpdateTimetable)
                @include('livewire.timetable.partials.smart-generator')

                <div id="attach-form" class="rounded-lg border border-indigo-200 bg-indigo-50 p-4">
                    <h5 class="mb-4 text-lg font-bold text-gray-800">
                        <i class="fas fa-link mr-2"></i>Attach Subject/Item
                    </h5>

                    <div class="grid grid-cols-1 gap-4 md:grid-cols-5">
                        <div>
                            <label class="mb-2 block text-sm font-semibold text-gray-700">Time Slot</label>
                            <select wire:model.live="selectedTimeSlot"
                                class="w-full rounded-lg border border-gray-300 p-2.5 focus:border-indigo-500 focus:ring-indigo-500">
                                @if($timeSlots->isEmpty())
                                    <option value="">Create time slot first</option>
                                @else
                                    @foreach($timeSlots as $slot)
                                        @if(!$slot->is_break)<option value="{{ $slot->id }}">{{ $slot->label ?: 'Lesson' }} · {{ $slot->name }}</option>@endif
                                    @endforeach
                                @endif
                            </select>
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-semibold text-gray-700">Weekday</label>
                            <select wire:model.live="selectedWeekday"
                                class="w-full rounded-lg border border-gray-300 p-2.5 focus:border-indigo-500 focus:ring-indigo-500">
                                @foreach($weekdays as $day)
                                    <option value="{{ $day->id }}">{{ $day->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-semibold text-gray-700">Type</label>
                            <select wire:model.live="recordType"
                                class="w-full rounded-lg border border-gray-300 p-2.5 focus:border-indigo-500 focus:ring-indigo-500">
                                <option value="subject">Subject</option>
                                <option value="customTimetableItem">Custom Item</option>
                            </select>
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-semibold text-gray-700">Subject/Item</label>
                            <select wire:model.live="recordId"
                                class="w-full rounded-lg border border-gray-300 p-2.5 focus:border-indigo-500 focus:ring-indigo-500">
                                <option value="">Make Blank</option>
                                @if($recordType === 'subject')
                                    @foreach($subjects as $subject)
                                        <option value="{{ $subject->id }}">{{ $subject->name }}</option>
                                    @endforeach
                                @else
                                    @foreach($customItems as $item)
                                        <option value="{{ $item->id }}">{{ $item->name }}</option>
                                    @endforeach
                                @endif
                            </select>
                        </div>
                        <div>
                            <label class="mb-2 block text-sm font-semibold text-gray-700">Eligible Teacher</label>
                            <select wire:model="selectedTeacherId" @disabled($recordType !== 'subject')
                                class="w-full rounded-lg border border-gray-300 p-2.5 focus:border-indigo-500 focus:ring-indigo-500 disabled:bg-gray-100">
                                <option value="">Select teacher</option>
                                @foreach($eligibleTeachers as $teacher)
                                    <option value="{{ $teacher->id }}">{{ $teacher->name }}</option>
                                @endforeach
                            </select>
                            @if($recordType === 'subject' && $recordId && $eligibleTeachers->isEmpty())
                                <p class="mt-1 text-xs font-semibold text-red-700">No eligible teacher is assigned.</p>
                            @endif
                            @error('selectedTeacherId')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                        </div>
                    </div>

                    <div class="mt-4 flex flex-wrap gap-3">
                        <button wire:click="attachRecord" class="rounded-lg bg-indigo-600 px-6 py-2.5 font-semibold text-white hover:bg-indigo-700">
                            <i class="fas fa-check mr-2"></i>Save Cell
                        </button>
                        <button wire:click="suggestSubjects" wire:loading.attr="disabled" wire:target="suggestSubjects"
                            class="rounded-lg border border-indigo-300 bg-white px-6 py-2.5 font-semibold text-indigo-700 hover:bg-indigo-50 disabled:opacity-50">
                            <i class="fas fa-lightbulb mr-2"></i><span wire:loading.remove wire:target="suggestSubjects">Suggest Subjects</span><span wire:loading wire:target="suggestSubjects">Checking constraints…</span>
                        </button>
                        @if($moveSourceSlotId)
                            <button wire:click="cancelMoveOrSwap" class="rounded-lg bg-amber-100 px-6 py-2.5 font-semibold text-amber-900 hover:bg-amber-200"><i class="fas fa-times mr-2"></i>Cancel move/swap</button>
                        @else
                            <button wire:click="beginMoveOrSwap" class="rounded-lg border border-slate-300 bg-white px-6 py-2.5 font-semibold text-slate-700 hover:bg-slate-50"><i class="fas fa-right-left mr-2"></i>Move / Swap</button>
                        @endif
                    </div>
                    @if($moveSourceSlotId)<p class="mt-3 rounded-lg bg-amber-100 p-2 text-sm font-bold text-amber-900">Click the destination cell in the timetable grid. Locked cells cannot be moved.</p>@endif
                    @if($periodSuggestions)
                        <div class="mt-4 grid gap-3 md:grid-cols-2">
                            @foreach($periodSuggestions as $suggestion)
                                <button type="button" wire:click="acceptSuggestion({{ $suggestion['subject_id'] }}, {{ $suggestion['teacher_id'] }})"
                                    class="rounded-lg border border-emerald-200 bg-white p-3 text-left hover:border-emerald-400 hover:bg-emerald-50">
                                    <span class="block font-bold text-gray-900">{{ $suggestion['subject'] }} · {{ $suggestion['teacher'] }}</span>
                                    <span class="mt-1 block text-xs text-gray-600">{{ $suggestion['reason'] }} {{ $suggestion['remaining'] }} allocation(s) remaining.</span>
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>
            @else
                <div class="rounded border border-blue-200 bg-blue-50 px-4 py-3 text-blue-800">
                    <i class="fas fa-info-circle mr-2"></i>Read-only mode. You can view timetable cells but cannot edit them.
                </div>
            @endif

            @include('livewire.timetable.partials.timetable-grid')
        </div>
    </div>

    <div class="rounded-lg border border-gray-200 bg-white shadow-sm">
        <div class="border-b border-gray-200 px-6 py-4">
            <h3 class="text-xl font-bold text-gray-900">
                <i class="fas fa-clock mr-2"></i>Time Slots
            </h3>
        </div>

        <div class="space-y-6 p-6">
            @if($canUpdateTimetable)
                @if($editingTimeSlotId)
                    <div class="rounded-xl border-2 border-sky-200 bg-sky-50 p-5">
                        <div class="mb-4 flex items-center justify-between gap-4">
                            <div>
                                <p class="text-xs font-bold uppercase tracking-wider text-sky-700">Editing period</p>
                                <h5 class="text-lg font-bold text-slate-900">Change its name, time or purpose</h5>
                            </div>
                            <button type="button" wire:click="cancelTimeSlotEdit" class="text-sm font-semibold text-slate-600 hover:text-slate-900">Cancel</button>
                        </div>
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-4">
                            <div>
                                <label class="mb-2 block text-sm font-semibold text-gray-700">Period name</label>
                                <input type="text" wire:model="timeSlotLabel" placeholder="e.g. Period 1 or Assembly" class="w-full rounded-lg border border-gray-300 p-2.5 focus:border-sky-500 focus:ring-sky-500">
                                @error('timeSlotLabel')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-semibold text-gray-700">Start time</label>
                                <input type="time" wire:model="startTime" class="w-full rounded-lg border border-gray-300 p-2.5 focus:border-sky-500 focus:ring-sky-500">
                                @error('startTime')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-semibold text-gray-700">End time</label>
                                <input type="time" wire:model="stopTime" class="w-full rounded-lg border border-gray-300 p-2.5 focus:border-sky-500 focus:ring-sky-500">
                                @error('stopTime')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                            </div>
                            <label class="flex cursor-pointer items-center gap-3 rounded-lg border border-gray-300 bg-white px-4 py-3 md:self-end">
                                <input type="checkbox" wire:model="timeSlotIsBreak" class="rounded border-gray-300 text-amber-600 focus:ring-amber-500">
                                <span><span class="block text-sm font-bold text-gray-800">Break period</span><span class="block text-xs text-gray-500">No subjects can be assigned</span></span>
                            </label>
                        </div>
                        <button type="button" wire:click="updateTimeSlot" class="mt-4 rounded-lg bg-sky-600 px-6 py-2.5 font-semibold text-white hover:bg-sky-700"><i class="fas fa-save mr-2"></i>Save period changes</button>
                    </div>
                @endif

                <div class="rounded-lg border border-gray-200 bg-gray-50 p-4">
                    <h5 class="mb-4 text-lg font-bold text-gray-800">Create New Time Slot</h5>

                    <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                        <div>
                            <label class="mb-2 block text-sm font-semibold text-gray-700">Start Time</label>
                            <input type="time" wire:model="startTime"
                                class="w-full rounded-lg border border-gray-300 p-2.5 focus:border-indigo-500 focus:ring-indigo-500">
                            @error('startTime') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="mb-2 block text-sm font-semibold text-gray-700">Stop Time</label>
                            <input type="time" wire:model="stopTime"
                                class="w-full rounded-lg border border-gray-300 p-2.5 focus:border-indigo-500 focus:ring-indigo-500">
                            @error('stopTime') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>

                        <div class="flex items-end">
                            <button wire:click="createTimeSlot"
                                class="w-full rounded-lg bg-indigo-600 px-6 py-2.5 font-semibold text-white hover:bg-indigo-700">
                                <i class="fas fa-plus mr-2"></i>Create Slot
                            </button>
                        </div>
                    </div>
                </div>
            @endif

            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="border-b border-gray-200 bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">Time Range</th>
                            <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">Start Time</th>
                            <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">Stop Time</th>
                            <th class="px-4 py-3 text-right text-sm font-semibold text-gray-700">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse($timeSlots as $slot)
                            <tr class="hover:bg-gray-50">
                                <td class="px-4 py-3 text-sm font-medium text-gray-900">
                                    <span class="block">{{ $slot->label ?: 'Lesson period' }}</span>
                                    @if($slot->is_break)<span class="mt-1 inline-flex rounded-full bg-amber-100 px-2 py-0.5 text-xs font-bold text-amber-800">School-wide break</span>@endif
                                </td>
                                <td class="px-4 py-3 text-sm text-gray-600">{{ $slot->start_time }}</td>
                                <td class="px-4 py-3 text-sm text-gray-600">{{ $slot->stop_time }}</td>
                                <td class="px-4 py-3 text-right text-sm">
                                    @if($canUpdateTimetable)
                                        <button wire:click="editTimeSlot({{ $slot->id }})"
                                            class="mr-1 rounded-lg bg-sky-100 px-3 py-1.5 text-sky-700 hover:bg-sky-200"
                                            title="Edit period">
                                            <i class="fas fa-pen"></i>
                                        </button>
                                        <button wire:click="deleteTimeSlot({{ $slot->id }})"
                                            wire:confirm="Delete this time slot? All associated records will be removed."
                                            class="rounded-lg bg-red-100 px-3 py-1.5 text-red-700 hover:bg-red-200">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-8 text-center text-gray-500">
                                    <i class="fas fa-clock mb-2 text-4xl text-gray-300"></i>
                                    <p>No time slots created yet.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    document.addEventListener('livewire:init', () => {
        Livewire.on('scroll-to-form', () => {
            const formElement = document.getElementById('attach-form');
            if (formElement) {
                formElement.scrollIntoView({ behavior: 'smooth' });
            }
        });
    });
</script>
@endpush
