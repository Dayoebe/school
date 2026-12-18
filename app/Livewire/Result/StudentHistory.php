<?php

namespace App\Livewire\Result;

use App\Models\AcademicYear;
use App\Models\MyClass;
use App\Models\Result;
use App\Models\ResultPublication;
use App\Models\Section;
use App\Traits\ResolvesAccessibleStudentResults;
use Livewire\Component;
use Livewire\WithPagination;

class StudentHistory extends Component
{
    use ResolvesAccessibleStudentResults;
    use WithPagination;

    public $selectedClass;

    public $selectedSection;

    public $searchTerm = '';

    public $selectedStudent;

    public $viewingHistory = false;

    // Student history data
    public $studentRecord;

    public $academicYears = [];

    public $historyData = [];

    public $overallStats = [];

    protected $paginationTheme = 'tailwind';

    public function mount()
    {
        if ($this->isRestrictedTeacherResultViewer() && ! $this->currentUserCanAccessClassOnlyResultTools()) {
            abort(403);
        }

        if ($this->isStudentResultViewer() && auth()->user()?->studentRecord) {
            $this->viewHistory(auth()->user()->studentRecord->id);
        }
    }

    public function viewHistory($studentId)
    {
        $this->studentRecord = $this->accessibleStudentRecordsQuery()
            ->with(['user', 'myClass', 'section'])
            ->findOrFail($studentId);
        $familyRestricted = $this->isRestrictedToOwnFamilyResults();

        // Get all academic years this student has results for
        $publishedSemesterIds = $familyRestricted
            ? ResultPublication::query()
                ->where('school_id', auth()->user()->school_id)
                ->whereNotNull('published_at')
                ->whereNotNull('semester_id')
                ->pluck('semester_id')
                ->map(fn ($id) => (int) $id)
            : null;

        $this->academicYears = AcademicYear::whereHas('semesters.results', function ($q) use ($studentId, $publishedSemesterIds, $familyRestricted) {
            $q->where('student_record_id', $studentId)
                ->when($familyRestricted, fn ($query) => $query->where('approved', true))
                ->when($publishedSemesterIds !== null, fn ($query) => $query->whereIn('semester_id', $publishedSemesterIds));
        })
            ->where('school_id', auth()->user()->school_id)
            ->with(['semesters' => function ($q) use ($studentId, $publishedSemesterIds, $familyRestricted) {
                $q->when($publishedSemesterIds !== null, fn ($query) => $query->whereIn('semesters.id', $publishedSemesterIds))
                    ->whereHas('results', function ($query) use ($studentId, $familyRestricted) {
                        $query->where('student_record_id', $studentId)
                            ->when($familyRestricted, fn ($query) => $query->where('approved', true));
                    });
            }])
            ->orderBy('start_year', 'desc')
            ->get();

        // Build history data
        $this->historyData = [];
        $allScores = [];

        foreach ($this->academicYears as $year) {
            $yearData = [
                'year' => $year,
                'semesters' => [],
            ];

            foreach ($year->semesters as $semester) {
                $results = Result::where('student_record_id', $studentId)
                    ->where('academic_year_id', $year->id)
                    ->where('semester_id', $semester->id)
                    ->when($familyRestricted, fn ($query) => $query->where('approved', true))
                    ->with('subject')
                    ->get();

                if ($results->isNotEmpty()) {
                    $totalScore = $results->sum('total_score');
                    $maxPossible = $results->count() * 100;
                    $percentage = $maxPossible > 0 ? round(($totalScore / $maxPossible) * 100, 2) : 0;

                    $yearData['semesters'][] = [
                        'semester' => $semester,
                        'results' => $results,
                        'total_score' => $totalScore,
                        'percentage' => $percentage,
                        'subjects_count' => $results->count(),
                    ];

                    $allScores[] = $percentage;
                }
            }

            if (! empty($yearData['semesters'])) {
                $this->historyData[] = $yearData;
            }
        }

        // Calculate overall statistics
        if (! empty($allScores)) {
            $this->overallStats = [
                'total_terms' => count($allScores),
                'average_score' => round(array_sum($allScores) / count($allScores), 2),
                'highest_score' => max($allScores),
                'lowest_score' => min($allScores),
            ];

            // Find best and worst subjects
            $subjectScores = [];
            foreach ($this->historyData as $yearData) {
                foreach ($yearData['semesters'] as $semesterData) {
                    foreach ($semesterData['results'] as $result) {
                        if (! isset($subjectScores[$result->subject->name])) {
                            $subjectScores[$result->subject->name] = [];
                        }
                        $subjectScores[$result->subject->name][] = $result->total_score;
                    }
                }
            }

            $subjectAverages = [];
            foreach ($subjectScores as $subject => $scores) {
                $subjectAverages[$subject] = round(array_sum($scores) / count($scores), 2);
            }

            arsort($subjectAverages);
            $this->overallStats['best_subject'] = array_key_first($subjectAverages) ?? 'N/A';
            $this->overallStats['best_subject_avg'] = reset($subjectAverages) ?: 0;

            asort($subjectAverages);
            $this->overallStats['worst_subject'] = array_key_first($subjectAverages) ?? 'N/A';
            $this->overallStats['worst_subject_avg'] = reset($subjectAverages) ?: 0;
        }

        $this->viewingHistory = true;
    }

