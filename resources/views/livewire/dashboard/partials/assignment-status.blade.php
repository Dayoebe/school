@php
    $isFamilyAssignmentPanel = ($assignmentPanel['mode'] ?? null) === 'family';
    $pendingAssignments = (int) ($assignmentPanel['pending_count'] ?? 0);
    $overdueAssignments = (int) ($assignmentPanel['overdue_count'] ?? 0);
@endphp

<section class="overflow-hidden rounded-2xl border-2 {{ $pendingAssignments > 0 ? ($overdueAssignments > 0 ? 'border-red-400 bg-red-50 shadow-red-100' : 'border-amber-400 bg-amber-50 shadow-amber-100') : 'border-emerald-300 bg-emerald-50 shadow-emerald-100' }} shadow-lg">
    <div class="flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-start gap-4">
            <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl {{ $pendingAssignments > 0 ? ($overdueAssignments > 0 ? 'bg-red-600 text-white' : 'bg-amber-400 text-slate-950') : 'bg-emerald-600 text-white' }} shadow-sm">
                <i class="fas {{ $pendingAssignments > 0 ? 'fa-triangle-exclamation' : 'fa-circle-check' }} text-xl" aria-hidden="true"></i>
            </span>
            <div>
                <p class="text-xs font-black uppercase tracking-[0.18em] {{ $pendingAssignments > 0 ? ($overdueAssignments > 0 ? 'text-red-700' : 'text-amber-800') : 'text-emerald-700' }}">Assignment status</p>
                <h3 class="mt-1 text-2xl font-black text-slate-950">
                    @if ($isFamilyAssignmentPanel)
                        {{ $pendingAssignments > 0 ? $pendingAssignments.' assignment'.($pendingAssignments === 1 ? '' : 's').' still need attention' : 'All assigned work is submitted' }}
                    @else
                        {{ $pendingAssignments > 0 ? $pendingAssignments.' student submission'.($pendingAssignments === 1 ? '' : 's').' still pending' : 'Every assigned submission is in' }}
                    @endif
                </h3>
                <p class="mt-1 text-sm font-medium text-slate-700">
                    @if ($overdueAssignments > 0)
                        <span class="font-black text-red-700">{{ $overdueAssignments }} overdue.</span>
                    @endif
                    {{ (int) ($assignmentPanel['completed_count'] ?? $assignmentPanel['submitted_count'] ?? 0) }} completed/submitted.
                </p>
            </div>
        </div>

        <a href="{{ route('assignments.index') }}" wire:navigate class="inline-flex shrink-0 items-center justify-center rounded-xl bg-slate-950 px-5 py-3 text-sm font-black text-white shadow-sm transition hover:bg-slate-800">
            Open assignments <i class="fas fa-arrow-right ml-2" aria-hidden="true"></i>
        </a>
    </div>

    @if ($isFamilyAssignmentPanel && $pendingAssignments > 0)
        <div class="border-t border-black/10 bg-white/75 p-5">
            <div class="grid gap-3 lg:grid-cols-2">
                @foreach ($assignmentPanel['items'] ?? [] as $item)
                    <article class="rounded-xl border {{ $item['overdue'] ? 'border-red-300 bg-red-50' : 'border-amber-200 bg-white' }} p-4 shadow-sm">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                @if ($isParent)
                                    <p class="text-xs font-black uppercase tracking-wide text-sky-700">{{ $item['student'] }}</p>
                                @endif
                                <h4 class="mt-1 font-black text-slate-950">{{ $item['title'] }}</h4>
                                <p class="mt-1 text-sm text-slate-600">{{ $item['subject'] }}{{ $item['class'] ? ' · '.$item['class'] : '' }}</p>
                            </div>
                            <span class="shrink-0 rounded-full px-3 py-1 text-xs font-black {{ $item['overdue'] ? 'bg-red-600 text-white' : 'bg-amber-200 text-amber-950' }}">
                                {{ $item['overdue'] ? 'OVERDUE' : 'PENDING' }}
                            </span>
                        </div>
                        <p class="mt-3 text-xs font-bold {{ $item['overdue'] ? 'text-red-700' : 'text-slate-600' }}"><i class="far fa-clock mr-1"></i>Due {{ $item['due_label'] }}</p>
                    </article>
                @endforeach
            </div>
            @if (($assignmentPanel['hidden_count'] ?? 0) > 0)
                <p class="mt-3 text-sm font-bold text-slate-700">+{{ $assignmentPanel['hidden_count'] }} more pending assignment(s). Open Assignments to see all.</p>
            @endif
        </div>
    @elseif (! $isFamilyAssignmentPanel && ($assignmentPanel['items'] ?? []) !== [])
        <div class="border-t border-black/10 bg-white/80 p-5">
            <div class="space-y-4">
                @foreach ($assignmentPanel['items'] as $item)
                    <article class="rounded-xl border {{ $item['overdue'] ? 'border-red-300' : 'border-slate-200' }} bg-white p-4 shadow-sm">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                            <div>
                                <h4 class="font-black text-slate-950">{{ $item['title'] }}</h4>
                                <p class="mt-1 text-sm text-slate-600">{{ $item['subject'] }}{{ $item['class'] ? ' · '.$item['class'] : '' }}@if(!empty($item['teacher']) && !$isTeacher) · {{ $item['teacher'] }}@endif</p>
                                <p class="mt-1 text-xs font-semibold text-slate-500">Due {{ $item['due_label'] }}</p>
                            </div>
                            <div class="flex shrink-0 gap-2">
                                <span class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-black text-emerald-800">{{ $item['submitted_count'] }} done</span>
                                <span class="rounded-full {{ $item['pending_count'] > 0 ? 'bg-red-100 text-red-800' : 'bg-slate-100 text-slate-600' }} px-3 py-1 text-xs font-black">{{ $item['pending_count'] }} not submitted</span>
                            </div>
                        </div>

                        <div class="mt-4 grid gap-3 md:grid-cols-2">
                            <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-3">
                                <p class="text-xs font-black uppercase tracking-wide text-emerald-800">Done</p>
                                <p class="mt-2 text-sm leading-6 text-emerald-950">
                                    {{ $item['submitted_names'] !== [] ? implode(', ', $item['submitted_names']) : 'No submissions yet.' }}
                                    @if ($item['submitted_hidden'] > 0)<span class="font-black"> +{{ $item['submitted_hidden'] }} more</span>@endif
                                </p>
                            </div>
                            <div class="rounded-xl border {{ $item['pending_count'] > 0 ? 'border-red-200 bg-red-50' : 'border-slate-200 bg-slate-50' }} p-3">
                                <p class="text-xs font-black uppercase tracking-wide {{ $item['pending_count'] > 0 ? 'text-red-800' : 'text-slate-600' }}">Not submitted</p>
                                <p class="mt-2 text-sm leading-6 {{ $item['pending_count'] > 0 ? 'text-red-950' : 'text-slate-600' }}">
                                    {{ $item['pending_names'] !== [] ? implode(', ', $item['pending_names']) : 'Everyone has submitted.' }}
                                    @if ($item['pending_hidden'] > 0)<span class="font-black"> +{{ $item['pending_hidden'] }} more</span>@endif
                                </p>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    @endif
</section>
