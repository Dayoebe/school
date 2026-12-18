<?php

namespace App\Livewire\Result\View;

use App\Models\MyClass;
use App\Models\Result;
use App\Models\Section;
use App\Models\Semester;
use App\Models\StudentRecord;
use App\Models\Subject;
use App\Support\StudentPeriodActivity;
use App\Traits\ResolvesAccessibleStudentResults;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

class StudentResults extends Component
{
    use ResolvesAccessibleStudentResults;
    use WithPagination;

    public $academicYearId;

    public $semesterId;

    public $selectedClass;

    public $selectedSection;

    public $searchTerm = '';

    public $perPage = 10;

    // View student details
    public $viewingStudent = false;

    public $studentRecord;

    public $subjects = [];

    public $results = [];

    public $studentPosition;

    public $totalStudents;

    public $resultPeriodNotice = null;

    public bool $resultPublished = true;

    protected $paginationTheme = 'tailwind';

    protected function activeStudentRecordIdsForSelectedClass(?int $classId = null, ?int $sectionId = null)
    {
        $studentRecordIds = StudentRecord::activeStudentRecordIdsForSchoolAcademicYear(
            auth()->user()?->school_id,
            $this->academicYearId,
            $classId,
            $sectionId,
            true
        );

        return StudentPeriodActivity::filterIncluded(
            $studentRecordIds,
            (int) auth()->user()->school_id,
            (int) $this->academicYearId,
            $this->semesterId ? (int) $this->semesterId : null
        );
    }

    public function mount()
    {
        $school = auth()->user()?->school;

        $this->academicYearId = $school?->academic_year_id;
        $this->semesterId = $school?->semester_id;
        $this->resultPeriodNotice = null;
        $this->resultPublished = $this->familyCanViewTermResult($this->academicYearId, $this->semesterId);

        if ($this->isRestrictedTeacherResultViewer() && ! $this->currentUserCanAccessClassOnlyResultTools()) {
            abort(403);
        }

        if ($this->isStudentResultViewer() && auth()->user()?->studentRecord) {
            $this->viewStudent(auth()->user()->studentRecord->id);
        }
    }

    #[On('academic-period-changed')]
    public function handlePeriodChange($data)
    {
        $activeStudentId = $this->viewingStudent && $this->studentRecord
            ? $this->studentRecord->id
            : null;

        $this->academicYearId = $data['academicYearId'];
        $this->semesterId = $data['semesterId'];
        $this->resultPublished = $this->familyCanViewTermResult($this->academicYearId, $this->semesterId);

        $this->reset([
            'selectedClass',
            'selectedSection',
            'viewingStudent',
            'studentRecord',
            'subjects',
            'results',
            'studentPosition',
            'totalStudents',
            'resultPeriodNotice',
        ]);

        if ($activeStudentId) {
            $this->viewStudent($activeStudentId);

            return;
        }

        if ($this->isStudentResultViewer() && auth()->user()?->studentRecord) {
            $this->viewStudent(auth()->user()->studentRecord->id);
        }
    }

    public function viewStudent($studentId)
    {
        $this->studentRecord = $this->accessibleStudentRecordsQuery()
            ->with(['user', 'myClass', 'section'])
            ->findOrFail($studentId);

        if (! $this->familyCanViewTermResult($this->academicYearId, $this->semesterId)) {
            $this->resultPublished = false;
            $this->subjects = collect();
            $this->results = [];
            $this->studentPosition = null;
            $this->totalStudents = null;
            $this->resultPeriodNotice = 'This term result is still being prepared. The school will publish it when computation and review are complete.';
            $this->viewingStudent = true;

            return;
        }

        $this->resultPublished = true;
        $classId = DB::table('academic_year_student_record')
            ->where('student_record_id', $this->studentRecord->id)
            ->where('academic_year_id', $this->academicYearId)
            ->value('my_class_id') ?: $this->studentRecord->my_class_id;

        // Get subjects for this student
        $this->subjects = Subject::query()
            ->where('school_id', auth()->user()->school_id)
            ->where(function ($query) use ($classId) {
                $query->where('my_class_id', $classId)
                    ->orWhereHas('classes', function ($classQuery) use ($classId) {
                        $classQuery->where('my_classes.id', $classId);
                    });
            })
            ->where('school_id', auth()->user()->school_id)
            ->orderBy('name')
            ->distinct()
            ->get();

        // Load results
        $resultsCollection = Result::where('student_record_id', $this->studentRecord->id)
            ->where('academic_year_id', $this->academicYearId)
            ->where('semester_id', $this->semesterId)
            ->when($this->isRestrictedToOwnFamilyResults(), fn ($query) => $query->where('approved', true))
            ->with('subject')
            ->get();

        $this->resultPeriodNotice = $resultsCollection->isEmpty()
            ? $this->buildResultPeriodNotice(collect([$this->studentRecord->id]))
            : null;

        $this->results = [];
        foreach ($resultsCollection as $result) {
            $this->results[$result->subject_id] = [
                'ca1_score' => $result->ca1_score,
                'ca2_score' => $result->ca2_score,
                'ca3_score' => $result->ca3_score,
                'ca4_score' => $result->ca4_score,
                'exam_score' => $result->exam_score,
                'total_score' => $result->total_score,
                'grade' => $this->calculateGrade($result->total_score),
                'comment' => $result->teacher_comment,
            ];
        }

        // Calculate position
        $this->calculatePosition();

        $this->viewingStudent = true;
    }