    public function updatedSelectedStudent($studentId)
    {
        if ($studentId) {
            $this->viewHistory($studentId);
        }
    }

    public function backToList()
    {
        $this->viewingHistory = false;
        $this->selectedStudent = null;
        $this->reset(['studentRecord', 'academicYears', 'historyData', 'overallStats']);
    }

    public function render()
    {
        $canBrowseAllStudents = $this->canBrowseAllStudentResults();
        $isStudentResultViewer = $this->isStudentResultViewer();
        $isParentResultViewer = $this->isParentResultViewer();
        $isRestrictedTeacherResultViewer = $this->isRestrictedTeacherResultViewer();

        $classes = $canBrowseAllStudents
            ? MyClass::whereHas('classGroup', function ($query) {
                $query->where('school_id', auth()->user()->school_id);
            })->orderBy('name')->get()
            : collect();

        $sections = $canBrowseAllStudents
            ? Section::when($this->selectedClass, function ($q) {
                $q->where('my_class_id', $this->selectedClass)
                    ->whereHas('myClass.classGroup', function ($query) {
                        $query->where('school_id', auth()->user()->school_id);
                    });
            })->get()
            : collect();

        $students = collect();
        $linkedChildren = $isParentResultViewer
            ? $this->accessibleStudentRecordsQuery()
                ->with(['user', 'myClass'])
                ->whereHas('user', fn ($query) => $query->where('school_id', auth()->user()->school_id)->whereNull('deleted_at'))
                ->orderByName()
                ->get()
            : collect();

        if (! $this->viewingHistory) {
            if ($canBrowseAllStudents && $this->selectedClass) {
                $students = $this->accessibleStudentRecordsQuery()
                    ->with(['user' => function ($query) {
                        $query->where('school_id', auth()->user()->school_id)
                            ->whereNull('deleted_at');
                    }, 'myClass'])
                    ->where('my_class_id', $this->selectedClass)
                    ->when($this->selectedSection, fn ($q) => $q->where('section_id', $this->selectedSection))
                    ->whereHas('user', function ($query) {
                        $query->where('school_id', auth()->user()->school_id)
                            ->whereNull('deleted_at')
                            ->when($this->searchTerm, function ($q) {
                                $q->where('name', 'like', '%'.$this->searchTerm.'%');
                            });
                    })
                    ->whereHas('results')
                    ->orderByName()
                    ->paginate(10);
            } elseif (! $canBrowseAllStudents) {
                $students = $this->accessibleStudentRecordsQuery()
                    ->with(['user' => function ($query) {
                        $query->where('school_id', auth()->user()->school_id)
                            ->whereNull('deleted_at');
                    }, 'myClass'])
                    ->whereHas('user', function ($query) {
                        $query->where('school_id', auth()->user()->school_id)
                            ->whereNull('deleted_at')
                            ->when($this->searchTerm, function ($q) {
                                $q->where('name', 'like', '%'.$this->searchTerm.'%');
                            });
                    })
                    ->whereHas('results')
                    ->orderByName()
                    ->paginate(10);
            }
        }

        return view('livewire.result.student-history', compact(
            'classes',
            'sections',
            'students',
            'linkedChildren',
            'canBrowseAllStudents',
            'isStudentResultViewer',
            'isParentResultViewer',
            'isRestrictedTeacherResultViewer'
        ))
            ->layout('layouts.result', [
                'title' => 'Student Academic History',
                'page_heading' => 'Student Academic History',
            ]);
    }
}
