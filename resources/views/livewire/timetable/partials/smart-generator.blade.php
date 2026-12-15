<section class="rounded-xl border border-violet-200 bg-gradient-to-br from-violet-50 to-white p-5 shadow-sm">
    <div class="flex flex-col gap-3 lg:flex-row lg:items-start lg:justify-between">
        <div>
            <h3 class="text-xl font-black text-gray-900"><i class="fas fa-wand-magic-sparkles mr-2 text-violet-600"></i>Smart Timetable Generator</h3>
            <p class="mt-1 max-w-3xl text-sm text-gray-600">Generates only {{ $currentTimetable->myClass->name }}. Other classes remain read-only conflict references. AI may interpret preferences; deterministic rules make every allocation.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <button type="button" wire:click="validateCurrentTimetable" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-bold text-slate-700 hover:bg-slate-50"><i class="fas fa-shield-halved mr-1"></i>Validate current</button>
            <button type="button" wire:click="publishTimetable" wire:confirm="Publish this timetable? Mandatory validation will run first." class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-bold text-white hover:bg-emerald-700"><i class="fas fa-bullhorn mr-1"></i>Publish</button>
        </div>
    </div>

    <details class="mt-5 rounded-lg border border-violet-100 bg-white p-4" open>
        <summary class="cursor-pointer font-bold text-gray-900">1. Weekly allocations and subject preferences</summary>
        @if(empty($subjectPreferences))
            <div class="mt-3 rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm font-semibold text-amber-900">This class has no assigned subjects. Assign subjects to the class before generating.</div>
        @else
            <div class="mt-4 overflow-x-auto">
                <table class="min-w-[900px] w-full text-sm">
                    <thead><tr class="border-b text-left text-xs uppercase tracking-wide text-gray-500"><th class="p-2">Subject</th><th class="p-2">Periods/week</th><th class="p-2">Core</th><th class="p-2">Morning</th><th class="p-2">Double</th><th class="p-2">Double blocks</th><th class="p-2">Max/day</th><th class="p-2">Avoid days</th></tr></thead>
                    <tbody class="divide-y">
                        @foreach($subjectPreferences as $index => $preference)
                            <tr wire:key="preference-{{ $preference['subject_id'] }}">
                                <td class="p-2 font-semibold text-gray-900">{{ $preference['name'] }}</td>
                                <td class="p-2"><input type="number" min="0" max="20" wire:model="subjectPreferences.{{ $index }}.weekly_periods" class="w-20 rounded border-gray-300"></td>
                                <td class="p-2"><input type="checkbox" wire:model="subjectPreferences.{{ $index }}.is_core" class="rounded text-violet-600"></td>
                                <td class="p-2"><input type="checkbox" wire:model="subjectPreferences.{{ $index }}.morning_priority" class="rounded text-violet-600"></td>
                                <td class="p-2"><input type="checkbox" wire:model="subjectPreferences.{{ $index }}.allow_double" class="rounded text-violet-600"></td>
                                <td class="p-2"><input type="number" min="0" max="10" wire:model="subjectPreferences.{{ $index }}.preferred_double_blocks" class="w-20 rounded border-gray-300"></td>
                                <td class="p-2"><input type="number" min="1" max="8" wire:model="subjectPreferences.{{ $index }}.max_per_day" class="w-20 rounded border-gray-300"></td>
                                <td class="p-2"><select multiple wire:model="subjectPreferences.{{ $index }}.avoid_weekday_ids" class="min-w-36 rounded border-gray-300 text-xs">@foreach($weekdays as $day)<option value="{{ $day->id }}">{{ $day->name }}</option>@endforeach</select></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <button type="button" wire:click="saveSubjectPreferences" class="mt-3 rounded-lg bg-slate-800 px-4 py-2 text-sm font-bold text-white hover:bg-slate-900"><i class="fas fa-save mr-1"></i>Save allocations</button>
        @endif
    </details>

    <details class="mt-4 rounded-lg border border-violet-100 bg-white p-4">
        <summary class="cursor-pointer font-bold text-gray-900">Teacher availability</summary>
        @if(empty($teacherAvailability))
            <p class="mt-3 text-sm font-semibold text-amber-800">No eligible subject teachers are assigned to this class yet.</p>
        @else
            <p class="mt-2 text-xs text-gray-600">Unavailable days and time windows are mandatory constraints for generation, suggestions, and manual edits.</p>
            <div class="mt-3 grid max-h-80 gap-2 overflow-y-auto md:grid-cols-2 xl:grid-cols-3">
                @foreach($teacherAvailability as $index => $availability)
                    <div class="rounded-lg border border-gray-200 p-3" wire:key="teacher-availability-{{ $availability['teacher_id'] }}-{{ $availability['weekday_id'] }}">
                        <div class="flex items-center justify-between gap-2"><span class="text-xs font-bold text-gray-900">{{ $availability['teacher'] }} · {{ $availability['weekday'] }}</span><label class="flex items-center gap-1 text-xs"><input type="checkbox" wire:model="teacherAvailability.{{ $index }}.is_available" class="rounded text-violet-600">Available</label></div>
                        <div class="mt-2 grid grid-cols-2 gap-2"><input type="time" wire:model="teacherAvailability.{{ $index }}.available_from" class="rounded border-gray-300 text-xs" title="Available from"><input type="time" wire:model="teacherAvailability.{{ $index }}.available_until" class="rounded border-gray-300 text-xs" title="Available until"></div>
                    </div>
                @endforeach
            </div>
            <button type="button" wire:click="saveTeacherAvailability" class="mt-3 rounded-lg bg-slate-800 px-4 py-2 text-sm font-bold text-white hover:bg-slate-900"><i class="fas fa-user-clock mr-1"></i>Save availability</button>
        @endif
    </details>

    <div class="mt-4 grid gap-4 lg:grid-cols-2">
        <div class="rounded-lg border border-violet-100 bg-white p-4">
            <h4 class="font-bold text-gray-900">2. Optional plain-language preferences</h4>
            <textarea wire:model="preferenceInstructions" rows="3" placeholder="Give English Language more morning slots and avoid Basic Science on Friday."
                class="mt-2 w-full rounded-lg border-gray-300 text-sm focus:border-violet-500 focus:ring-violet-500"></textarea>
            <button type="button" wire:click="interpretPreferenceInstructions" wire:loading.attr="disabled" wire:target="interpretPreferenceInstructions" class="mt-2 rounded-lg border border-violet-300 px-4 py-2 text-sm font-bold text-violet-700 hover:bg-violet-50 disabled:opacity-50">Interpret preferences</button>
            @if($preferenceExplanation)<p class="mt-2 text-xs text-gray-600">{{ $preferenceExplanation }}</p>@endif
        </div>
        <div class="rounded-lg border border-violet-100 bg-white p-4">
            <h4 class="font-bold text-gray-900">3. Generation rules</h4>
            <div class="mt-3 grid gap-3 sm:grid-cols-2">
                <label class="text-sm font-semibold text-gray-700">Regeneration mode
                    <select wire:model="generationMode" class="mt-1 w-full rounded-lg border-gray-300 text-sm">
                        <option value="">Choose every time…</option>
                        <option value="replace">Replace selected class</option>
                        <option value="preserve_locked">Preserve locked periods</option>
                        <option value="fill_empty">Fill empty periods only</option>
                    </select>
                    @error('generationMode')<span class="block text-xs text-red-600">{{ $message }}</span>@enderror
                </label>
                <label class="text-sm font-semibold text-gray-700">Parallel subject policy
                    <select wire:model="subjectClashPolicy" class="mt-1 w-full rounded-lg border-gray-300 text-sm"><option value="same_year">Prevent within same year</option><option value="all_school">Prevent school-wide</option><option value="off">Teacher clashes only</option></select>
                </label>
                <label class="text-sm font-semibold text-gray-700">Search safeguard
                    <input type="number" min="100" max="10000" wire:model="generationSearchLimit" class="mt-1 w-full rounded-lg border-gray-300 text-sm">
                </label>
                <label class="flex items-center gap-2 self-end rounded-lg border p-2 text-sm font-semibold text-gray-700"><input type="checkbox" wire:model="morningPriority" class="rounded text-violet-600">Prefer configured morning subjects</label>
            </div>
            @if($generationMode === 'replace')<p class="mt-2 text-xs font-bold text-red-700">Replace mode removes this selected class’s current cells when you save. Other classes are never changed.</p>@endif
            <button type="button" wire:click="generateSmartTimetable" wire:loading.attr="disabled" wire:target="generateSmartTimetable"
                class="mt-4 w-full rounded-lg bg-violet-600 px-5 py-3 font-black text-white hover:bg-violet-700 disabled:opacity-50">
                <span wire:loading.remove wire:target="generateSmartTimetable"><i class="fas fa-wand-magic-sparkles mr-2"></i>{{ $currentTimetable->timeSlots->flatMap->weekdays->isNotEmpty() ? 'Regenerate Timetable' : 'Generate Timetable with AI' }}</span>
                <span wire:loading wire:target="generateSmartTimetable"><i class="fas fa-spinner fa-spin mr-2"></i>Analysing constraints and building proposal…</span>
            </button>
        </div>
    </div>

    @if($generationPreview)
        <div class="mt-5 rounded-lg border border-indigo-200 bg-white p-4">
            <div class="flex flex-wrap items-center justify-between gap-2"><div><h4 class="font-black text-gray-900">Proposal preview — not saved</h4><p class="text-xs text-gray-500">Review this independently generated class proposal.</p></div><button wire:click="clearGenerationPreview" class="text-sm font-bold text-gray-600">Discard preview</button></div>
            <div class="mt-3 overflow-x-auto"><table class="min-w-[900px] w-full border-collapse text-xs"><thead><tr><th class="border bg-gray-50 p-2">Day</th>@foreach($timeSlots as $slot)<th class="border p-2 {{ $slot->is_break ? 'bg-amber-50' : 'bg-gray-50' }}">{{ $slot->label }}<br>{{ $slot->start_time }}</th>@endforeach</tr></thead><tbody>
                @foreach($weekdays as $day)<tr><th class="border bg-gray-50 p-2 text-left">{{ $day->name }}</th>@foreach($timeSlots as $slot)@php($previewCell = collect($generationPreview)->first(fn($cell) => (int)$cell['weekday_id'] === (int)$day->id && (int)$cell['slot_id'] === (int)$slot->id))<td class="border p-2 text-center {{ $slot->is_break ? 'bg-amber-50' : '' }}">@if($slot->is_break)<span class="font-bold text-amber-700">Break</span>@elseif($previewCell)<span class="font-bold text-indigo-800">{{ $subjects->find($previewCell['subject_id'])?->name }}</span><span class="mt-1 block text-[10px] text-gray-600">{{ $teacherNames[$previewCell['teacher_id']] ?? 'Teacher' }}@if($previewCell['block_uuid'] ?? null) · Double @endif</span>@else<span class="text-gray-400">Empty</span>@endif</td>@endforeach</tr>@endforeach
            </tbody></table></div>
            <div class="mt-4 flex flex-wrap gap-3"><button wire:click="saveGenerationDraft" class="rounded-lg bg-indigo-600 px-5 py-2.5 font-bold text-white hover:bg-indigo-700"><i class="fas fa-save mr-1"></i>Save Draft</button><span class="self-center text-xs text-gray-500">Publishing remains a separate validated action.</span></div>
        </div>
    @endif

    @if($generationValidation || $unscheduledSubjects)
        <div class="mt-5 grid gap-4 lg:grid-cols-2">
            <div class="rounded-lg border {{ empty($generationValidation['errors'] ?? []) ? 'border-emerald-200 bg-emerald-50' : 'border-red-200 bg-red-50' }} p-4"><h4 class="font-black text-gray-900">Validation report</h4>@forelse($generationValidation['errors'] ?? [] as $issue)<p class="mt-2 text-sm font-semibold text-red-800"><i class="fas fa-circle-exclamation mr-1"></i>{{ $issue['message'] }}</p>@empty<p class="mt-2 text-sm font-semibold text-emerald-800">No mandatory conflicts found.</p>@endforelse @foreach($generationValidation['warnings'] ?? [] as $issue)<p class="mt-2 text-sm text-amber-800"><i class="fas fa-triangle-exclamation mr-1"></i>{{ $issue['message'] }}</p>@endforeach</div>
            <div class="rounded-lg border border-amber-200 bg-amber-50 p-4"><h4 class="font-black text-gray-900">Unscheduled allocation report</h4>@forelse($unscheduledSubjects as $item)<div class="mt-2 border-t border-amber-200 pt-2 text-sm"><span class="font-bold">{{ $item['subject'] }}</span>: {{ $item['scheduled'] }}/{{ $item['required'] }} scheduled; {{ $item['remaining'] }} remaining.<span class="block text-xs text-amber-900">{{ $item['reason'] }}</span></div>@empty<p class="mt-2 text-sm font-semibold text-emerald-800">All configured weekly allocations are scheduled.</p>@endforelse</div>
        </div>
    @endif
</section>