    protected function calculatePosition()
    {
        $classId = DB::table('academic_year_student_record')
            ->where('student_record_id', $this->studentRecord->id)
            ->where('academic_year_id', $this->academicYearId)
            ->value('my_class_id') ?: $this->studentRecord->my_class_id;

        $studentRecordIds = $this->activeStudentRecordIdsForSelectedClass((int) $classId);

        $classStudents = StudentRecord::withoutGlobalScope('notGraduated')->with([
            'studentSubjects',
            'results' => function ($query) {
                $query->where('academic_year_id', $this->academicYearId)
                    ->where('semester_id', $this->semesterId)
                    ->when($this->isRestrictedToOwnFamilyResults(), fn ($query) => $query->where('approved', true));
            },
        ])
            ->whereIn('student_records.id', $studentRecordIds)
            ->whereHas('user', fn ($q) => $q->where('school_id', auth()->user()->school_id)->whereNull('deleted_at'))
            ->get();

        $this->totalStudents = $classStudents->count();

        $classSubjectIds = DB::table('class_subject')
            ->where('my_class_id', $classId)
            ->pluck('subject_id');
        $scores = $classStudents->map(function ($record) use ($classSubjectIds) {
            $subjectCount = $record->studentSubjects
                ->pluck('id')
                ->intersect($classSubjectIds)
                ->count();

            return [
                'id' => $record->id,
                'average_score' => $subjectCount > 0
                    ? round($record->results->whereIn('subject_id', $classSubjectIds)->sum('total_score') / $subjectCount, 2)
                    : 0,
            ];
        })->sortByDesc('average_score')->values();

        $rank = 1;
        $prevScore = null;
        $studentsAtRank = 0;

        foreach ($scores as $data) {
            if ($prevScore !== null && $data['average_score'] < $prevScore) {
                $rank += $studentsAtRank;
                $studentsAtRank = 1;
            } else {
                $studentsAtRank++;
            }

            if ($data['id'] == $this->studentRecord->id) {
                $this->studentPosition = $rank;
                break;
            }
            $prevScore = $data['average_score'];
        }
    }

    protected function calculateGrade($score)
    {
        return match (true) {
            $score >= 75 => 'A1',
            $score >= 70 => 'B2',
            $score >= 65 => 'B3',
            $score >= 60 => 'C4',
            $score >= 55 => 'C5',
            $score >= 50 => 'C6',
            $score >= 45 => 'D7',
            $score >= 40 => 'E8',
            default => 'F9',
        };
    }

