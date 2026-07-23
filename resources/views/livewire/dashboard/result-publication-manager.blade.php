<section class="rounded-[1.75rem] border border-violet-200 bg-violet-50 p-6 shadow-sm">
    <div class="flex flex-col gap-5 xl:flex-row xl:items-start xl:justify-between">
        <div class="max-w-2xl">
            <p class="text-xs font-semibold uppercase tracking-[0.28em] text-violet-700">Result Release Control</p>
            <h2 class="mt-2 text-2xl font-bold text-slate-900">Publish results when computation is complete</h2>
            <p class="mt-2 text-sm leading-6 text-slate-600">
                Unpublished results remain available to staff for computation and review, but are hidden from parent and student accounts.
            </p>
        </div>

        <div class="grid w-full gap-3 sm:grid-cols-2 xl:max-w-xl">
            <label class="block">
                <span class="mb-1 block text-xs font-semibold uppercase tracking-wider text-slate-600">Academic year</span>
                <select wire:model.live="academicYearId"
                    class="w-full rounded-xl border-violet-200 bg-white px-4 py-3 text-sm text-slate-900 shadow-sm focus:border-violet-400 focus:ring-violet-300">
                    <option value="">Select academic year</option>
                    @foreach($academicYears as $academicYear)
                        <option value="{{ $academicYear->id }}">{{ $academicYear->name }}</option>
                    @endforeach
                </select>
            </label>

            <label class="block">
                <span class="mb-1 block text-xs font-semibold uppercase tracking-wider text-slate-600">Term</span>
                <select wire:model.live="semesterId"
                    class="w-full rounded-xl border-violet-200 bg-white px-4 py-3 text-sm text-slate-900 shadow-sm focus:border-violet-400 focus:ring-violet-300">
                    <option value="">Select term</option>
                    @foreach($semesters as $semester)
                        <option value="{{ $semester->id }}">{{ $semester->name }}</option>
                    @endforeach
                </select>
            </label>
        </div>
    </div>

    @if($statusMessage)
        <div class="mt-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
            {{ $statusMessage }}
        </div>
    @endif

    @error('publication')
        <div class="mt-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-800">
            <i class="fas fa-triangle-exclamation mr-2"></i>{{ $message }}
        </div>
    @enderror

    <div class="mt-6 grid gap-4 lg:grid-cols-2">
        <div class="rounded-2xl border {{ $termPublished ? 'border-emerald-200 bg-emerald-50' : 'border-amber-200 bg-amber-50' }} p-5">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.22em] {{ $termPublished ? 'text-emerald-700' : 'text-amber-700' }}">Term result</p>
                    <p class="mt-2 text-lg font-bold text-slate-900">{{ $termPublished ? 'Visible to families' : 'Hidden from families' }}</p>
                    <p class="mt-1 text-sm text-slate-600">Controls the selected academic year and term.</p>
                    @if($termReadiness)
                        <p class="mt-3 text-sm font-semibold {{ ($termReadiness['ready'] ?? false) ? 'text-emerald-700' : 'text-rose-700' }}">
                            {{ number_format($termReadiness['completed'] ?? 0) }} of
                            {{ number_format($termReadiness['expected'] ?? 0) }} required entries completed
                            @if(($termReadiness['missing'] ?? 0) > 0)
                                · {{ number_format($termReadiness['missing']) }} missing
                            @endif
                        </p>
                    @endif
                </div>
                <span class="rounded-full px-3 py-1 text-xs font-bold {{ $termPublished ? 'bg-emerald-200 text-emerald-900' : 'bg-amber-200 text-amber-900' }}">
                    {{ $termPublished ? 'Published' : 'Draft' }}
                </span>
            </div>
            <button type="button" wire:click="toggleTermPublication"
                wire:confirm="{{ $termPublished ? 'Hide this term result from all parents and students?' : 'Publish this term result to all parents and students?' }}"
                @disabled(!$academicYearId || !$semesterId || (!$termPublished && !($termReadiness['ready'] ?? false)))
                class="mt-5 inline-flex items-center rounded-xl px-5 py-3 text-sm font-semibold text-white shadow-sm disabled:cursor-not-allowed disabled:opacity-50 {{ $termPublished ? 'bg-rose-600 hover:bg-rose-700' : 'bg-emerald-600 hover:bg-emerald-700' }}">
                <i class="fas {{ $termPublished ? 'fa-eye-slash' : 'fa-paper-plane' }} mr-2"></i>
                {{ $termPublished ? 'Unpublish term result' : 'Publish term result' }}
            </button>
        </div>

        <div class="rounded-2xl border {{ $annualPublished ? 'border-emerald-200 bg-emerald-50' : 'border-amber-200 bg-amber-50' }} p-5">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.22em] {{ $annualPublished ? 'text-emerald-700' : 'text-amber-700' }}">Annual result</p>
                    <p class="mt-2 text-lg font-bold text-slate-900">{{ $annualPublished ? 'Visible to families' : 'Hidden from families' }}</p>
                    <p class="mt-1 text-sm text-slate-600">Controls the complete selected academic year.</p>
                    @if($annualReadiness)
                        <p class="mt-3 text-sm font-semibold {{ ($annualReadiness['ready'] ?? false) ? 'text-emerald-700' : 'text-rose-700' }}">
                            @if($annualReadiness['reason'] ?? null)
                                {{ $annualReadiness['reason'] }}
                            @else
                                {{ number_format($annualReadiness['completed'] ?? 0) }} of
                                {{ number_format($annualReadiness['expected'] ?? 0) }} required entries completed
                                @if(($annualReadiness['missing'] ?? 0) > 0)
                                    · {{ number_format($annualReadiness['missing']) }} missing
                                @endif
                            @endif
                        </p>
                    @endif
                </div>
                <span class="rounded-full px-3 py-1 text-xs font-bold {{ $annualPublished ? 'bg-emerald-200 text-emerald-900' : 'bg-amber-200 text-amber-900' }}">
                    {{ $annualPublished ? 'Published' : 'Draft' }}
                </span>
            </div>
            <button type="button" wire:click="toggleAnnualPublication"
                wire:confirm="{{ $annualPublished ? 'Hide this annual result from all parents and students?' : 'Publish this annual result to all parents and students?' }}"
                @disabled(!$academicYearId || (!$annualPublished && !($annualReadiness['ready'] ?? false)))
                class="mt-5 inline-flex items-center rounded-xl px-5 py-3 text-sm font-semibold text-white shadow-sm disabled:cursor-not-allowed disabled:opacity-50 {{ $annualPublished ? 'bg-rose-600 hover:bg-rose-700' : 'bg-violet-600 hover:bg-violet-700' }}">
                <i class="fas {{ $annualPublished ? 'fa-eye-slash' : 'fa-calendar-check' }} mr-2"></i>
                {{ $annualPublished ? 'Unpublish annual result' : 'Publish annual result' }}
            </button>
        </div>
    </div>
</section>
