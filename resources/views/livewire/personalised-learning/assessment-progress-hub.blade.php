<div class="space-y-6">
    @if(session()->has('success'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">{{ session('success') }}</div>
    @endif

    <section class="overflow-hidden rounded-2xl bg-slate-950 px-6 py-7 text-white shadow-sm">
        <div class="flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.2em] text-violet-300">Assessment and progress</p>
                <h1 class="mt-2 text-3xl font-black">Progress against each learner's goals</h1>
                <p class="mt-2 max-w-3xl text-sm leading-6 text-slate-300">Existing assignment and CBT results become evidence for individual objectives. Grades remain in their original systems; this page preserves attempt history and prepares clear family reports.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('personalised-learning.index') }}" class="rounded-xl border border-white/20 bg-white/10 px-4 py-3 text-sm font-bold text-white"><i class="fas fa-arrow-left mr-2"></i>Programmes</a>
                <a href="{{ route('personalised-learning.plans') }}" class="rounded-xl border border-white/20 bg-white/10 px-4 py-3 text-sm font-bold text-white"><i class="fas fa-list-check mr-2"></i>Plans</a>
                <a href="{{ route('personalised-learning.delivery') }}" class="rounded-xl border border-white/20 bg-white/10 px-4 py-3 text-sm font-bold text-white"><i class="fas fa-calendar-check mr-2"></i>Delivery</a>
            </div>
        </div>
    </section>

    @if($canManageAssessments)
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="mb-5">
                <h2 class="text-xl font-black text-slate-900">Link existing assessment evidence</h2>
                <p class="mt-1 text-sm text-slate-500">Choose only objectives belonging to learners assigned to the course. Importing evidence never changes an assignment or CBT grade.</p>
            </div>
            <form wire:submit="linkAssessment" class="grid gap-4 md:grid-cols-2">
                <label><span class="mb-1.5 block text-sm font-semibold text-slate-700">Personalised course</span><select wire:model.live="courseId" class="w-full rounded-xl border-slate-300 text-sm"><option value="">Select course</option>@foreach($courses as $course)<option value="{{ $course->id }}">{{ $course->title }}</option>@endforeach</select>@error('courseId')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror</label>
                <label><span class="mb-1.5 block text-sm font-semibold text-slate-700">Assessment system</span><select wire:model.live="sourceType" class="w-full rounded-xl border-slate-300 text-sm">@foreach(\App\Models\PersonalisedLearning\AssessmentLink::SOURCE_TYPES as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select></label>
                <label class="md:col-span-2"><span class="mb-1.5 block text-sm font-semibold text-slate-700">Existing {{ $sourceType === 'assignment' ? 'assignment' : 'CBT assessment' }}</span><select wire:model="sourceId" class="w-full rounded-xl border-slate-300 text-sm"><option value="">Select assessment</option>@foreach($sourceType === 'assignment' ? $assignments : $assessments as $source)<option value="{{ $source->id }}">{{ $source->title }}</option>@endforeach</select>@error('sourceId')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror</label>
                @if($selectedCourse)
                    <label><span class="mb-1.5 block text-sm font-semibold text-slate-700">Course module <span class="font-normal text-slate-400">(optional)</span></span><select wire:model.live="courseModuleId" class="w-full rounded-xl border-slate-300 text-sm"><option value="">Course-level evidence</option>@foreach($selectedCourse->modules as $module)<option value="{{ $module->id }}">{{ $module->title }}</option>@endforeach</select></label>
                    <label><span class="mb-1.5 block text-sm font-semibold text-slate-700">Lesson <span class="font-normal text-slate-400">(optional)</span></span><select wire:model="lessonId" class="w-full rounded-xl border-slate-300 text-sm"><option value="">No specific lesson</option>@foreach($selectedCourse->modules->where('id', (int) $courseModuleId)->flatMap->lessons as $lesson)<option value="{{ $lesson->id }}">{{ $lesson->title }}</option>@endforeach</select></label>
                @endif
                <fieldset class="md:col-span-2 rounded-xl border border-violet-200 bg-violet-50/50 p-4">
                    <legend class="px-1 text-sm font-bold text-violet-950">Individual objectives measured</legend>
                    <div class="mt-2 grid max-h-64 gap-2 overflow-y-auto md:grid-cols-2">
                        @forelse($objectives as $objective)
                            <label class="flex items-start gap-2 rounded-lg bg-white p-3 text-sm text-slate-700"><input type="checkbox" wire:model="objectiveIds" value="{{ $objective->id }}" class="mt-0.5 rounded text-violet-600"><span><strong class="block text-slate-900">{{ $objective->title }}</strong>{{ $objective->learningPlan->studentRecord->user->name }}</span></label>
                        @empty
                            <p class="md:col-span-2 text-sm text-slate-500">Select a course with assigned learners to see eligible objectives.</p>
                        @endforelse
                    </div>
                    @error('objectiveIds')<span class="mt-2 block text-xs text-red-600">{{ $message }}</span>@enderror
                </fieldset>
                <div class="md:col-span-2 flex justify-end"><button class="rounded-xl bg-violet-700 px-5 py-2.5 text-sm font-bold text-white" wire:loading.attr="disabled"><span wire:loading.remove wire:target="linkAssessment">Link assessment</span><span wire:loading wire:target="linkAssessment">Linking…</span></button></div>
            </form>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-xl font-black text-slate-900">Linked assessments and attempt history</h2>
            <div class="mt-5 space-y-4">
                @forelse($links as $link)
                    <article class="rounded-xl border border-slate-200 p-4" wire:key="assessment-link-{{ $link->id }}">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                            <div><div class="flex flex-wrap items-center gap-2"><h3 class="font-black text-slate-900">{{ $link->title }}</h3><span class="rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-bold text-slate-600">{{ \App\Models\PersonalisedLearning\AssessmentLink::SOURCE_TYPES[$link->source_type] ?? $link->source_type }}</span></div><p class="mt-1 text-xs text-slate-500">{{ $link->course->title }}@if($link->module) · {{ $link->module->title }}@endif @if($link->lesson) · {{ $link->lesson->title }}@endif</p></div>
                            <button type="button" wire:click="syncEvidence({{ $link->id }})" class="rounded-lg bg-emerald-600 px-3 py-2 text-xs font-bold text-white" wire:loading.attr="disabled">Import new graded attempts</button>
                        </div>
                        <div class="mt-3 flex flex-wrap gap-2">@foreach($link->objectives as $objective)<span class="rounded-full bg-violet-50 px-2.5 py-1 text-xs font-semibold text-violet-700">{{ $objective->learningPlan->studentRecord->user->name }} · {{ $objective->title }}</span>@endforeach</div>
                        <div class="mt-4 overflow-x-auto"><table class="min-w-full text-left text-xs"><thead class="text-slate-500"><tr><th class="pb-2 pr-4">Learner</th><th class="pb-2 pr-4">Attempt</th><th class="pb-2 pr-4">Score</th><th class="pb-2 pr-4">Status</th><th class="pb-2">Assessed</th></tr></thead><tbody class="divide-y divide-slate-100">@forelse($link->evidence->sortByDesc('assessed_at') as $evidence)<tr><td class="py-2 pr-4 font-semibold text-slate-800">{{ $evidence->studentRecord->user->name }}</td><td class="py-2 pr-4">{{ $evidence->attempt_number }}</td><td class="py-2 pr-4">{{ $evidence->percentage !== null ? $evidence->percentage.'%' : 'Recorded' }}</td><td class="py-2 pr-4">{{ str($evidence->status)->replace('_', ' ')->title() }}</td><td class="py-2">{{ $evidence->assessed_at->format('j M Y, g:i a') }}</td></tr>@empty<tr><td colspan="5" class="py-4 text-slate-500">No published or teacher-graded attempts have been imported yet.</td></tr>@endforelse</tbody></table></div>
                    </article>
                @empty
                    <div class="rounded-xl border border-dashed border-slate-300 p-8 text-center text-sm text-slate-500">No assessments have been linked yet.</div>
                @endforelse
            </div>
        </section>
    @endif

    @if($canManageReports)
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div><h2 class="text-xl font-black text-slate-900">Prepare a progress report</h2><p class="mt-1 text-sm text-slate-500">The report starts as a draft and captures current objective progress plus assessment evidence for the period.</p></div>
            <form wire:submit="createReport" class="mt-5 grid gap-4 md:grid-cols-2">
                <label class="md:col-span-2"><span class="mb-1.5 block text-sm font-semibold text-slate-700">Learner plan</span><select wire:model="reportPlanId" class="w-full rounded-xl border-slate-300 text-sm"><option value="">Select learner</option>@foreach($plans as $plan)<option value="{{ $plan->id }}">{{ $plan->studentRecord->user->name }} · {{ $plan->learning_area ?: 'Personalised learning' }}</option>@endforeach</select>@error('reportPlanId')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror</label>
                <label class="md:col-span-2"><span class="mb-1.5 block text-sm font-semibold text-slate-700">Report title</span><input wire:model="reportTitle" class="w-full rounded-xl border-slate-300 text-sm" placeholder="November learning progress">@error('reportTitle')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror</label>
                <label><span class="mb-1.5 block text-sm font-semibold text-slate-700">Period starts</span><input type="date" wire:model="periodStartsOn" class="w-full rounded-xl border-slate-300 text-sm"></label>
                <label><span class="mb-1.5 block text-sm font-semibold text-slate-700">Period ends</span><input type="date" wire:model="periodEndsOn" class="w-full rounded-xl border-slate-300 text-sm">@error('periodEndsOn')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror</label>
                <label class="md:col-span-2"><span class="mb-1.5 block text-sm font-semibold text-slate-700">Progress summary</span><textarea rows="4" wire:model="progressSummary" class="w-full rounded-xl border-slate-300 text-sm"></textarea>@error('progressSummary')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror</label>
                <label><span class="mb-1.5 block text-sm font-semibold text-slate-700">Achievements</span><textarea rows="3" wire:model="achievements" class="w-full rounded-xl border-slate-300 text-sm"></textarea></label>
                <label><span class="mb-1.5 block text-sm font-semibold text-slate-700">Areas for attention</span><textarea rows="3" wire:model="areasForAttention" class="w-full rounded-xl border-slate-300 text-sm"></textarea></label>
                <label><span class="mb-1.5 block text-sm font-semibold text-slate-700">Recommended next steps</span><textarea rows="3" wire:model="recommendedNextSteps" class="w-full rounded-xl border-slate-300 text-sm"></textarea></label>
                <label><span class="mb-1.5 block text-sm font-semibold text-slate-700">Family-facing teacher comments</span><textarea rows="3" wire:model="teacherComments" class="w-full rounded-xl border-slate-300 text-sm"></textarea></label>
                <label class="md:col-span-2 rounded-xl border border-amber-200 bg-amber-50 p-4"><span class="mb-1.5 block text-sm font-bold text-amber-950"><i class="fas fa-lock mr-2"></i>Confidential staff observations</span><textarea rows="3" wire:model="confidentialObservations" class="w-full rounded-xl border-amber-300 bg-white text-sm"></textarea><span class="mt-2 block text-xs text-amber-800">Never shown to learners or parents, including after publication.</span></label>
                <div class="md:col-span-2 flex justify-end"><button class="rounded-xl bg-violet-700 px-5 py-2.5 text-sm font-bold text-white">Create draft report</button></div>
            </form>
        </section>
    @endif

    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 class="text-xl font-black text-slate-900">{{ $staffView ? 'Progress reports' : 'My progress reports' }}</h2>
        <div class="mt-5 space-y-4">
            @forelse($reports as $report)
                <article class="rounded-2xl border border-slate-200 p-5" wire:key="progress-report-{{ $report->id }}">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between"><div><div class="flex flex-wrap items-center gap-2"><h3 class="text-lg font-black text-slate-900">{{ $report->title }}</h3><span class="rounded-full px-2.5 py-1 text-xs font-bold {{ $report->status === 'published' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-800' }}">{{ str($report->status)->title() }}</span></div><p class="mt-1 text-sm text-slate-500">{{ $report->learningPlan->studentRecord->user->name }} · {{ $report->period_starts_on->format('j M Y') }}–{{ $report->period_ends_on->format('j M Y') }} · Version {{ $report->version }}</p></div>@if($canManageReports && $report->status === 'draft')<button type="button" wire:click="publishReport({{ $report->id }})" wire:confirm="Publish this report to the learner and verified parent? The confidential staff observations will remain hidden." class="rounded-lg bg-emerald-600 px-3 py-2 text-xs font-bold text-white">Publish report</button>@endif</div>
                    <div class="mt-4 grid gap-4 text-sm md:grid-cols-2"><div class="md:col-span-2"><h4 class="font-bold text-slate-800">Progress summary</h4><p class="mt-1 whitespace-pre-line leading-6 text-slate-600">{{ $report->progress_summary }}</p></div>@if($report->achievements)<div><h4 class="font-bold text-slate-800">Achievements</h4><p class="mt-1 whitespace-pre-line leading-6 text-slate-600">{{ $report->achievements }}</p></div>@endif @if($report->areas_for_attention)<div><h4 class="font-bold text-slate-800">Areas for attention</h4><p class="mt-1 whitespace-pre-line leading-6 text-slate-600">{{ $report->areas_for_attention }}</p></div>@endif @if($report->recommended_next_steps)<div><h4 class="font-bold text-slate-800">Next steps</h4><p class="mt-1 whitespace-pre-line leading-6 text-slate-600">{{ $report->recommended_next_steps }}</p></div>@endif @if($report->teacher_comments)<div><h4 class="font-bold text-slate-800">Teacher comments</h4><p class="mt-1 whitespace-pre-line leading-6 text-slate-600">{{ $report->teacher_comments }}</p></div>@endif</div>
                    <div class="mt-4 grid gap-2 sm:grid-cols-2">@foreach($report->objectives as $snapshot)<div class="rounded-xl bg-slate-50 p-3"><div class="flex items-start justify-between gap-3"><strong class="text-sm text-slate-800">{{ $snapshot->objective_title }}</strong><span class="text-xs font-black text-violet-700">{{ $snapshot->progress_percentage }}%</span></div><p class="mt-1 text-xs text-slate-500">{{ str($snapshot->progress_status)->replace('_', ' ')->title() }} · {{ $snapshot->evidence_count }} evidence record(s)@if($snapshot->latest_assessment_percentage !== null) · Latest {{ $snapshot->latest_assessment_percentage }}%@endif</p>@if($snapshot->evidence_summary)<p class="mt-2 text-xs leading-5 text-slate-600">{{ $snapshot->evidence_summary }}</p>@endif</div>@endforeach</div>
                    @if($staffView && $report->confidential_observations)<div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 p-4"><h4 class="text-sm font-bold text-amber-950"><i class="fas fa-lock mr-2"></i>Confidential staff observations</h4><p class="mt-1 whitespace-pre-line text-sm leading-6 text-amber-900">{{ $report->confidential_observations }}</p></div>@endif
                </article>
            @empty
                <div class="rounded-xl border border-dashed border-slate-300 p-10 text-center"><i class="fas fa-chart-line text-3xl text-slate-300"></i><p class="mt-3 text-sm font-semibold text-slate-600">{{ $staffView ? 'No progress reports have been prepared yet.' : 'Published progress reports will appear here.' }}</p></div>
            @endforelse
        </div>
    </section>
</div>