    protected function buildResultPeriodNotice($studentRecordIds): ?string
    {
        if (! $this->academicYearId || ! $this->semesterId || collect($studentRecordIds)->isEmpty()) {
            return null;
        }

        $availableSemesterIds = Result::query()
            ->whereIn('student_record_id', collect($studentRecordIds))
            ->where('academic_year_id', $this->academicYearId)
            ->when($this->isRestrictedToOwnFamilyResults(), fn ($query) => $query->where('approved', true))
            ->where('semester_id', '!=', $this->semesterId)
            ->distinct()
            ->pluck('semester_id');

        if ($availableSemesterIds->isEmpty()) {
            return null;
        }

        $currentSemesterName = Semester::query()
            ->where('school_id', auth()->user()->school_id)
            ->where('id', $this->semesterId)
            ->value('name') ?? 'the active term';

        $availableTerms = Semester::query()
            ->where('school_id', auth()->user()->school_id)
            ->whereIn('id', $availableSemesterIds)
            ->orderBy('name')
            ->pluck('name')
            ->map(fn ($name) => trim($name))
            ->values();

        if ($availableTerms->isEmpty()) {
            return null;
        }

        return 'No uploaded results were found for '.trim($currentSemesterName).
            '. Results exist for '.$availableTerms->join(', ').'.';
    }

    public function backToList()
    {
        $this->viewingStudent = false;
        $this->reset(['studentRecord', 'subjects', 'results', 'resultPeriodNotice']);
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

        if (! $this->viewingStudent) {
            if ($canBrowseAllStudents && $this->selectedClass) {
                $classExists = MyClass::where('id', $this->selectedClass)
                    ->whereHas('classGroup', function ($query) {
                        $query->where('school_id', auth()->user()->school_id);
                    })
                    ->exists();

                if (! $classExists) {
                    return view('livewire.result.view.student-results', compact(
                        'classes',
                        'sections',
                        'students',
                        'canBrowseAllStudents',
                        'isStudentResultViewer',
                        'isParentResultViewer',
                        'isRestrictedTeacherResultViewer'
                    ))
                        ->layout('layouts.result', [
                            'title' => 'View Student Results',
                            'page_heading' => 'View Student Results',
                        ]);
                }

                $studentRecordIds = $this->activeStudentRecordIdsForSelectedClass(
                    (int) $this->selectedClass,
                    $this->selectedSection ? (int) $this->selectedSection : null
                );

                $students = $this->accessibleStudentRecordsQuery()
                    ->whereIn('student_records.id', $studentRecordIds)
                    ->with(['user' => function ($query) {
                        $query->where('school_id', auth()->user()->school_id)
                            ->whereNull('deleted_at');
                    }, 'results' => function ($q) {
                        $q->where('academic_year_id', $this->academicYearId)
                            ->where('semester_id', $this->semesterId);
                    }])
                    ->when($this->searchTerm, function ($q) {
                        $q->whereHas('user', function ($query) {
                            $query->where('name', 'like', '%'.$this->searchTerm.'%')
                                ->where('school_id', auth()->user()->school_id)
                                ->whereNull('deleted_at');
                        });
                    })
                    ->orderByName()
                    ->paginate($this->perPage);
            } elseif (! $canBrowseAllStudents) {
                $students = $this->accessibleStudentRecordsQuery()
                    ->when($isRestrictedTeacherResultViewer, function ($query) {
                        $query->whereIn(
                            'student_records.id',
                            $this->activeStudentRecordIdsForSelectedClass()
                        );
                    })
                    ->with(['user' => function ($query) {
                        $query->where('school_id', auth()->user()->school_id)
                            ->whereNull('deleted_at');
                    }, 'results' => function ($q) {
                        if ($this->familyCanViewTermResult($this->academicYearId, $this->semesterId)) {
                            $q->where('academic_year_id', $this->academicYearId)
                                ->where('semester_id', $this->semesterId)
                                ->when($this->isRestrictedToOwnFamilyResults(), fn ($query) => $query->where('approved', true));
                        } else {
                            $q->whereRaw('1 = 0');
                        }
                    }])
                    ->when($this->searchTerm, function ($q) {
                        $q->whereHas('user', function ($query) {
                            $query->where('name', 'like', '%'.$this->searchTerm.'%')
                                ->where('school_id', auth()->user()->school_id)
                                ->whereNull('deleted_at');
                        });
                    })
                    ->orderByName()
                    ->paginate($this->perPage);
            }
        }

        return view('livewire.result.view.student-results', compact(
            'classes',
            'sections',
            'students',
            'canBrowseAllStudents',
            'isStudentResultViewer',
            'isParentResultViewer',
            'isRestrictedTeacherResultViewer'
        ))
            ->layout('layouts.result', [
                'title' => 'View Student Results',
                'page_heading' => 'View Student Results',
            ]);
    }
}
