@extends('layouts.app', [
    'breadcrumbs' => [['href' => route('dashboard'), 'text' => 'Dashboard'], ['href' => route('result'), 'text' => 'Results'], ['href' => route('result.annual'), 'text' => 'Annual Class Results', 'active' => true]],
])

@section('title', __('Annual Class Results'))
@section('page_heading', __('Annual Class Results Summary'))

@section('content')
    <div class=" px-4 py-6" x-data="annualClassResults()">
        @php
            $annualTermNames = collect($semesters ?? [])->map(fn ($term) => strtolower(trim($term->name)));
            $hasCompleteAnnualTerms = $annualTermNames->count() === 3
                && $annualTermNames->contains(fn ($name) => str_contains($name, 'first'))
                && $annualTermNames->contains(fn ($name) => str_contains($name, 'second'))
                && $annualTermNames->contains(fn ($name) => str_contains($name, 'third'));
        @endphp

        <!-- Filter Section -->
        <div class="bg-white rounded-xl shadow-lg p-6 mb-6">
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-4 gap-4">
                <h2 class="text-xl font-bold text-blue-800">Select Class and Academic Year</h2>

                @if (isset($class) && isset($academicYear) && $hasCompleteAnnualTerms)
                    <div class="flex flex-wrap gap-2">
                        <a href="{{ route('result.annual.export', ['classId' => $class->id, 'academicYearId' => $academicYear->id]) }}"
                            class="bg-green-600 hover:bg-green-700 text-white font-bold py-2 px-4 rounded inline-flex items-center">
                            <i class="fas fa-file-excel mr-2"></i> Export Excel
                        </a>
                        <a href="{{ route('result.annual.export.pdf', ['classId' => $class->id, 'academicYearId' => $academicYear->id]) }}"
                            class="bg-red-600 hover:bg-red-700 text-white font-bold py-2 px-4 rounded inline-flex items-center">
                            <i class="fas fa-file-pdf mr-2"></i> Export PDF
                        </a>
                        <button @click="window.print()"
                            class="bg-purple-600 hover:bg-purple-700 text-white font-bold py-2 px-4 rounded">
                            <i class="fas fa-print mr-2"></i> Print
                        </button>
                    </div>
                @endif
            </div>

            <!-- Selection Form -->
            <form method="GET" action="{{ route('result.annual') }}" class="mb-6">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 p-6 bg-white shadow-xl rounded-2xl">
                    <!-- Class Selection -->
                    <div>
                        <label class="block text-sm font-semibold text-blue-700 mb-2">Select Class</label>
                        <select name="classId" required
                            class="w-full px-4 py-2 border border-blue-300 rounded-xl shadow-sm focus:ring-2 focus:ring-blue-500 focus:outline-none bg-blue-50 text-gray-800">
                            <option value="">-- Choose a Class --</option>
                            @foreach ($classes as $classOption)
                                <option value="{{ $classOption->id }}" @selected(isset($class) && $classOption->id == $class->id)>
                                    {{ $classOption->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Academic Year Selection -->
                    <div>
                        <label class="block text-sm font-semibold text-green-700 mb-2">Academic Year</label>
                        <select name="academicYearId" required
                            class="w-full px-4 py-2 border border-green-300 rounded-xl shadow-sm focus:ring-2 focus:ring-green-500 focus:outline-none bg-green-50 text-gray-800">
                            <option value="">-- Choose Year --</option>
                            @foreach ($academicYears as $year)
                                <option value="{{ $year->id }}" @selected(isset($academicYear) && $year->id == $academicYear->id)>
                                    {{ $year->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Submit Button -->
                    <div class="flex items-end">
                        <button type="submit"
                            class="w-full flex items-center justify-center gap-2 px-4 py-2 bg-gradient-to-r from-indigo-500 to-purple-600 text-white font-semibold rounded-xl shadow-md hover:from-indigo-600 hover:to-purple-700 focus:outline-none focus:ring-2 focus:ring-indigo-400">
                            <i class="fas fa-search"></i> Show Results
                        </button>
                    </div>
                </div>
            </form>

            @if (isset($class) && isset($academicYear))
                <div class="{{ $hasCompleteAnnualTerms ? 'bg-blue-50 border-blue-200 text-blue-800' : 'bg-red-50 border-red-200 text-red-800' }} border rounded-lg px-4 py-3">
                    @if ($hasCompleteAnnualTerms)
                        Annual totals and averages combine First, Second, and Third Term for this academic year.
                    @else
                        Annual results and exports require exactly First, Second, and Third Term. Please correct the academic-year term setup.
                    @endif
                </div>
            @endif

            @if (isset($class) && isset($academicYear))
                <!-- Term/Semester Navigation -->
                <div class="mb-6">
                    <div class="flex flex-wrap gap-2">
                        @foreach ($semesters as $sem)
                            <button @click="currentTerm = '{{ $sem->id }}'"
                                :class="{
                                    'bg-blue-600 text-white': currentTerm === '{{ $sem->id }}',
                                    'bg-gray-200 text-gray-800': currentTerm !== '{{ $sem->id }}'
                                }"
                                class="px-4 py-2 rounded-lg font-medium transition-colors">
                                {{ $sem->name }}
                            </button>
                        @endforeach
                        <button @click="currentTerm = 'annual'"
                            :class="{
                                'bg-blue-600 text-white': currentTerm === 'annual',
                                'bg-gray-200 text-gray-800': currentTerm !== 'annual'
                            }"
                            class="px-4 py-2 rounded-lg font-medium transition-colors">
                            Annual Summary
                        </button>
                    </div>
                </div>
            @endif
        </div>

        @if (isset($class) && isset($academicYear))
            <!-- Print Header -->
            <div class="hidden print:block mb-4">
                <h1 class="text-2xl font-bold text-center">{{ config('app.name') }}</h1>
                <h2 class="text-xl text-center">Annual Results - {{ $class->name }} ({{ $academicYear->name }})</h2>
                <p class="text-center text-sm">Generated on {{ now()->format('F j, Y \a\t h:i A') }}</p>
            </div>

            <!-- Summary Cards -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-6">
                <div class="bg-blue-50 p-4 rounded-lg border border-blue-200">
                    <div class="flex items-center">
                        <i class="fas fa-users text-blue-600 text-2xl mr-3"></i>
                        <div>
                            <h3 class="text-sm font-semibold text-blue-800">Class</h3>
                            <p class="text-gray-700">{{ $class->name }}</p>
                        </div>
                    </div>
                </div>

                <div class="bg-blue-50 p-4 rounded-lg border border-blue-200">
                    <div class="flex items-center">
                        <i class="fas fa-calendar-alt text-blue-600 text-2xl mr-3"></i>
                        <div>
                            <h3 class="text-sm font-semibold text-blue-800">Academic Year</h3>
                            <p class="text-gray-700">{{ $academicYear->name }}</p>
                        </div>
                    </div>
                </div>

                <div class="bg-blue-50 p-4 rounded-lg border border-blue-200">
                    <div class="flex items-center">
                        <i class="fas fa-user-graduate text-blue-600 text-2xl mr-3"></i>
                        <div>
                            <h3 class="text-sm font-semibold text-blue-800">Students</h3>
                            <p class="text-gray-700">{{ $stats['total_students'] }}</p>
                        </div>
                    </div>
                </div>

                <div class="bg-blue-50 p-4 rounded-lg border border-blue-200">
                    <div class="flex items-center">
                        <i class="fas fa-book text-blue-600 text-2xl mr-3"></i>
                        <div>
                            <h3 class="text-sm font-semibold text-blue-800">Subjects</h3>
                            <p class="text-gray-700">{{ $stats['subjects_count'] }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Current Term View -->
            <div x-show="currentTerm !== 'annual'">
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 mb-6">
                    <h2 class="text-xl font-bold text-blue-800 mb-4">
                        <template x-for="semester in semesters" :key="semester.id">
                            <span x-show="currentTerm == semester.id" x-text="semester.name + ' Results'"></span>
                        </template>
                    </h2>

                    <template x-for="semester in semesters" :key="'sem-' + semester.id">
                        <div x-show="currentTerm == semester.id">
                            <div x-data="{ termId: semester.id }">
                                @if (isset($termReports) && count($termReports) > 0)
                                    <!-- Term Statistics -->
                                    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
                                        <div class="bg-blue-50 p-4 rounded-lg border border-blue-200">
                                            <h3 class="text-sm font-semibold text-blue-800">Term Average</h3>
                                            <p class="text-xl font-bold"
                                                x-text="termStats[termId]?.average_percentage?.toFixed(1) + '%' || '0%'">
                                            </p>
                                        </div>

                                        <div class="bg-green-50 p-4 rounded-lg border border-green-200">
                                            <h3 class="text-sm font-semibold text-green-800">Pass Rate</h3>
                                            <p class="text-xl font-bold"
                                                x-text="termStats[termId]?.pass_rate?.toFixed(1) + '%' || '0%'"></p>
                                        </div>

                                        <div class="bg-purple-50 p-4 rounded-lg border border-purple-200">
                                            <h3 class="text-sm font-semibold text-purple-800">Top Student</h3>
                                            <p class="text-xl font-bold" x-text="termStats[termId]?.top_student || 'N/A'">
                                            </p>
                                        </div>

                                        <div class="bg-yellow-50 p-4 rounded-lg border border-yellow-200">
                                            <h3 class="text-sm font-semibold text-yellow-800">Top Score</h3>
                                            <p class="text-xl font-bold"
                                                x-text="termStats[termId]?.top_score?.toFixed(1) + '%' || '0%'"></p>
                                        </div>
                                    </div>

                                    <!-- Term Results Table -->
                                    <div class="overflow-x-auto">
                                        <table class="min-w-full divide-y divide-gray-200">
                                            <thead class="bg-blue-50">
                                                <tr>
                                                    <th
                                                        class="px-6 py-3 text-left text-xs font-medium text-blue-800 uppercase tracking-wider">
                                                        Rank
                                                    </th>
                                                    <th
                                                        class="px-6 py-3 text-left text-xs font-medium text-blue-800 uppercase tracking-wider">
                                                        Student
                                                    </th>
                                                    @foreach ($subjects as $subject)
                                                        <th
                                                            class="px-6 py-3 text-left text-xs font-medium text-blue-800 uppercase tracking-wider">
                                                            {{ $subject->name }}
                                                        </th>
                                                    @endforeach
                                                    <th
                                                        class="px-6 py-3 text-left text-xs font-medium text-blue-800 uppercase tracking-wider">
                                                        Total
                                                    </th>
                                                    <th
                                                        class="px-6 py-3 text-left text-xs font-medium text-blue-800 uppercase tracking-wider">
                                                        Average
                                                    </th>
                                                </tr>
                                            </thead>
                                            <tbody class="bg-white divide-y divide-gray-200">
                                                <template x-for="report in termReports[termId]" :key="report.student.id">
                                                    <tr class="hover:bg-gray-50">
                                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-bold text-gray-900"
                                                            x-text="report.rank"></td>
                                                        <td class="px-6 py-4 whitespace-nowrap">
                                                            <div class="flex items-center">
                                                                <div class="flex-shrink-0 h-10 w-10">
                                                                    <img class="h-10 w-10 rounded-full"
                                                                        :src="report.student.user.profile_photo_url"
                                                                        :alt="report.student.user.name">
                                                                </div>
                                                                <div class="ml-4">
                                                                    <div class="text-sm font-medium text-gray-900"
                                                                        x-text="report.student.user.name"></div>
                                                                    <div class="text-sm text-gray-500"
                                                                        x-text="report.student.admission_number"></div>
                                                                </div>
                                                            </div>
                                                        </td>
                                                        @foreach ($subjects as $subject)
                                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-center">
                                                                <template x-if="report.results[{{ $subject->id }}]">
                                                                    <div class="flex flex-col">
                                                                        <span class="text-xs text-gray-500"
                                                                            x-text="'CA: ' + (
                                                                        (report.results[{{ $subject->id }}].ca1_score || 0)
+
                                                                        (report.results[{{ $subject->id }}].ca2_score || 0) +
                                                                        (report.results[{{ $subject->id }}].ca3_score || 0) +
                                                                        (report.results[{{ $subject->id }}].ca4_score || 0)
                                                                    )"></span>
                                                                        <span class="text-xs text-gray-500"
                                                                            x-text="'Exam: ' + report.results[{{ $subject->id }}].exam_score"></span>
                                                                        <span class="font-medium"
                                                                            x-text="report.results[{{ $subject->id }}].total_score"></span>
                                                                    </div>
                                                                </template>
                                                                <template x-if="!report.results[{{ $subject->id }}]">
                                                                    <div class="text-gray-400">-</div>
                                                                </template>
                                                            </td>
                                                        @endforeach
                                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-bold text-center"
                                                            x-text="report.total_score"></td>
                                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-center"
                                                            x-text="report.percentage + '%'"></td>
                                                    </tr>
                                                </template>
                                            </tbody>
                                        </table>
                                    </div>
                                @else
                                    <div class="bg-yellow-50 p-4 rounded-lg text-center">
                                        <p class="text-yellow-600">No results found for this term</p>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            <!-- Annual Summary View -->
            <template x-if="currentTerm === 'annual'">
                <div class="space-y-6">
                    <!-- Annual Performance Summary -->
                    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                        <h2 class="text-xl font-bold text-blue-800 mb-4">Annual Performance Summary</h2>

                        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
                            <div class="bg-blue-50 p-4 rounded-lg border border-blue-200">
                                <h3 class="text-sm font-semibold text-blue-800">Annual Average</h3>
                                <p class="text-xl font-bold">
                                    @if(count($annualReports) > 0)
                                        {{ number_format(array_sum(array_map(function ($r) {return $r['average_percentage'];}, $annualReports)) / count($annualReports), 1) }}%
                                    @else
                                        0%
                                    @endif
                                </p>
                            </div>

                            <div class="bg-green-50 p-4 rounded-lg border border-green-200">
                                <h3 class="text-sm font-semibold text-green-800">Highest Score</h3>
                                <p class="text-xl font-bold">
                                    @if(count($annualReports) > 0)
                                        {{ max(array_map(function ($r) {return $r['average_percentage'];}, $annualReports)) }}%
                                    @else
                                        0%
                                    @endif
                                </p>
                            </div>

                            <div class="bg-yellow-50 p-4 rounded-lg border border-yellow-200">
                                <h3 class="text-sm font-semibold text-yellow-800">Lowest Score</h3>
                                <p class="text-xl font-bold">
                                    @if(count($annualReports) > 0)
                                        {{ min(array_map(function ($r) {return $r['average_percentage'];}, $annualReports)) }}%
                                    @else
                                        0%
                                    @endif
                                </p>
                            </div>

                            <div class="bg-purple-50 p-4 rounded-lg border border-purple-200">
                                <h3 class="text-sm font-semibold text-purple-800">Passing Students</h3>
                                <p class="text-xl font-bold">
                                    {{ count(array_filter($annualReports ?? [], function ($r) {return $r['average_percentage'] >= 50;})) }}
                                </p>
                            </div>
                        </div>



                        <!-- New: Annual Test/Exam Summary -->
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                            <div class="bg-blue-100 p-4 rounded-lg border border-blue-300">
                                <h3 class="text-sm font-semibold text-blue-800">Total CA Scores</h3>
                                <p class="text-xl font-bold">
                                    @php
                                        $totalTest = 0;
                                        foreach ($termReports as $semesterId => $reports) {
                                            foreach ($reports as $report) {
                                                foreach ($report['results'] as $subjectId => $result) {
                                                    $totalTest += $result['test_score'] ?? 0;
                                                }
                                            }
                                        }
                                        echo $totalTest;
                                    @endphp
                                </p>
                            </div>

                            <div class="bg-green-100 p-4 rounded-lg border border-green-300">
                                <h3 class="text-sm font-semibold text-green-800">Total Exam Scores</h3>
                                <p class="text-xl font-bold">
                                    @php
                                        $totalExam = 0;
                                        foreach ($termReports as $semesterId => $reports) {
                                            foreach ($reports as $report) {
                                                foreach ($report['results'] as $subjectId => $result) {
                                                    $totalExam += $result['exam_score'] ?? 0;
                                                }
                                            }
                                        }
                                        echo $totalExam;
                                    @endphp
                                </p>
                            </div>

                            <div class="bg-purple-100 p-4 rounded-lg border border-purple-300">
                                <h3 class="text-sm font-semibold text-purple-800">Total Combined Scores</h3>
                                <p class="text-xl font-bold">
                                    {{ $totalTest + $totalExam }}
                                </p>
                            </div>
                        </div>


                        <!-- Top/Bottom Performers -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                            <div class="bg-green-50 p-4 rounded-lg border border-green-200">
                                <h3 class="text-lg font-semibold text-green-800 mb-3">
                                    <i class="fas fa-trophy mr-2"></i> Top 5 Performers
                                </h3>
                                <div class="space-y-2">
                                    @foreach (array_slice($annualReports, 0, 5) as $report)
                                        <div class="flex items-center justify-between bg-white p-2 rounded">
                                            <div class="flex items-center">
                                                <span class="font-bold text-gray-700 mr-2">{{ $report['rank'] }}</span>
                                                <img class="h-8 w-8 rounded-full mr-2"
                                                    src="{{ $report['student']->user->profile_photo_url }}"
                                                    alt="{{ $report['student']->user->name }}">
                                                <span>{{ $report['student']->user->name }}</span>
                                            </div>
                                            <span
                                                class="font-bold text-green-600">{{ $report['average_percentage'] }}%</span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                            <div class="bg-red-50 p-4 rounded-lg border border-red-200">
                                <h3 class="text-lg font-semibold text-red-800 mb-3">
                                    <i class="fas fa-exclamation-triangle mr-2"></i> Bottom 5 Performers
                                </h3>
                                <div class="space-y-2">
                                    @foreach (array_slice(array_reverse($annualReports), 0, 5) as $report)
                                        <div class="flex items-center justify-between bg-white p-2 rounded">
                                            <div class="flex items-center">
                                                <span class="font-bold text-gray-700 mr-2">{{ $report['rank'] }}</span>
                                                <img class="h-8 w-8 rounded-full mr-2"
                                                    src="{{ $report['student']->user->profile_photo_url }}"
                                                    alt="{{ $report['student']->user->name }}">
                                                <span>{{ $report['student']->user->name }}</span>
                                            </div>
                                            <span
                                                class="font-bold text-red-600">{{ $report['average_percentage'] }}%</span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- New: Subject-wise Performance Section -->
                    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                        <h2 class="text-xl font-bold text-blue-800 mb-4">Subject-wise Performance</h2>

                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-blue-50">
                                    <tr>
                                        <th
                                            class="px-6 py-3 text-left text-xs font-medium text-blue-800 uppercase tracking-wider">
                                            Subject</th>
                                        <th
                                            class="px-6 py-3 text-left text-xs font-medium text-blue-800 uppercase tracking-wider">
                                            Highest Score</th>
                                        <th
                                            class="px-6 py-3 text-left text-xs font-medium text-blue-800 uppercase tracking-wider">
                                            Lowest Score</th>
                                        <th
                                            class="px-6 py-3 text-left text-xs font-medium text-blue-800 uppercase tracking-wider">
                                            Average Score</th>
                                        <th
                                            class="px-6 py-3 text-left text-xs font-medium text-blue-800 uppercase tracking-wider">
                                            Pass Rate</th>
                                        <th
                                            class="px-6 py-3 text-left text-xs font-medium text-blue-800 uppercase tracking-wider">
                                            Top Student</th>
                                        <th
                                            class="px-6 py-3 text-left text-xs font-medium text-blue-800 uppercase tracking-wider">
                                            Needs Help</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    @foreach ($subjects as $subject)
                                        @php
                                            $subjectScores = [];
                                            $subjectStudents = [];

                                            foreach ($termReports as $semesterId => $reports) {
                                                foreach ($reports as $report) {
                                                    if (isset($report['results'][$subject->id])) {
                                                        $subjectScores[] =
                                                            $report['results'][$subject->id]['total_score'];
                                                        $subjectStudents[$report['student']->id] = [
                                                            'name' => $report['student']->user->name,
                                                            'score' => $report['results'][$subject->id]['total_score'],
                                                        ];
                                                    }
                                                }
                                            }

                                            $highestScore = !empty($subjectScores) ? max($subjectScores) : 0;
                                            $lowestScore = !empty($subjectScores) ? min($subjectScores) : 0;
                                            $averageScore = !empty($subjectScores)
                                                ? round(array_sum($subjectScores) / count($subjectScores), 1)
                                                : 0;
                                            $passRate = !empty($subjectScores)
                                                ? round(
                                                    (count(array_filter($subjectScores, fn($s) => $s >= 50)) /
                                                        count($subjectScores)) *
                                                        100,
                                                    1,
                                                )
                                                : 0;
                                            $topStudent = !empty($subjectStudents)
                                                ? collect($subjectStudents)->sortByDesc('score')->first()['name']
                                                : 'N/A';

                                            $worstStudent = !empty($subjectStudents)
                                                ? collect($subjectStudents)->sortBy('score')->first()['name']
                                                : 'N/A';
                                        @endphp
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                                {{ $subject->name }}</td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-center">
                                                {{ $highestScore }}</td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-center">
                                                {{ $lowestScore }}</td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-center">
                                                {{ $averageScore }}</td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-center">
                                                {{ $passRate }}%</td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-center">
                                                {{ $topStudent }}</td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-center">
                                                {{ $worstStudent }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>



                    <!-- Add this after the Subject-wise Performance section -->
<div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
    <h2 class="text-xl font-bold text-blue-800 mb-4">Subject Performance Trends</h2>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <!-- Best Performing Subjects -->
        <div class="bg-green-50 p-4 rounded-lg border border-green-200">
            <h3 class="text-lg font-semibold text-green-800 mb-3">
                <i class="fas fa-trophy mr-2"></i> Top 3 Subjects
            </h3>
            <div class="space-y-2">
                @foreach(collect($subjects)->map(function($subject) use ($termReports) {
                    $scores = [];
                    foreach($termReports as $semesterId => $reports) {
                        foreach($reports as $report) {
                            if(isset($report['results'][$subject->id])) {
                                $scores[] = $report['results'][$subject->id]['total_score'];
                            }
                        }
                    }
                    return [
                        'subject' => $subject,
                        'average' => !empty($scores) ? round(array_sum($scores) / count($scores), 1) : 0
                    ];
                })->sortByDesc('average')->take(3) as $subject)
                    <div class="flex items-center justify-between bg-white p-2 rounded">
                        <span>{{ $subject['subject']->name }}</span>
                        <span class="font-bold text-green-600">{{ $subject['average'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Worst Performing Subjects -->
        <div class="bg-red-50 p-4 rounded-lg border border-red-200">
            <h3 class="text-lg font-semibold text-red-800 mb-3">
                <i class="fas fa-exclamation-triangle mr-2"></i> Bottom 3 Subjects
            </h3>
            <div class="space-y-2">
                @foreach(collect($subjects)->map(function($subject) use ($termReports) {
                    $scores = [];
                    foreach($termReports as $semesterId => $reports) {
                        foreach($reports as $report) {
                            if(isset($report['results'][$subject->id])) {
                                $scores[] = $report['results'][$subject->id]['total_score'];
                            }
                        }
                    }
                    return [
                        'subject' => $subject,
                        'average' => !empty($scores) ? round(array_sum($scores) / count($scores), 1) : 0
                    ];
                })->sortBy('average')->take(3) as $subject)
                    <div class="flex items-center justify-between bg-white p-2 rounded">
                        <span>{{ $subject['subject']->name }}</span>
                        <span class="font-bold text-red-600">{{ $subject['average'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <!-- Subject Improvement Recommendations -->
    <div class="mt-6 bg-yellow-50 p-4 rounded-lg border border-yellow-200">
        <h3 class="text-lg font-semibold text-yellow-800 mb-2">
            <i class="fas fa-lightbulb mr-2"></i> Recommendations
        </h3>
        @php
            $worstSubject = collect($subjects)->map(function($subject) use ($termReports) {
                $scores = [];
                foreach($termReports as $semesterId => $reports) {
                    foreach($reports as $report) {
                        if(isset($report['results'][$subject->id])) {
                            $scores[] = $report['results'][$subject->id]['total_score'];
                        }
                    }
                }
                return [
                    'subject' => $subject,
                    'average' => !empty($scores) ? round(array_sum($scores) / count($scores), 1) : 0,
                    'pass_rate' => !empty($scores) ? round(count(array_filter($scores, fn($s) => $s >= 50)) / count($scores) * 100, 1) : 0
                ];
            })->sortBy('average')->first();
        @endphp

        @if($worstSubject && $worstSubject['pass_rate'] < 50)
            <p class="text-yellow-700">
                <strong>{{ $worstSubject['subject']->name }}</strong> needs special attention with
                an average score of {{ $worstSubject['average'] }} and only
                {{ $worstSubject['pass_rate'] }}% of students passing. Consider additional
                teaching support or review sessions for this subject.
            </p>
        @else
            <p class="text-yellow-700">
                All subjects are performing adequately, with no subject falling below 50% pass rate.
                Focus on maintaining these standards.
            </p>
        @endif
    </div>
</div>



                    <!-- New: Student Subject Strengths & Weaknesses -->
                    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                        <h2 class="text-xl font-bold text-blue-800 mb-4">Student Subject Analysis</h2>

                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-blue-50">
                                    <tr>
                                        <th
                                            class="px-6 py-3 text-left text-xs font-medium text-blue-800 uppercase tracking-wider">
                                            Student</th>
                                        <th
                                            class="px-6 py-3 text-left text-xs font-medium text-blue-800 uppercase tracking-wider">
                                            Strongest Subject</th>
                                        <th
                                            class="px-6 py-3 text-left text-xs font-medium text-blue-800 uppercase tracking-wider">
                                            Weakest Subject</th>
                                        <th
                                            class="px-6 py-3 text-left text-xs font-medium text-blue-800 uppercase tracking-wider">
                                            Most Improved</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    @foreach ($annualReports as $report)
                                        @php
                                            $strongestSubject = collect($report['subject_totals'])
                                                ->sortByDesc('average')
                                                ->first();
                                            $weakestSubject = collect($report['subject_totals'])
                                                ->sortBy('average')
                                                ->first();
                                            // Simple improvement calculation - could be enhanced with more data
                                            $mostImproved = collect($report['subject_totals'])
                                                ->sortByDesc(function ($item) {
                                                    return $item['average'] - $item['average'] * 0.8; // Example improvement calculation
                                                })
                                                ->first();
                                            $hasSubjectAnalysis = $strongestSubject !== null
                                                && $weakestSubject !== null
                                                && $mostImproved !== null;
                                        @endphp
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="flex items-center">
                                                    <div class="flex-shrink-0 h-10 w-10">
                                                        <img class="h-10 w-10 rounded-full"
                                                            src="{{ $report['student']->user->profile_photo_url }}"
                                                            alt="{{ $report['student']->user->name }}">
                                                    </div>
                                                    <div class="ml-4">
                                                        <div class="text-sm font-medium text-gray-900">
                                                            {{ $report['student']->user->name }}</div>
                                                        <div class="text-sm text-gray-500">Rank: {{ $report['rank'] }}
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                                @if ($hasSubjectAnalysis)
                                                    {{ $strongestSubject['subject']->name }}
                                                    ({{ $strongestSubject['average'] }})
                                                @else
                                                    <span class="text-gray-400">No scores</span>
                                                @endif
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                                @if ($hasSubjectAnalysis)
                                                    {{ $weakestSubject['subject']->name }} ({{ $weakestSubject['average'] }})
                                                @else
                                                    <span class="text-gray-400">No scores</span>
                                                @endif
                                            </td>
                                            <td class="px-6 py-4 text-sm">
                                                @if ($hasSubjectAnalysis)
                                                    {{ $mostImproved['subject']->name }}
                                                    @if ($weakestSubject['average'] > 0)
                                                        (+{{ round(($mostImproved['average'] / $weakestSubject['average'] - 1) * 100) }}%)
                                                    @else
                                                        (N/A)
                                                    @endif
                                                @else
                                                    <span class="text-gray-400">No scores</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>



     <!-- Detailed Annual Results - Enhanced Version -->
<div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
    <h2 class="text-xl font-bold text-blue-800 mb-4">Detailed Annual Results</h2>

    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-blue-50">
                <tr>
                    <!-- Student Column (Sticky) -->
                    <th class="px-6 py-3 text-left text-xs font-medium text-blue-800 uppercase tracking-wider sticky left-0 bg-blue-50 z-10 min-w-[220px]">
                        Student
                    </th>

                    <!-- Subject Headers -->
                    @foreach ($subjects as $subject)
                        <th colspan="{{ count($semesters) + 2 }}" class="px-4 py-3 text-center text-xs font-medium text-blue-800 uppercase tracking-wider border-b border-blue-200 group">
                            <div class="flex items-center justify-center">
                                {{ $subject->name }}
                                <span class="ml-2 text-xs text-blue-600 font-normal">
                                    (Max: {{ $subject->max_score ?? 100 }})
                                </span>
                            </div>
                            <div class="text-[10px] text-blue-600 mt-1 flex">
                                @foreach ($semesters as $semester)
                                    <span class="inline-block w-16">{{ $semester->name }}</span>
                                @endforeach
                                <span class="inline-block w-16">Avg</span>
                                <span class="inline-block w-16">Trend</span>
                            </div>
                        </th>
                    @endforeach

                    <!-- Summary Columns -->
                    <th class="px-4 py-3 text-center text-xs font-medium text-blue-800 uppercase tracking-wider">
                        Total
                    </th>
                    <th class="px-4 py-3 text-center text-xs font-medium text-blue-800 uppercase tracking-wider">
                        Average
                    </th>
                    <th class="px-4 py-3 text-center text-xs font-medium text-blue-800 uppercase tracking-wider">
                        Rank
                    </th>
                </tr>
            </thead>

            <tbody class="bg-white divide-y divide-gray-200">
                @foreach ($annualReports as $report)
                    @php
                        // Pre-calculate all scores for performance
                        $studentScores = [];
                        $subjectAverages = [];
                        $grandTotal = 0;

                        foreach ($subjects as $subject) {
                            $scores = [];
                            $total = 0;
                            $count = 0;

                            foreach ($semesters as $semester) {
                                $termReport = collect($termReports[$semester->id] ?? [])
                                    ->firstWhere('student.id', $report['student']->id);
                                $result = data_get($termReport, "results.{$subject->id}");

                                $score = $result['total_score'] ?? null;
                                $scores[$semester->id] = [
                                    'score' => $score,
                                    'details' => $result ? [
                                        'ca1' => $result['ca1_score'] ?? '-',
                                        'ca2' => $result['ca2_score'] ?? '-',
                                        'ca3' => $result['ca3_score'] ?? '-',
                                        'ca4' => $result['ca4_score'] ?? '-',
                                        'exam' => $result['exam_score'] ?? '-'
                                    ] : null
                                ];

                                if (!is_null($score)) {
                                    $total += $score;
                                    $count++;
                                }
                            }

                            $average = $count > 0 ? round($total / $count, 1) : null;
                            $studentScores[$subject->id] = $scores;
                            $subjectAverages[$subject->id] = $average;
                            $grandTotal += $average ?? 0;
                        }

                        // Color coding function
                        $scoreColor = function($score, $max = 100) {
                            if (is_null($score)) return '';
                            $percentage = ($score / $max) * 100;
                            return match(true) {
                                $percentage >= 75 => 'bg-green-100 text-green-800',
                                $percentage >= 60 => 'bg-blue-100 text-blue-800',
                                $percentage >= 50 => 'bg-yellow-100 text-yellow-800',
                                $percentage >= 40 => 'bg-orange-100 text-orange-800',
                                default => 'bg-red-100 text-red-800',
                            };
                        };

                        $overallPercentage = count($subjects) > 0 ? round($grandTotal / (count($subjects) * 100), 1) : 0;
                    @endphp

                    <tr class="hover:bg-gray-50">
                        <!-- Student Column -->
                        <td class="px-6 py-4 whitespace-nowrap sticky left-0 bg-white z-10">
                            <div class="flex items-center">
                                <div class="flex-shrink-0 h-10 w-10">
                                    <img class="h-10 w-10 rounded-full object-cover border border-gray-200"
                                        src="{{ $report['student']->user->profile_photo_url }}"
                                        alt="{{ $report['student']->user->name }}"
                                        onerror="this.src='{{ asset(config('app.logo', 'logo.png')) }}'">
                                </div>
                                <div class="ml-4">
                                    <div class="font-medium text-gray-900">
                                        {{ $report['student']->user->name }}
                                    </div>
                                    <div class="text-xs text-gray-500">
                                        {{ $report['student']->admission_number }}
                                    </div>
                                </div>
                            </div>
                        </td>

                        <!-- Subject Data -->
                        @foreach ($subjects as $subject)
                            @php
                                $maxScore = $subject->max_score ?? 100;
                                $scores = $studentScores[$subject->id] ?? [];
                                $average = $subjectAverages[$subject->id] ?? null;
                                $trendScores = array_filter(array_column($scores, 'score'), fn($s) => !is_null($s));
                            @endphp

                           <!-- Term Scores -->
@foreach ($semesters as $semester)
@php
    $scoreData = $scores[$semester->id] ?? null;
    $score = $scoreData['score'] ?? null;
    $details = $scoreData['details'] ?? null;
@endphp

<td class="px-3 py-2 text-center relative group"
    x-data="{ showTooltip: false }"
    @mouseover="showTooltip = true"
    @mouseleave="showTooltip = false">

    @if(!is_null($score))
        <span class="inline-block px-2 py-1 rounded-full text-xs font-medium {{ $scoreColor($score, $maxScore) }}">
            {{ $score }}
        </span>

        <!-- Score Breakdown Tooltip -->
        <div x-show="showTooltip"
             x-transition
             class="absolute z-20 w-56 p-2 text-xs bg-gray-900 text-white rounded-lg shadow-lg bottom-full left-1/2 transform -translate-x-1/2">
            <div class="font-bold mb-1">{{ $subject->name }} - {{ $semester->name }}</div>
            <div class="grid grid-cols-2 gap-1">
                <div>CA 1 (10):</div>
                <div class="text-right">{{ $details['ca1'] ?? '-' }}</div>
                <div>CA 2 (10):</div>
                <div class="text-right">{{ $details['ca2'] ?? '-' }}</div>
                <div>CA 3 (10):</div>
                <div class="text-right">{{ $details['ca3'] ?? '-' }}</div>
                <div>CA 4 (10):</div>
                <div class="text-right">{{ $details['ca4'] ?? '-' }}</div>
                <div class="col-span-2 border-t border-gray-700 mt-1 pt-1">
                    <div class="flex justify-between">
                        <span>Exam (60):</span>
                        <span>{{ $details['exam'] ?? '-' }}</span>
                    </div>
                    <div class="flex justify-between font-bold">
                        <span>Total:</span>
                        <span>{{ $score }}</span>
                    </div>
                </div>
            </div>
        </div>
    @else
        <span class="text-gray-400">-</span>
    @endif
</td>
@endforeach

                            <!-- Subject Average -->
                            <td class="px-3 py-2 text-center font-bold bg-gray-50 {{ $scoreColor($average, $maxScore) }}">
                                {{ $average ?? '-' }}
                            </td>

                            <!-- Trend Indicator -->
                            <td class="px-3 py-2 text-center">
                                @if(count($trendScores) > 1)
                                    @php
                                        $first = reset($trendScores);
                                        $last = end($trendScores);
                                        $trend = $last - $first;
                                    @endphp
                                    <span class="inline-flex items-center">
                                        @if($trend > 0)
                                            <span class="text-green-600 text-sm">↑</span>
                                            <span class="text-green-600 text-xs ml-1">{{ abs($trend) }}</span>
                                        @elseif($trend < 0)
                                            <span class="text-red-600 text-sm">↓</span>
                                            <span class="text-red-600 text-xs ml-1">{{ abs($trend) }}</span>
                                        @else
                                            <span class="text-gray-400 text-sm">→</span>
                                        @endif
                                    </span>
                                @else
                                    <span class="text-gray-400">-</span>
                                @endif
                            </td>
                        @endforeach

                        <!-- Grand Total -->
                        <td class="px-4 py-2 text-center font-bold bg-blue-50">
                            {{ $grandTotal }}
                        </td>

                        <!-- Overall Average -->
                        <td class="px-4 py-2 text-center font-bold">
                            <span @class([
                                'px-2 py-1 rounded-full text-xs',
                                'bg-green-100 text-green-800' => $overallPercentage >= 75,
                                'bg-blue-100 text-blue-800' => $overallPercentage >= 60 && $overallPercentage < 75,
                                'bg-yellow-100 text-yellow-800' => $overallPercentage >= 50 && $overallPercentage < 60,
                                'bg-orange-100 text-orange-800' => $overallPercentage >= 40 && $overallPercentage < 50,
                                'bg-red-100 text-red-800' => $overallPercentage < 40,
                            ])>
                                {{ $overallPercentage }}%
                            </span>
                        </td>

                        <!-- Class Rank -->
                        <td class="px-4 py-2 text-center font-bold">
                            {{ $report['rank'] }}/{{ count($annualReports) }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>




                </div>
            </template>
        @endif





    </div>

    @push('scripts')
        <script>
            document.addEventListener('alpine:init', () => {
                Alpine.data('annualClassResults', () => ({
                    currentTerm: 'annual',
                    semesters: @json($semesters ?? []),
                    termReports: @json($termReports ?? []),
                    termStats: @json($termStats ?? []),
                    annualReports: @json($annualReports ?? []),
                    init() {
                        // Initialize any additional data or logic here
                    }
                }));
            });
        </script>
    @endpush

    @push('styles')
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
        <style>
            @media print {
                .print\:block {
                    display: block !important;
                }

                .no-print {
                    display: none !important;
                }

                body {
                    background: white !important;
                    font-size: 11pt !important;
                }

                .container {
                    width: 100% !important;
                    padding: 0 !important;
                    margin: 0 !important;
                }

                table {
                    width: 100% !important;
                    font-size: 10pt !important;
                }

                th,
                td {
                    padding: 4px 6px !important;
                    border: 1px solid #ddd !important;
                }

                th {
                    background-color: #f8f8f8 !important;
                }

                .shadow {
                    box-shadow: none !important;
                }
            }
        </style>
    @endpush
@endsection
