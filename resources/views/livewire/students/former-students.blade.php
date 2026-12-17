<div class="min-h-screen bg-gray-50 px-4 py-8 dark:bg-gray-900 sm:px-6 lg:px-8">
    <div class="mx-auto max-w-7xl space-y-6">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <p class="text-sm font-semibold uppercase tracking-wide text-indigo-600 dark:text-indigo-400">Student records</p>
                <h1 class="mt-1 text-3xl font-bold text-gray-900 dark:text-white">Former Students & Exit History</h1>
                <p class="mt-2 text-gray-600 dark:text-gray-400">Graduations, transfers, withdrawals, expulsions and inactive records remain outside normal classes while their academic history is preserved.</p>
            </div>
            @can('graduate student')
                <a href="{{ route('students.graduate') }}" wire:navigate class="inline-flex items-center justify-center gap-2 rounded-lg bg-indigo-600 px-5 py-3 font-semibold text-white shadow-sm transition hover:bg-indigo-700">
                    <i class="fas fa-graduation-cap"></i>
                    Manage Graduations
                </a>
            @endcan
        </div>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
            @foreach([
                ['label' => 'Former students', 'value' => $summary['students'], 'icon' => 'fa-users', 'style' => 'bg-indigo-100 text-indigo-700 dark:bg-indigo-900/30 dark:text-indigo-300'],
                ['label' => 'Graduated', 'value' => $summary['graduated'], 'icon' => 'fa-graduation-cap', 'style' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300'],
                ['label' => 'Transferred', 'value' => $summary['transferred'], 'icon' => 'fa-arrow-right-arrow-left', 'style' => 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-300'],
                ['label' => 'Withdrawn', 'value' => $summary['withdrawn'], 'icon' => 'fa-person-walking-arrow-right', 'style' => 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-300'],
                ['label' => 'Expelled', 'value' => $summary['expelled'], 'icon' => 'fa-user-slash', 'style' => 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-300'],
            ] as $card)
                <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-500 dark:text-gray-400">{{ $card['label'] }}</p>
                            <p class="mt-1 text-3xl font-bold text-gray-900 dark:text-white">{{ number_format($card['value']) }}</p>
                        </div>
                        <span class="flex h-11 w-11 items-center justify-center rounded-full {{ $card['style'] }}">
                            <i class="fas {{ $card['icon'] }}"></i>
                        </span>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
            <div class="grid gap-4 md:grid-cols-3">
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300" for="former-search">Search student</label>
                    <input id="former-search" type="search" wire:model.live.debounce.300ms="search" placeholder="Name or admission number" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-white">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300" for="former-status">Status</label>
                    <select id="former-status" wire:model.live="status" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-white">
                        <option value="all">All former students</option>
                        @foreach($statusOptions as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300" for="former-year">Academic year</label>
                    <select id="former-year" wire:model.live="academicYearId" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-white">
                        <option value="">All academic years</option>
                        @foreach($academicYears as $academicYear)
                            <option value="{{ $academicYear->id }}">{{ $academicYear->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            @if($search !== '' || $status !== 'all' || $academicYearId !== '')
                <button type="button" wire:click="clearFilters" class="mt-4 text-sm font-semibold text-indigo-600 hover:text-indigo-800 dark:text-indigo-400">Clear filters</button>
            @endif
        </div>

        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                    <thead class="bg-gray-50 dark:bg-gray-900/60">
                        <tr>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Student</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Status</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Last class</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Academic period</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Date</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Details</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        @forelse($records as $record)
                            @php
                                $badge = match($record['status']) {
                                    'graduated' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/30 dark:text-emerald-300',
                                    'transferred' => 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-300',
                                    'withdrawn' => 'bg-amber-100 text-amber-800 dark:bg-amber-900/30 dark:text-amber-300',
                                    'expelled' => 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-300',
                                    default => 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300',
                                };
                            @endphp
                            <tr wire:key="{{ $record['key'] }}" class="hover:bg-gray-50 dark:hover:bg-gray-700/40">
                                <td class="px-5 py-4">
                                    <div class="font-semibold text-gray-900 dark:text-white">{{ $record['name'] }}</div>
                                    <div class="text-sm text-gray-500">{{ $record['admission_number'] ?: 'No admission number' }}</div>
                                    @if($record['user_deleted'])
                                        <span class="text-xs text-red-600">Account archived</span>
                                    @endif
                                </td>
                                <td class="px-5 py-4">
                                    <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold {{ $badge }}">{{ $record['status_label'] }}</span>
                                </td>
                                <td class="px-5 py-4 text-sm text-gray-700 dark:text-gray-300">
                                    {{ $record['last_class'] ?: 'Not recorded' }}
                                    @if($record['last_section'])
                                        <span class="text-gray-500">· {{ $record['last_section'] }}</span>
                                    @endif
                                </td>
                                <td class="px-5 py-4 text-sm text-gray-700 dark:text-gray-300">
                                    <div>{{ $record['academic_year'] ?: 'Not recorded' }}</div>
                                    @if($record['semester'])
                                        <div class="text-xs text-gray-500">{{ $record['semester'] }}</div>
                                    @endif
                                </td>
                                <td class="px-5 py-4 text-sm text-gray-700 dark:text-gray-300">
                                    <div class="text-xs text-gray-500">{{ $record['date_label'] }}</div>
                                    <div>{{ $record['event_date']?->format('d M Y') ?? 'Not recorded' }}</div>
                                </td>
                                <td class="max-w-xs px-5 py-4 text-sm text-gray-700 dark:text-gray-300">
                                    @if($record['certificate_number'])
                                        <div><span class="font-medium">Certificate:</span> {{ $record['certificate_number'] }}</div>
                                    @endif
                                    <div class="line-clamp-2">{{ $record['reason'] ?: 'No reason or remarks recorded.' }}</div>
                                    @if($record['recorded_by'])
                                        <div class="mt-1 text-xs text-gray-500">Recorded by {{ $record['recorded_by'] }}</div>
                                    @endif
                                    @if($record['user_id'] && !$record['user_deleted'] && auth()->user()->can('read student'))
                                        <a href="{{ route('students.show', $record['user_id']) }}" wire:navigate class="mt-2 inline-block font-semibold text-indigo-600 hover:text-indigo-800 dark:text-indigo-400">View student history</a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-16 text-center">
                                    <i class="fas fa-box-archive mb-3 text-4xl text-gray-300"></i>
                                    <h2 class="text-lg font-semibold text-gray-700 dark:text-gray-300">No matching former-student records</h2>
                                    <p class="mt-1 text-gray-500">Try clearing the filters or record a graduation or lifecycle status first.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($records->hasPages())
                <div class="border-t border-gray-200 px-5 py-4 dark:border-gray-700">
                    {{ $records->links() }}
                </div>
            @endif
        </div>

        <div class="rounded-lg border border-blue-200 bg-blue-50 p-4 text-sm text-blue-900 dark:border-blue-900 dark:bg-blue-950/30 dark:text-blue-200">
            <strong>Date note:</strong> graduations use the actual graduation date. Other lifecycle records show when the status was recorded. Older converted records may not contain the student's original departure date.
        </div>
    </div>
</div>
