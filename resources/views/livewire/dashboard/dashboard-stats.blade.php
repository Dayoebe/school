<div class="dashboard-overview space-y-6 pb-4">
    @if ($loading)
        <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
            <p class="text-slate-600">Loading dashboard data...</p>
        </div>
    @else
        @php
            $user = auth()->user();
            $formatMinor = fn (int $amount) => \Brick\Money\Money::ofMinor($amount, config('app.currency'))
                ->formatTo(app()->getLocale());

            $roleTheme = match (true) {
                $isSuperAdmin => [
                    'badge' => 'bg-slate-50 text-slate-950',
                    'panel' => 'border-slate-200 bg-slate-50',
                    'soft' => 'bg-slate-50 text-sky-700',
                ],
                $isStaff => [
                    'badge' => 'bg-slate-50 text-slate-950',
                    'panel' => 'border-slate-200 bg-slate-50',
                    'soft' => 'bg-slate-50 text-sky-700',
                ],
                $isStudent => [
                    'badge' => 'bg-slate-50 text-slate-950',
                    'panel' => 'border-slate-200 bg-slate-50',
                    'soft' => 'bg-slate-50 text-sky-700',
                ],
                $isParent => [
                    'badge' => 'bg-slate-50 text-slate-950',
                    'panel' => 'border-slate-200 bg-slate-50',
                    'soft' => 'bg-slate-50 text-sky-700',
                ],
                default => [
                    'badge' => 'bg-slate-50 text-slate-950',
                    'panel' => 'border-slate-200 bg-slate-50',
                    'soft' => 'bg-slate-50 text-slate-900',
                ],
            };

            $roleSummary = match (true) {
                $isSuperAdmin => 'You are controlling the school-wide setup, operations, and reporting from one place.',
                $isRestrictedTeacher
                    => 'Your dashboard is limited to your assigned classes, subjects, and core teacher workflows only.',
                $isTeacher
                    => 'Your dashboard shows the classes and subjects assigned to you, together with your teacher tools.',
                $isStaff
                    => 'Your dashboard is focused on the classes, records, and workflows you are allowed to manage.',
                $isStudent => 'Your dashboard is focused on your current class work, results, and exam access only.',
                $isParent
                    => 'Your dashboard keeps your linked children, results, and welfare information in one place.',
                default => 'Your dashboard shows the tools and information available to this account.',
            };

            $pulseCards = $isStaff
                ? array_values(
                    array_filter(
                        [
                            [
                                'label' => 'Active Students',
                                'value' => $snapshot['active_students'] ?? 0,
                                'helper' => 'Students currently assigned to instructional classes',
                                'icon' => 'fas fa-user-graduate',
                            ],
                            [
                                'label' => 'Attendance Today',
                                'value' => isset($snapshot['attendance_rate'])
                                    ? $snapshot['attendance_rate'] . '%'
                                    : 'Not taken',
                                'helper' => 'Present and late students recorded today',
                                'icon' => 'fas fa-user-check',
                            ],
                            [
                                'label' => 'Pending Admissions',
                                'value' => $snapshot['pending_admissions'] ?? 0,
                                'helper' => 'Applications awaiting a decision',
                                'icon' => 'fas fa-user-plus',
                            ],
                            [
                                'label' => 'Overdue Invoices',
                                'value' => $snapshot['overdue_invoices'] ?? 0,
                                'helper' => 'Invoices with an outstanding balance',
                                'icon' => 'fas fa-receipt',
                            ],
                            [
                                'label' => 'Result Approval',
                                'value' => isset($snapshot['result_completion'])
                                    ? $snapshot['result_completion'] . '%'
                                    : 'Not started',
                                'helper' => 'Current-term entries approved',
                                'icon' => 'fas fa-chart-line',
                            ],
                        ],
                        fn($card) => !in_array($card['label'], ['Pending Admissions', 'Overdue Invoices'], true) ||
                            ($card['label'] === 'Pending Admissions' && $user->can('read admission registration')) ||
                            ($card['label'] === 'Overdue Invoices' && $user->can('read fee invoice')),
                    ),
                )
                : array_values(
                    array_filter(
                        [
                            [
                                'label' => 'Active Notices',
                                'value' => $snapshot['active_notices'] ?? 0,
                                'helper' => 'Current school announcements',
                                'icon' => 'fas fa-bullhorn',
                            ],
                            [
                                'label' => 'Ongoing Exams',
                                'value' => $snapshot['ongoing_exams'] ?? 0,
                                'helper' => 'Exam windows active right now',
                                'icon' => 'fas fa-hourglass-half',
                            ],
                            [
                                'label' => 'Upcoming Exams',
                                'value' => $snapshot['upcoming_exams'] ?? 0,
                                'helper' => 'Scheduled next in the exam calendar',
                                'icon' => 'fas fa-calendar-alt',
                            ],
                            [
                                'label' => 'Published CBT Results',
                                'value' => $snapshot['published_exams'] ?? 0,
                                'helper' => 'CBT assessments with visible results',
                                'icon' => 'fas fa-check-circle',
                            ],
                            [
                                'label' => 'Term Results',
                                'value' => $snapshot['term_results'] ?? 0,
                                'helper' => 'Current-term result entries',
                                'icon' => 'fas fa-chart-line',
                            ],
                        ],
                        fn($card) => !($isStudent || $isParent) ||
                            $card['label'] !== 'Term Results' ||
                            ($card['value'] ?? 0) > 0,
                    ),
                );

            $staffMetrics = collect([
                [
                    'label' => 'Schools',
                    'value' => $stats['schools'] ?? 0,
                    'route' => 'schools.index',
                    'visible' => $isSuperAdmin,
                    'permissions' => ['read school', 'create school', 'manage school settings'],
                ],
                [
                    'label' => 'Active Students',
                    'value' => $stats['active_students'] ?? 0,
                    'route' => 'students.index',
                    'visible' => $isStaff,
                    'permissions' => ['read student'],
                ],
                [
                    'label' => 'Inactive Students',
                    'value' => $stats['inactive_students'] ?? 0,
                    'route' => 'students.index',
                    'visible' => $isStaff,
                    'permissions' => ['read student'],
                ],
                [
                    'label' => 'Teachers',
                    'value' => $stats['teachers'] ?? 0,
                    'route' => 'teachers.index',
                    'visible' => $isStaff,
                    'permissions' => ['read teacher'],
                ],
                [
                    'label' => 'Parents',
                    'value' => $stats['parents'] ?? 0,
                    'route' => 'parents.index',
                    'visible' => $isStaff,
                    'permissions' => ['read parent'],
                ],
                [
                    'label' => 'Subjects',
                    'value' => $stats['subjects'] ?? 0,
                    'route' => 'subjects.index',
                    'visible' => $isStaff,
                    'permissions' => ['read subject'],
                ],
                [
                    'label' => 'CBT Assessments',
                    'value' => $stats['total_exams'] ?? 0,
                    'route' => 'cbt.manage',
                    'visible' => $isStaff,
                    'permissions' => ['manage cbt'],
                ],
                [
                    'label' => 'Notices',
                    'value' => $stats['total_notices'] ?? 0,
                    'route' => 'notices.index',
                    'visible' => $isStaff,
                    'permissions' => ['read notice', 'create notice', 'update notice'],
                ],
                [
                    'label' => 'Graduated',
                    'value' => $stats['graduated_students'] ?? 0,
                    'route' => 'students.graduations',
                    'visible' => $isStaff,
                    'permissions' => ['read student'],
                ],
            ])
                ->filter(function ($metric) use ($user) {
                    if (($metric['visible'] ?? true) === false) {
                        return false;
                    }

                    if (!empty($metric['permissions'])) {
                        foreach ($metric['permissions'] as $permission) {
                            if (is_string($permission) && $user->can($permission)) {
                                return true;
                            }
                        }

                        return false;
                    }

                    return true;
                })
                ->values();

            $studentHighlights = [
                ['label' => 'Admission No.', 'value' => $studentPanel['admission_number'] ?? 'N/A'],
                ['label' => 'Class', 'value' => $studentPanel['class_name'] ?? 'Not assigned'],
                ['label' => 'Section', 'value' => $studentPanel['section_name'] ?? 'Not assigned'],
                ['label' => 'Subjects', 'value' => $studentPanel['subject_count'] ?? 0],
                ['label' => 'Result Entries', 'value' => $studentPanel['result_count'] ?? 0],
                ['label' => 'Approved Results', 'value' => $studentPanel['approved_result_count'] ?? 0],
                ['label' => 'Average Score', 'value' => $studentPanel['average_score'] ?? '0.0'],
            ];

            $staffMetricTones = [
                'bg-slate-50 text-slate-700',
                'bg-slate-50 text-slate-950',
                'bg-slate-50 text-slate-700',
                'bg-slate-50 text-slate-950',
                'bg-slate-50 text-slate-700',
                'bg-slate-50 text-slate-950',
                'bg-slate-50 text-slate-700',
                'bg-slate-50 text-slate-700',
            ];

            $studentHighlightTones = [
                'bg-slate-50 text-slate-700',
                'bg-slate-50 text-slate-950',
                'bg-slate-50 text-slate-700',
                'bg-slate-50 text-slate-700',
                'bg-slate-50 text-slate-700',
                'bg-slate-50 text-slate-700',
                'bg-slate-50 text-slate-950',
            ];

            $parentChildTones = [
                'bg-slate-50 text-slate-700',
                'bg-slate-50 text-slate-700',
                'bg-slate-50 text-slate-700',
                'bg-slate-50 text-slate-700',
                'bg-slate-50 text-slate-700',
                'bg-slate-50 text-slate-700',
            ];

            $teacherManagedClasses = collect($teacherPanel['managed_classes'] ?? []);
            $teacherSubjectAssignments = collect($teacherPanel['subject_assignments'] ?? []);
            $teacherFocusItems = $teacherPanel['focus_items'] ?? [];
            $teacherFeeArrears = $teacherPanel['fee_arrears'] ?? ['unpaid_count' => 0, 'hidden_count' => 0, 'students' => []];
            $teacherHighlights = [
                ['label' => 'Managed Classes', 'value' => $teacherPanel['class_teacher_classes'] ?? 0],
                ['label' => 'Teaching Classes', 'value' => $teacherPanel['teaching_classes'] ?? 0],
                ['label' => 'Assigned Subjects', 'value' => $teacherPanel['assigned_subjects'] ?? 0],
                ['label' => 'Subject-Class Loads', 'value' => $teacherPanel['teaching_assignments'] ?? 0],
                ['label' => 'Managed Students', 'value' => $teacherPanel['managed_students'] ?? 0],
                ['label' => 'Teacher Tools', 'value' => $teacherPanel['teacher_tools'] ?? 0],
            ];

            $teacherHighlightTones = [
                'bg-slate-50 text-slate-700',
                'bg-slate-50 text-slate-700',
                'bg-slate-50 text-slate-950',
                'bg-slate-50 text-slate-700',
                'bg-slate-50 text-slate-950',
                'bg-slate-50 text-slate-700',
            ];
        @endphp

        <section class="dashboard-welcome overflow-hidden rounded-2xl border border-slate-200 bg-gradient-to-br from-slate-900 via-slate-800 to-sky-900 p-6 text-white shadow-lg shadow-slate-200/80">
            <div class="flex flex-col gap-6 xl:flex-row xl:items-end xl:justify-between">
                <div class="max-w-3xl">
                    <span class="dashboard-badge inline-flex items-center rounded-full border border-white/15 bg-white/10 px-3 py-1 text-[11px] font-bold uppercase tracking-[0.18em] text-slate-100 backdrop-blur-sm">
                        {{ $roleLabel }}
                    </span>
                    <h2 class="mt-4 text-3xl font-black tracking-tight text-white">Welcome back, {{ $user->name }}</h2>
                    <p class="mt-3 max-w-2xl text-sm leading-6 text-slate-200/90">{{ $roleSummary }}</p>
                </div>

                <dl class="grid w-full max-w-xl gap-3 sm:grid-cols-3">
                    <div class="rounded-2xl border border-white/10 bg-white/5 p-3 backdrop-blur-sm">
                        <dt class="text-[10px] font-semibold uppercase tracking-[0.18em] text-slate-300">Academic year</dt>
                        <dd class="mt-2 text-sm font-bold text-white">{{ $academicContext['academic_year'] ?? 'Not set' }}</dd>
                    </div>
                    <div class="rounded-2xl border border-white/10 bg-white/5 p-3 backdrop-blur-sm">
                        <dt class="text-[10px] font-semibold uppercase tracking-[0.18em] text-slate-300">Term</dt>
                        <dd class="mt-2 text-sm font-bold text-white">{{ $academicContext['semester'] ?? 'Not set' }}</dd>
                    </div>
                    <div class="rounded-2xl border border-white/10 bg-white/5 p-3 backdrop-blur-sm">
                        <dt class="text-[10px] font-semibold uppercase tracking-[0.18em] text-slate-300">Today</dt>
                        <dd class="mt-2 text-sm font-bold text-white">@include('partials.live-dashboard-clock', [
                            'fallback' => $academicContext['today'] ?? null,
                        ])</dd>
                    </div>
                </dl>
            </div>
        </section>
        <div class="dashboard-metric-grid">
            @foreach ($pulseCards as $pulseCard)
                <article class="dashboard-metric overflow-hidden rounded-2xl border border-slate-200 bg-white p-4 shadow-sm transition duration-200 hover:-translate-y-1 hover:shadow-lg">
                    <div class="dashboard-metric-label mb-3 flex items-center justify-between gap-3">
                        <span class="text-[11px] font-semibold uppercase tracking-[0.16em] text-slate-500">{{ $pulseCard['label'] }}</span>
                        <i class="{{ $pulseCard['icon'] }} flex h-9 w-9 items-center justify-center rounded-xl bg-sky-50 text-base text-sky-700" aria-hidden="true"></i>
                    </div>
                    <p class="dashboard-metric-value text-3xl font-black tracking-tight text-slate-900">{{ $pulseCard['value'] }}</p>
                    <p class="dashboard-metric-help mt-2 text-sm leading-6 text-slate-600">{{ $pulseCard['helper'] }}</p>
                </article>
            @endforeach
        </div>

        @if ($assignmentPanel !== [])
            @include('livewire.dashboard.partials.assignment-status')
        @endif

        @if ($isStaff && $attentionItems !== [])
            <section class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-sky-700">Action centre</p>
                        <h3 class="mt-2 text-2xl font-bold text-slate-900">Needs attention</h3>
                        <p class="mt-2 text-sm text-slate-600">Open records that may need a decision or follow-up.</p>
                    </div>
                    <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700">
                        {{ count($attentionItems) }} active
                    </span>
                </div>

                <div class="mt-5 grid gap-3 md:grid-cols-2 xl:grid-cols-3">
                    @foreach ($attentionItems as $item)
                        <a href="{{ route($item['route'], $item['routeParameters'] ?? []) }}{{ isset($item['fragment']) ? '#'.$item['fragment'] : '' }}" wire:navigate
                            class="group flex items-start gap-4 rounded-xl border border-slate-200 bg-slate-50 p-4 transition hover:border-sky-300 hover:bg-sky-50">
                            <span
                                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-white text-sky-700 shadow-sm">
                                <i class="{{ $item['icon'] }}" aria-hidden="true"></i>
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="flex items-center justify-between gap-3">
                                    <strong class="text-sm text-slate-900">{{ $item['title'] }}</strong>
                                    <span
                                        class="rounded-full bg-slate-900 px-2.5 py-1 text-xs font-bold text-white">{{ $item['count'] }}</span>
                                </span>
                                <span
                                    class="mt-1 block text-xs leading-5 text-slate-600">{{ $item['description'] }}</span>
                            </span>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        @if ($isTeacher && $teacherPanel !== [])
            <section class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                <div
                    class="flex flex-col gap-4 border-b border-slate-200 pb-5 lg:flex-row lg:items-end lg:justify-between">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-sky-700">Teacher Overview</p>
                        <h3 class="mt-2 text-3xl font-black text-slate-900">Your assigned classes and subjects</h3>
                        <p class="mt-3 max-w-3xl text-sm leading-6 text-slate-600">
                            View the classes you manage, the subjects you teach, and the tools available to your
                            account.
                        </p>
                    </div>
                    <div class="rounded-2xl bg-slate-50 px-4 py-3 text-sm font-medium text-sky-700">
                        {{ $teacherManagedClasses->count() }} managed
                        class{{ $teacherManagedClasses->count() === 1 ? '' : 'es' }} •
                        {{ $teacherSubjectAssignments->count() }} teaching
                        assignment{{ $teacherSubjectAssignments->count() === 1 ? '' : 's' }}
                    </div>
                </div>

                <div class="mt-6 grid gap-3 md:grid-cols-2 xl:grid-cols-3">
                    @foreach ($teacherHighlights as $highlight)
                        @php($teacherTone = $teacherHighlightTones[$loop->index % count($teacherHighlightTones)])
                        <div class="rounded-xl px-4 py-4 shadow-md {{ $teacherTone }}">
                            <p class="text-[11px] font-semibold uppercase tracking-wide opacity-70">
                                {{ $highlight['label'] }}</p>
                            <p class="mt-2 text-2xl font-black">{{ $highlight['value'] }}</p>
                        </div>
                    @endforeach
                </div>

                @if (($teacherPanel['class_teacher_classes'] ?? 0) > 0)
                    <div class="mt-6 rounded-xl border {{ ($teacherFeeArrears['unpaid_count'] ?? 0) > 0 ? 'border-amber-200 bg-amber-50' : 'border-emerald-200 bg-emerald-50' }} p-5">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wide {{ ($teacherFeeArrears['unpaid_count'] ?? 0) > 0 ? 'text-amber-700' : 'text-emerald-700' }}">Fee follow-up</p>
                                <h4 class="mt-1 text-xl font-bold text-slate-900">Students with outstanding school fees</h4>
                                <p class="mt-1 text-sm text-slate-600">Visible only for classes where you are the assigned class teacher. Payment amounts remain private.</p>
                            </div>
                            <span class="w-fit rounded-full bg-white px-3 py-1 text-sm font-bold text-slate-900 shadow-sm">
                                {{ $teacherFeeArrears['unpaid_count'] ?? 0 }} unpaid
                            </span>
                        </div>

                        @if (($teacherFeeArrears['unpaid_count'] ?? 0) > 0)
                            <div class="mt-4 overflow-x-auto rounded-xl border border-amber-200 bg-white">
                                <table class="min-w-full divide-y divide-slate-200 text-sm">
                                    <thead class="bg-amber-50 text-left text-xs font-semibold uppercase tracking-wide text-amber-800">
                                        <tr>
                                            <th class="px-4 py-3">Student</th>
                                            <th class="px-4 py-3">Class</th>
                                            <th class="px-4 py-3 text-right">Outstanding invoices</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        @foreach ($teacherFeeArrears['students'] as $student)
                                            <tr>
                                                <td class="px-4 py-3 font-semibold text-slate-900">{{ $student['name'] }}</td>
                                                <td class="px-4 py-3 text-slate-600">{{ $student['class_name'] }}</td>
                                                <td class="px-4 py-3 text-right font-semibold text-amber-800">{{ $student['invoice_count'] }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            @if (($teacherFeeArrears['hidden_count'] ?? 0) > 0)
                                <p class="mt-3 text-sm text-amber-800">+{{ $teacherFeeArrears['hidden_count'] }} more student(s) require fee follow-up.</p>
                            @endif
                        @else
                            <p class="mt-4 rounded-xl bg-white p-4 text-sm font-semibold text-emerald-800">No linked student in your managed classes currently has an outstanding invoice.</p>
                        @endif
                    </div>
                @endif

                @if ($teacherFocusItems !== [])
                    <div class="mt-6 rounded-xl border border-slate-200 bg-slate-50 p-5">
                        <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Quick Actions
                                </p>
                                <h4 class="mt-2 text-xl font-bold text-slate-900">Available teacher actions</h4>
                            </div>
                            <p class="text-sm text-slate-500">Only actions available to your account are shown.</p>
                        </div>

                        <div class="mt-4 grid gap-4 lg:grid-cols-2 xl:grid-cols-3">
                            @foreach ($teacherFocusItems as $item)
                                <a href="{{ route($item['route']) }}"
                                    class="dashboard-action-card group rounded-xl p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-xl dashboard-action-tone"
                                    wire:navigate>
                                    <div class="flex items-start justify-between gap-3">
                                        <div
                                            class="flex h-12 w-12 items-center justify-center rounded-2xl bg-white/15 shadow-sm">
                                            <i class="{{ $item['icon'] }} text-lg"></i>
                                        </div>
                                        <span
                                            class="text-xs font-semibold uppercase tracking-wide opacity-75">{{ $item['cta'] }}</span>
                                    </div>
                                    <h5 class="mt-5 text-lg font-semibold">{{ $item['title'] }}</h5>
                                    <p class="mt-2 text-sm leading-6 opacity-85">{{ $item['description'] }}</p>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="mt-6 grid gap-5 xl:grid-cols-2">
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-5">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wide text-sky-700">Managed Classes
                                </p>
                                <h4 class="mt-2 text-xl font-bold text-slate-900">Classes you manage</h4>
                            </div>
                            <span
                                class="rounded-full bg-slate-50 px-3 py-1 text-xs font-semibold uppercase tracking-wide text-slate-700">
                                {{ $teacherManagedClasses->count() }}
                            </span>
                        </div>

                        @if ($teacherManagedClasses->isNotEmpty())
                            <div class="mt-4 space-y-3">
                                @foreach ($teacherManagedClasses as $class)
                                    <div class="rounded-2xl bg-white p-4 shadow-sm">
                                        <div class="flex items-start justify-between gap-3">
                                            <div>
                                                <p class="text-lg font-semibold text-slate-900">{{ $class['name'] }}
                                                </p>
                                                <p class="mt-1 text-sm text-slate-500">{{ $class['class_group'] }}</p>
                                            </div>
                                            <span
                                                class="rounded-full bg-slate-50 px-3 py-1 text-xs font-semibold uppercase tracking-wide text-sky-700">
                                                Class Teacher
                                            </span>
                                        </div>
                                        <div class="mt-4 flex flex-wrap gap-2">
                                            <span
                                                class="rounded-full bg-slate-50 px-3 py-1 text-xs font-semibold text-slate-700">
                                                {{ $class['student_count'] }} students
                                            </span>
                                            <span
                                                class="rounded-full bg-slate-50 px-3 py-1 text-xs font-semibold text-sky-700">
                                                {{ $class['section_count'] }}
                                                section{{ $class['section_count'] === 1 ? '' : 's' }}
                                            </span>
                                            <span
                                                class="rounded-full bg-slate-50 px-3 py-1 text-xs font-semibold text-sky-700">
                                                {{ $class['subject_count'] }} class
                                                subject{{ $class['subject_count'] === 1 ? '' : 's' }}
                                            </span>
                                            <span
                                                class="rounded-full bg-slate-50 px-3 py-1 text-xs font-semibold text-sky-700">
                                                {{ $class['teaching_subject_count'] }} of your
                                                subject{{ $class['teaching_subject_count'] === 1 ? '' : 's' }}
                                            </span>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div
                                class="mt-4 rounded-2xl border border-dashed border-slate-200 bg-white p-5 text-sm text-slate-600">
                                No class teacher assignment was found for this account.
                            </div>
                        @endif
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-5">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wide text-sky-700">Teaching Load</p>
                                <h4 class="mt-2 text-xl font-bold text-slate-900">Subjects and classes you teach</h4>
                            </div>
                            <span
                                class="rounded-full bg-slate-50 px-3 py-1 text-xs font-semibold uppercase tracking-wide text-slate-700">
                                {{ $teacherSubjectAssignments->count() }}
                            </span>
                        </div>

                        @if ($teacherSubjectAssignments->isNotEmpty())
                            <div class="mt-4 space-y-3">
                                @foreach ($teacherSubjectAssignments as $assignment)
                                    <div class="rounded-2xl bg-white p-4 shadow-sm">
                                        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                                            <div>
                                                <p class="text-lg font-semibold text-slate-900">
                                                    {{ $assignment['subject_name'] }}</p>
                                                <p class="mt-1 text-sm text-slate-500">
                                                    {{ $assignment['class_name'] }}{{ !empty($assignment['class_group']) ? ' • ' . $assignment['class_group'] : '' }}
                                                </p>
                                            </div>
                                            <div class="flex flex-wrap gap-2">
                                                <span
                                                    class="rounded-full bg-slate-50 px-3 py-1 text-xs font-semibold uppercase tracking-wide text-sky-700">
                                                    {{ $assignment['assignment_scope'] }}
                                                </span>
                                                @if ($assignment['is_managed_class'])
                                                    <span
                                                        class="rounded-full bg-slate-50 px-3 py-1 text-xs font-semibold uppercase tracking-wide text-sky-700">
                                                        Class teacher
                                                    </span>
                                                @endif
                                            </div>
                                        </div>
                                        <div class="mt-4 flex flex-wrap gap-2">
                                            <span
                                                class="rounded-full bg-slate-50 px-3 py-1 text-xs font-semibold text-slate-700">
                                                {{ $assignment['student_count'] }} students in class
                                            </span>
                                            @if (!empty($assignment['subject_short_name']))
                                                <span
                                                    class="rounded-full bg-slate-50 px-3 py-1 text-xs font-semibold text-sky-700">
                                                    {{ $assignment['subject_short_name'] }}
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div
                                class="mt-4 rounded-2xl border border-dashed border-slate-200 bg-white p-5 text-sm text-slate-600">
                                No subject assignment was found for this account.
                            </div>
                        @endif
                    </div>
                </div>
            </section>
        @endif

        @if($dojoPanel !== [])
            <section class="overflow-hidden rounded-3xl border border-violet-200 bg-white shadow-sm">
                <div class="flex flex-col gap-4 bg-violet-950 px-6 py-5 text-white sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <p class="text-xs font-black uppercase tracking-[0.2em] text-amber-300">Achievement · Character · Houses</p>
                        <h3 class="mt-1 text-2xl font-black">Elites Dojo</h3>
                        <p class="mt-2 text-sm text-violet-100">{{ $dojoPanel['context'] }}</p>
                    </div>
                    <a href="{{ route('dojo.index') }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-amber-300 px-5 py-3 text-sm font-black text-violet-950" wire:navigate>
                        Open Dojo <i class="fas fa-arrow-right" aria-hidden="true"></i>
                    </a>
                </div>
                <div class="grid gap-3 p-5 sm:grid-cols-2 {{ $isStaff ? 'xl:grid-cols-5' : 'xl:grid-cols-4' }}">
                    <article class="rounded-2xl border border-violet-100 bg-violet-50 p-4">
                        <p class="text-xs font-bold uppercase tracking-wide text-violet-700">Current term</p>
                        <p class="mt-2 text-3xl font-black text-violet-950">{{ number_format($dojoPanel['term_points']) }}</p>
                        <p class="mt-1 text-xs text-slate-600">Approved net points</p>
                    </article>
                    <article class="rounded-2xl border border-amber-100 bg-amber-50 p-4">
                        <p class="text-xs font-bold uppercase tracking-wide text-amber-700">This week</p>
                        <p class="mt-2 text-3xl font-black text-amber-900">{{ number_format($dojoPanel['week_points']) }}</p>
                        <p class="mt-1 text-xs text-slate-600">Using the configured Dojo week</p>
                    </article>
                    <article class="rounded-2xl border border-sky-100 bg-sky-50 p-4">
                        <p class="text-xs font-bold uppercase tracking-wide text-sky-700">Participants</p>
                        <p class="mt-2 text-3xl font-black text-sky-950">{{ number_format($dojoPanel['students']) }}</p>
                        <p class="mt-1 text-xs text-slate-600">Students with term activity</p>
                    </article>
                    <article class="rounded-2xl border border-emerald-100 bg-emerald-50 p-4">
                        <p class="text-xs font-bold uppercase tracking-wide text-emerald-700">Badges earned</p>
                        <p class="mt-2 text-3xl font-black text-emerald-950">{{ number_format($dojoPanel['badges']) }}</p>
                        <p class="mt-1 text-xs text-slate-600">For participating students</p>
                    </article>
                    @if($isStaff)
                        <article class="rounded-2xl border border-rose-100 bg-rose-50 p-4">
                            <p class="text-xs font-bold uppercase tracking-wide text-rose-700">Pending review</p>
                            <p class="mt-2 text-3xl font-black text-rose-950">{{ number_format($dojoPanel['pending']) }}</p>
                            <p class="mt-1 text-xs text-slate-600">Awards awaiting a decision</p>
                        </article>
                    @endif
                </div>
                <div class="border-t border-violet-100 bg-violet-50/50 px-6 py-3 text-xs font-semibold text-violet-900">
                    House standings now live inside Dojo, so points are counted once from the approved student ledger.
                </div>
            </section>
        @endif

        <section class="overflow-hidden rounded-3xl border border-amber-200 bg-white shadow-sm">
            <div class="flex flex-col gap-4 bg-sky-950 px-6 py-5 text-white sm:flex-row sm:items-center sm:justify-between">
                <div><p class="text-xs font-black uppercase tracking-[0.2em] text-amber-300">Face of the Week</p><h3 class="mt-1 text-2xl font-black">Celebrating this week’s excellence</h3></div>
                <div class="flex flex-wrap gap-2">@can('read student recognition')<a href="{{ route('recognitions.index') }}" class="rounded-xl bg-amber-300 px-4 py-2 text-sm font-bold text-sky-950">Manage recognitions</a>@endcan<a href="{{ route('face-of-the-week') }}" class="rounded-xl border border-white/30 px-4 py-2 text-sm font-bold text-white">Open Hall of Fame</a></div>
            </div>
            @if($recognitionPanel !== [])
                <div class="grid gap-4 p-5 sm:grid-cols-2 xl:grid-cols-4">@foreach($recognitionPanel as $recognition)<article class="flex items-center gap-4 rounded-2xl border border-slate-200 bg-slate-50 p-3"><img src="{{ $recognition['photo'] }}" alt="{{ $recognition['student'] }}" class="h-20 w-20 shrink-0 rounded-2xl object-cover"><div class="min-w-0"><h4 class="truncate font-black text-slate-900">{{ $recognition['student'] }}</h4><p class="text-sm font-semibold text-sky-800">{{ $recognition['class'] }}</p><p class="mt-1 line-clamp-2 text-xs text-slate-600">{{ $recognition['category'] }}</p><p class="mt-1 text-[11px] font-semibold text-slate-500">{{ $recognition['week'] }}</p></div></article>@endforeach</div>
            @else
                <div class="p-5"><div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-5 py-6 text-center text-sm text-slate-600">No published recognition is available for your classes this week.</div></div>
            @endif
        </section>

        @livewire('birthdays.birthday-widget', [], key('dashboard-birthday-widget'))

        <div class="grid gap-6 {{ ($isStudent || $isParent) ? 'grid-cols-1' : 'xl:grid-cols-[1.15fr,0.85fr]' }}">

            <section class="rounded-xl border border-slate-200 bg-slate-50 p-6 shadow-sm">

                <div class="mt-6 border-t border-slate-200 pt-5">
                    <div class="flex flex-col gap-1 sm:flex-row sm:items-end sm:justify-between">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Account</p>
                            <h4 class="mt-1 text-lg font-bold text-slate-900">Current context</h4>
                        </div>
                        <p class="text-xs text-slate-500">The school period currently applied to your tools.</p>
                    </div>
                    <dl class="mt-4 grid gap-3 sm:grid-cols-3">
                        <div class="rounded-xl border border-slate-200 bg-white px-4 py-3">
                            <dt class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">School</dt>
                            <dd class="mt-1 text-sm font-semibold text-slate-900">
                                {{ $academicContext['school_name'] ?? config('app.name') }}</dd>
                        </div>
                        <div class="rounded-xl border border-slate-200 bg-white px-4 py-3">
                            <dt class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Academic year
                            </dt>
                            <dd class="mt-1 text-sm font-semibold text-slate-900">
                                {{ $academicContext['academic_year'] ?? 'Not set' }}</dd>
                        </div>
                        <div class="rounded-xl border border-slate-200 bg-white px-4 py-3">
                            <dt class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Term</dt>
                            <dd class="mt-1 text-sm font-semibold text-slate-900">
                                {{ $academicContext['semester'] ?? 'Not set' }}</dd>
                        </div>
                    </dl>
                </div>

                <div
                    class="flex flex-col gap-3 border-b border-slate-200/80 pb-5 md:flex-row md:items-end md:justify-between">
                    <div class="py-4">
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Quick access</p>
                        <h3 class="mt-2 text-2xl font-bold text-slate-900">Your tools</h3>
                        <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-600">
                            Your most useful actions for today. Use the sidebar to open every module.
                        </p>
                    </div>
                    <div class="rounded-2xl {{ $roleTheme['panel'] }} px-4 py-3 text-sm font-medium text-slate-700">
                        Showing
                        {{ $availableActionCount > 0 ? ($quickActionPage - 1) * $quickActionsPerPage + 1 : 0 }}–{{ min($quickActionPage * $quickActionsPerPage, $availableActionCount) }}
                        of {{ $availableActionCount }}
                    </div>
                </div>

                @if ($quickActions !== [])
                    <div class="mt-6 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                        @foreach ($quickActions as $action)
                            <a href="{{ route($action['route']) }}"
                                class="dashboard-action-card group rounded-xl bg-slate-50 p-5 text-slate-700 shadow-sm transition hover:-translate-y-0.5 hover:shadow-xl"
                                wire:navigate>
                                <div class="flex items-start justify-between gap-4">
                                    <div
                                        class="flex h-12 w-12 items-center justify-center rounded-2xl bg-white text-sky-700 shadow-sm">
                                        <i class="{{ $action['icon'] }} text-lg"></i>
                                    </div>
                                    <i
                                        class="fas fa-arrow-right text-sm text-slate-500 transition group-hover:translate-x-0.5 group-hover:text-sky-700"></i>
                                </div>
                                <h4 class="mt-5 text-lg font-semibold">{{ $action['title'] }}</h4>
                                <p class="mt-2 text-sm leading-6 text-slate-600">{{ $action['description'] }}</p>
                            </a>
                        @endforeach
                    </div>
                @else
                    <div
                        class="mt-6 rounded-xl border border-dashed border-slate-200 bg-slate-50 p-6 text-sm text-slate-600">
                        No dashboard actions are available for this account yet.
                    </div>
                @endif

                @if ($quickActionPageCount > 1)
                    <nav class="mt-5 flex flex-col gap-3 border-t border-slate-200 pt-4 sm:flex-row sm:items-center sm:justify-between"
                        aria-label="Your tools pages">
                        <p class="text-xs font-medium text-slate-500">
                            Page {{ $quickActionPage }} of {{ $quickActionPageCount }}
                        </p>
                        <div class="flex flex-wrap items-center gap-2">
                            <button type="button" wire:click="previousQuickActionPage" wire:loading.attr="disabled"
                                wire:target="previousQuickActionPage,nextQuickActionPage,setQuickActionPage"
                                @disabled($quickActionPage <= 1)
                                class="inline-flex min-h-9 items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition hover:border-sky-300 hover:text-sky-700 disabled:cursor-not-allowed disabled:opacity-40">
                                <i class="fas fa-arrow-left" aria-hidden="true"></i> Previous
                            </button>
                            @for ($page = 1; $page <= $quickActionPageCount; $page++)
                                <button type="button" wire:click="setQuickActionPage({{ $page }})"
                                    wire:loading.attr="disabled"
                                    wire:target="previousQuickActionPage,nextQuickActionPage,setQuickActionPage"
                                    class="inline-flex h-9 min-w-9 items-center justify-center rounded-lg border px-3 text-xs font-bold transition {{ $page === $quickActionPage ? 'border-sky-700 bg-sky-700 text-white' : 'border-slate-200 bg-white text-slate-600 hover:border-sky-300 hover:text-sky-700' }}"
                                    aria-label="Open tools page {{ $page }}"
                                    aria-current="{{ $page === $quickActionPage ? 'page' : 'false' }}">
                                    {{ $page }}
                                </button>
                            @endfor
                            <button type="button" wire:click="nextQuickActionPage" wire:loading.attr="disabled"
                                wire:target="previousQuickActionPage,nextQuickActionPage,setQuickActionPage"
                                @disabled($quickActionPage >= $quickActionPageCount)
                                class="inline-flex min-h-9 items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition hover:border-sky-300 hover:text-sky-700 disabled:cursor-not-allowed disabled:opacity-40">
                                Next <i class="fas fa-arrow-right" aria-hidden="true"></i>
                            </button>
                        </div>
                    </nav>
                @endif

                @include('livewire.dashboard.partials.today-timetable')
            </section>

            <div class="space-y-6">
                @if ($isStaff && !$isRestrictedTeacher && $staffMetrics->isNotEmpty())
                    <section class="rounded-xl border border-slate-200 bg-slate-50 p-6 shadow-sm">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">School Snapshot
                                </p>
                                <h3 class="mt-2 text-2xl font-bold text-slate-900">Operational totals</h3>
                            </div>
                            <span
                                class="rounded-full bg-slate-50 px-3 py-1 text-xs font-semibold uppercase tracking-wide text-slate-700">
                                Staff
                            </span>
                        </div>

                        <div class="mt-5 space-y-3">
                            @foreach ($staffMetrics as $metric)
                                @php($metricTone = $staffMetricTones[$loop->index % count($staffMetricTones)])
                                <a href="{{ route($metric['route']) }}"
                                    class="flex items-center justify-between rounded-2xl px-4 py-4 shadow-md transition hover:-translate-y-0.5 hover:shadow-lg {{ $metricTone }}"
                                    wire:navigate>
                                    <div>
                                        <p class="text-sm font-semibold">{{ $metric['label'] }}</p>
                                        <p class="mt-1 text-xs uppercase tracking-wide opacity-75">Current count</p>
                                    </div>
                                    <span class="text-2xl font-black">{{ $metric['value'] }}</span>
                                </a>
                            @endforeach
                        </div>
                    </section>
                @endif

                @if ($isStudent && $studentPanel !== [])
                    <section class="rounded-xl border border-slate-200 bg-slate-50 p-6 shadow-sm">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Student
                                    Overview</p>
                                <h3 class="mt-2 text-2xl font-bold text-slate-900">Your current standing</h3>
                            </div>
                            <span
                                class="rounded-full bg-slate-50 px-3 py-1 text-xs font-semibold uppercase tracking-wide text-slate-700">
                                Student
                            </span>
                        </div>

                        @if (!($studentPanel['result_published'] ?? false))
                            <div
                                class="mt-5 rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm font-medium text-sky-700">
                                Your current term result is still being prepared. Scores will appear here after the
                                school publishes the result.
                            </div>
                        @endif

                        <div class="mt-5 grid grid-cols-1 gap-3 sm:grid-cols-2">
                            @foreach ($studentHighlights as $highlight)
                                @php($studentTone = $studentHighlightTones[$loop->index % count($studentHighlightTones)])
                                <div class="rounded-2xl px-4 py-4 shadow-md {{ $studentTone }}">
                                    <p class="text-[11px] font-semibold uppercase tracking-wide opacity-70">
                                        {{ $highlight['label'] }}</p>
                                    <p class="mt-2 text-xl font-bold">{{ $highlight['value'] }}</p>
                                </div>
                            @endforeach
                        </div>

                        <div class="mt-5 rounded-2xl border border-slate-200 bg-white p-5">
                            <div class="flex items-center justify-between gap-3">
                                <div>
                                    <p class="text-xs font-semibold uppercase tracking-wide text-sky-700">Class subjects</p>
                                    <h4 class="mt-1 text-lg font-bold text-slate-900">Your subjects and teachers</h4>
                                </div>
                                <span class="rounded-full bg-sky-100 px-3 py-1 text-xs font-bold text-sky-800">{{ count($studentPanel['subjects'] ?? []) }} subjects</span>
                            </div>

                            <div class="mt-4 grid gap-3 md:grid-cols-2 xl:grid-cols-3">
                                @forelse($studentPanel['subjects'] ?? [] as $subject)
                                    <article class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                                        <div class="flex items-start gap-3">
                                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-sky-100 text-sky-700"><i class="fas fa-book-open"></i></span>
                                            <div class="min-w-0">
                                                <h5 class="font-bold text-slate-900">{{ $subject['name'] }}</h5>
                                                @if($subject['short_name'])<p class="mt-0.5 text-xs font-semibold text-slate-500">{{ $subject['short_name'] }}</p>@endif
                                                <p class="mt-2 text-sm text-slate-600">
                                                    <i class="fas fa-chalkboard-user mr-1 text-sky-600"></i>
                                                    {{ $subject['teachers'] !== [] ? implode(', ', $subject['teachers']) : 'Teacher not assigned yet' }}
                                                </p>
                                            </div>
                                        </div>
                                    </article>
                                @empty
                                    <p class="rounded-xl bg-slate-50 p-4 text-sm text-slate-500 md:col-span-2 xl:col-span-3">No subjects have been assigned to your class yet.</p>
                                @endforelse
                            </div>
                        </div>

                        @if ($user->can('view result'))
                            <div class="mt-5 rounded-2xl border border-slate-200 bg-white p-4">
                                <div class="mb-3">
                                    <h4 class="text-sm font-semibold text-slate-900">Result Period</h4>
                                    <p class="mt-1 text-sm text-slate-600">Pick the academic year and term before
                                        opening your result.</p>
                                </div>

                                <livewire:result.academic-period-selector />
                            </div>
                        @endif
                    </section>
                @endif

                @if ($isParent && $parentPanel !== [])
                    <section class="rounded-xl border border-slate-200 bg-slate-50 p-6 shadow-sm">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Parent Overview
                                </p>
                                <h3 class="mt-2 text-2xl font-bold text-slate-900">Linked children</h3>
                            </div>
                            <span
                                class="rounded-full bg-slate-50 px-3 py-1 text-xs font-semibold uppercase tracking-wide text-slate-700">
                                {{ $parentPanel['total_children'] ?? 0 }} Child(ren)
                            </span>
                        </div>

                        <a href="{{ route('fees.index') }}" wire:navigate
                           class="mt-5 flex flex-col gap-4 rounded-2xl border {{ ($parentPanel['outstanding_minor'] ?? 0) > 0 ? 'border-amber-200 bg-amber-50' : 'border-emerald-200 bg-emerald-50' }} p-5 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <p class="text-xs font-black uppercase tracking-widest {{ ($parentPanel['outstanding_minor'] ?? 0) > 0 ? 'text-amber-700' : 'text-emerald-700' }}">Outstanding school fees</p>
                                <p class="mt-2 text-3xl font-black text-slate-950">{{ $formatMinor((int) ($parentPanel['outstanding_minor'] ?? 0)) }}</p>
                                <p class="mt-1 text-sm text-slate-600">Across {{ $parentPanel['outstanding_invoice_count'] ?? 0 }} unpaid invoice(s) for your linked children.</p>
                            </div>
                            <span class="shrink-0 rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-black text-white">View fees <i class="fas fa-arrow-right ml-2"></i></span>
                        </a>

                        @if (($parentPanel['total_children'] ?? 0) > 0)
                            <div class="mt-5 space-y-3">
                                @foreach ($parentPanel['children'] as $child)
                                    @php($childTone = $parentChildTones[$loop->index % count($parentChildTones)])
                                    <div class="rounded-2xl px-4 py-4 shadow-md {{ $childTone }}">
                                        <div class="flex items-start justify-between gap-4">
                                            <div>
                                                <p class="text-base font-semibold">{{ $child['name'] }}</p>
                                                <p class="mt-1 text-sm opacity-80">Admission:
                                                    {{ $child['admission_number'] }}</p>
                                            </div>
                                            <span
                                                class="rounded-full bg-white/15 px-3 py-1 text-xs font-semibold uppercase tracking-wide">
                                                {{ $child['class_name'] }}
                                            </span>
                                        </div>
                                        <p class="mt-2 text-sm opacity-80">Section: {{ $child['section_name'] }}</p>
                                        <p class="mt-3 text-sm font-bold {{ ($child['outstanding_minor'] ?? 0) > 0 ? 'text-amber-800' : 'text-emerald-700' }}">
                                            {{ ($child['outstanding_minor'] ?? 0) > 0 ? 'Outstanding: '.$formatMinor((int) $child['outstanding_minor']) : 'School fees cleared' }}
                                        </p>
                                    </div>
                                @endforeach
                            </div>

                            @if (($parentPanel['hidden_count'] ?? 0) > 0)
                                <p class="mt-3 text-sm text-slate-500">
                                    +{{ $parentPanel['hidden_count'] }} more child(ren) linked to this account.
                                </p>
                            @endif
                        @else
                            <div
                                class="mt-5 rounded-2xl border border-dashed border-slate-200 bg-white p-5 text-sm text-slate-600">
                                No student records are currently linked to this parent account.
                            </div>
                        @endif

                        @if ($user->can('access student support'))
                            <a href="{{ route('student-support.index') }}" wire:navigate class="mt-5 flex flex-col gap-4 rounded-2xl border border-cyan-200 bg-gradient-to-r from-cyan-50 to-blue-50 p-5 sm:flex-row sm:items-center sm:justify-between">
                                <div>
                                    <p class="text-xs font-black uppercase tracking-widest text-cyan-700">Student Support Centre</p>
                                    <h4 class="mt-1 text-lg font-black text-slate-950">Raise a concern or follow your wards’ plans</h4>
                                    <p class="mt-1 text-sm text-slate-600">{{ $parentPanel['active_support_count'] ?? 0 }} active plan(s) · {{ $parentPanel['parent_actions_due'] ?? 0 }} action(s) waiting for you</p>
                                </div>
                                <span class="shrink-0 rounded-xl bg-cyan-700 px-4 py-2.5 text-sm font-black text-white">Open support <i class="fas fa-arrow-right ml-2"></i></span>
                            </a>
                        @endif

                        @if ($user->can('view result'))
                            <div class="mt-5 rounded-2xl border border-slate-200 bg-white p-4">
                                <div class="mb-3">
                                    <h4 class="text-sm font-semibold text-slate-900">Result Period</h4>
                                    <p class="mt-1 text-sm text-slate-600">Choose the academic year and term before
                                        opening a child result.</p>
                                </div>

                                <livewire:result.academic-period-selector />
                            </div>
                        @endif
                    </section>
                @endif

                @if (($isStudent || $isParent) && $user->can('read school calendar'))
                    <section class="overflow-hidden rounded-xl border border-sky-200 bg-white shadow-sm">
                        <div class="flex flex-col gap-4 border-b border-sky-100 bg-sky-50 p-6 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wide text-sky-700">School calendar</p>
                                <h3 class="mt-2 text-2xl font-bold text-slate-900">Upcoming school dates</h3>
                                <p class="mt-1 text-sm text-slate-600">Events and activities published for your account.</p>
                            </div>
                            <a href="{{ route('calendar.index') }}" wire:navigate class="shrink-0 rounded-xl bg-sky-700 px-4 py-2.5 text-sm font-bold text-white hover:bg-sky-800">Open full calendar <i class="fas fa-arrow-right ml-2"></i></a>
                        </div>
                        <div class="grid gap-4 p-6 md:grid-cols-2 xl:grid-cols-3">
                            @forelse($calendarPanel as $event)
                                <article class="rounded-2xl border border-slate-200 p-4">
                                    <div class="flex items-start justify-between gap-3">
                                        <span class="rounded-full bg-sky-100 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-sky-800">{{ $event['category'] }}</span>
                                        <i class="fas fa-calendar-day text-sky-600"></i>
                                    </div>
                                    <h4 class="mt-3 font-black text-slate-900">{{ $event['title'] }}</h4>
                                    <p class="mt-2 text-sm font-semibold text-slate-600">{{ $event['date'] }} · {{ $event['time'] }}</p>
                                    @if($event['location'])<p class="mt-1 text-xs text-slate-500"><i class="fas fa-location-dot mr-1"></i>{{ $event['location'] }}</p>@endif
                                </article>
                            @empty
                                <p class="rounded-2xl bg-slate-50 p-4 text-sm text-slate-500 md:col-span-2 xl:col-span-3">No upcoming school-calendar event has been published yet.</p>
                            @endforelse
                        </div>
                    </section>
                @endif

                @if (($isStudent || $isParent) && $clubPanel !== [])
                    <section class="overflow-hidden rounded-xl border border-indigo-200 bg-white shadow-sm">
                        <div class="flex items-center justify-between gap-4 border-b border-indigo-100 bg-indigo-50 p-6">
                            <div><p class="text-xs font-semibold uppercase tracking-wide text-indigo-700">Clubs & activities</p><h3 class="mt-2 text-2xl font-bold text-slate-900">{{ $isParent ? 'Your wards’ club programme' : 'Your club programme' }}</h3><p class="mt-1 text-sm text-slate-600">{{ $clubPanel['clubs_count'] ?? 0 }} active club membership(s)</p></div>
                            <a href="{{ route('clubs.index') }}" wire:navigate class="shrink-0 rounded-xl bg-indigo-700 px-4 py-2.5 text-sm font-bold text-white hover:bg-indigo-800">Open clubs <i class="fas fa-arrow-right ml-2"></i></a>
                        </div>
                        <div class="grid gap-6 p-6 xl:grid-cols-2">
                            <div><div class="flex items-center justify-between"><h4 class="font-black text-slate-900">Activities</h4><i class="fas fa-calendar-days text-sky-600"></i></div><div class="mt-4 space-y-3">@forelse($clubPanel['activities'] ?? [] as $activity)<article class="rounded-2xl border border-slate-200 p-4"><div class="flex items-start justify-between gap-3"><div><p class="text-xs font-bold uppercase tracking-widest text-sky-700">{{ $activity['club'] }}</p><h5 class="mt-1 font-bold text-slate-900">{{ $activity['title'] }}</h5></div><span class="rounded-full bg-amber-100 px-2.5 py-1 text-[10px] font-bold uppercase text-amber-800">{{ $activity['status'] }}</span></div><p class="mt-2 text-sm font-semibold text-slate-600">{{ $activity['starts_at'] }}@if($activity['location']) · {{ $activity['location'] }}@endif</p>@if($isParent && $activity['wards'] !== [])<p class="mt-2 text-xs text-violet-700"><i class="fas fa-child-reaching mr-1"></i>{{ implode(', ', $activity['wards']) }}</p>@endif</article>@empty<p class="rounded-2xl bg-slate-50 p-4 text-sm text-slate-500">No club activities have been scheduled yet.</p>@endforelse</div></div>
                            <div><div class="flex items-center justify-between"><h4 class="font-black text-slate-900">Weekly agenda</h4><i class="fas fa-list-check text-emerald-600"></i></div><div class="mt-4 space-y-3">@forelse($clubPanel['agendas'] ?? [] as $agenda)<article class="rounded-2xl border border-slate-200 p-4"><div class="flex items-start gap-3"><span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl {{ $agenda['status'] === 'done' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }} text-xs font-black">W{{ $agenda['week'] }}</span><div class="min-w-0"><p class="text-xs font-bold uppercase tracking-widest text-emerald-700">{{ $agenda['club'] }}</p><h5 class="mt-1 font-bold text-slate-900">{{ $agenda['title'] }}</h5><p class="mt-1 text-xs font-semibold text-slate-500">{{ $agenda['date'] ?: ucfirst($agenda['status']) }}@if($agenda['date']) · {{ ucfirst($agenda['status']) }}@endif</p>@if($isParent && $agenda['wards'] !== [])<p class="mt-2 text-xs text-violet-700"><i class="fas fa-child-reaching mr-1"></i>{{ implode(', ', $agenda['wards']) }}</p>@endif</div></div></article>@empty<p class="rounded-2xl bg-slate-50 p-4 text-sm text-slate-500">No weekly club agenda has been published yet.</p>@endforelse</div></div>
                        </div>
                    </section>
                @endif

                @if (($isStudent || $isParent) && $schemePanel !== [])
                    <section class="overflow-hidden rounded-xl border border-sky-200 bg-white shadow-sm">
                        <div class="flex items-center justify-between gap-4 border-b border-sky-100 bg-sky-50 p-6">
                            <div><p class="text-xs font-semibold uppercase tracking-wide text-sky-700">Teaching progress</p><h3 class="mt-2 text-2xl font-bold text-slate-900">{{ $isParent ? 'Your wards’ weekly learning' : 'Your weekly learning' }}</h3><p class="mt-1 text-sm text-slate-600">{{ $schemePanel['schemes_count'] ?? 0 }} published scheme(s) this term</p></div>
                            <a href="{{ route('schemes.index') }}" wire:navigate class="shrink-0 rounded-xl bg-sky-700 px-4 py-2.5 text-sm font-bold text-white hover:bg-sky-800">View schemes <i class="fas fa-arrow-right ml-2"></i></a>
                        </div>
                        <div class="grid gap-3 p-6 sm:grid-cols-2">
                            @forelse($schemePanel['topics'] ?? [] as $schemeTopic)
                                <article class="rounded-2xl border border-slate-200 p-4"><div class="flex items-start gap-3"><span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl {{ $schemeTopic['status'] === 'completed' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }} text-xs font-black">W{{ $schemeTopic['week'] }}</span><div class="min-w-0"><p class="text-xs font-bold uppercase tracking-widest text-sky-700">{{ $schemeTopic['subject'] }} · {{ $schemeTopic['class'] }}</p><h4 class="mt-1 font-bold text-slate-900">{{ $schemeTopic['topic'] }}</h4><p class="mt-1 text-xs text-slate-500">{{ $schemeTopic['date'] ?: ucfirst($schemeTopic['status']) }}@if($schemeTopic['date']) · {{ ucfirst($schemeTopic['status']) }}@endif</p>@if($isParent && $schemeTopic['wards'] !== [])<p class="mt-2 text-xs text-violet-700"><i class="fas fa-child-reaching mr-1"></i>{{ implode(', ', $schemeTopic['wards']) }}</p>@endif</div></div></article>
                            @empty
                                <p class="rounded-2xl bg-slate-50 p-4 text-sm text-slate-500 sm:col-span-2">No weekly topics have been published for this term yet.</p>
                            @endforelse
                        </div>
                    </section>
                @endif

            </div>
        </div>

        @if ($featureGroups !== [])
            <section class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                <div
                    class="flex flex-col gap-3 border-b border-slate-200 pb-5 md:flex-row md:items-end md:justify-between">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-sky-700">Platform directory</p>
                        <h3 class="mt-2 text-2xl font-bold text-slate-900">Explore your school management tools</h3>
                        <p class="mt-2 max-w-3xl text-sm leading-6 text-slate-600">
                            Every module available to your account is organised below. Open a workspace directly without
                            searching through the menu.
                        </p>
                    </div>
                    <span class="w-fit rounded-full bg-sky-50 px-3 py-1.5 text-xs font-bold text-sky-800">
                        {{ $availableActionCount }} available features
                    </span>
                </div>

                <div class="dashboard-directory-groups">
                    @foreach ($featureGroups as $group => $actions)
                        <details class="dashboard-directory-group" @if($loop->first) open @endif>
                            <summary class="dashboard-directory-summary">
                                <span class="dashboard-directory-heading">
                                    <span class="dashboard-directory-icon"><i class="fas fa-folder" aria-hidden="true"></i></span>
                                    <span>
                                        <strong>{{ $group }}</strong>
                                        <small>{{ count($actions) }} {{ count($actions) === 1 ? 'module' : 'modules' }}</small>
                                    </span>
                                </span>
                                <span class="dashboard-directory-toggle">
                                    <span class="dashboard-directory-open-label">Show modules</span>
                                    <span class="dashboard-directory-close-label">Hide modules</span>
                                    <i class="fas fa-chevron-down" aria-hidden="true"></i>
                                </span>
                            </summary>
                            <div class="dashboard-directory-content">
                                @foreach ($actions as $action)
                                    <a href="{{ route($action['route']) }}" wire:navigate
                                        class="dashboard-directory-action group">
                                        <span
                                            class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-white text-sky-700 shadow-sm">
                                            <i class="{{ $action['icon'] }}" aria-hidden="true"></i>
                                        </span>
                                        <span class="min-w-0 flex-1">
                                            <span class="flex items-center justify-between gap-3">
                                                <strong class="text-sm text-slate-900">{{ $action['title'] }}</strong>
                                                <i class="fas fa-arrow-right text-xs text-slate-400 transition group-hover:translate-x-0.5 group-hover:text-sky-700"
                                                    aria-hidden="true"></i>
                                            </span>
                                            <span
                                                class="mt-1 block text-xs leading-5 text-slate-600">{{ $action['description'] }}</span>
                                        </span>
                                    </a>
                                @endforeach
                            </div>
                        </details>
                    @endforeach
                </div>
            </section>
        @endif
    @endif
</div>
