<?php

namespace App\Livewire\Result\View;

use Livewire\Component;
use Livewire\Attributes\On;
use App\Models\{AcademicYear, StudentRecord, MyClass, Section, Result, Semester, Subject};
use App\Traits\ResolvesAccessibleStudentResults;
use App\Support\StudentPeriodActivity;
use App\Support\ClassExamActivity;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;

class ClassResults extends Component
{
    use ResolvesAccessibleStudentResults;

    public $academicYearId;
    public $semesterId;
    public $selectedClass;
    public $selectedSection;
    public $classResults; // REMOVE = []
    public $subjects; // REMOVE = []
    public $resultPeriodNotice = null;
    public int $pendingApprovalCount = 0;
    public ?string $approvalStatusMessage = null;

    #[Locked]
    public bool $canApproveResults = false;

    public function mount()
    {
        $school = auth()->user()?->school;

        $this->academicYearId = $school?->academic_year_id;
        $this->semesterId = $school?->semester_id;
        $this->classResults = collect(); // ADD THIS
        $this->subjects = collect(); // ADD THIS
        $this->resultPeriodNotice = null;
        $this->canApproveResults = auth()->user()?->hasAnyRole(['super-admin', 'super_admin']) === true;

        abort_unless(
            $this->canBrowseAllStudentResults() || $this->currentUserCanAccessClassOnlyResultTools(),
            403
        );

        $requestedClassId = (int) request()->query('class', 0);
        if ($requestedClassId > 0 && $this->currentUserCanViewClassTeacherClass($requestedClassId)) {
            $classExists = MyClass::query()
                ->whereKey($requestedClassId)
                ->whereHas('classGroup', fn ($query) => $query->where('school_id', auth()->user()->school_id))
                ->exists();

            if ($classExists) {
                $this->selectedClass = $requestedClassId;
                $this->loadResults();
            }
        }
    }

    #[On('academic-period-changed')]
    public function handlePeriodChange($data)
    {
        $this->academicYearId = $data['academicYearId'];
        $this->semesterId = $data['semesterId'];
        $this->reset(['selectedClass', 'selectedSection']);
        $this->classResults = collect(); // CHANGE from [] to collect()
        $this->resultPeriodNotice = null;
        $this->pendingApprovalCount = 0;
        $this->approvalStatusMessage = null;
    }

    public function loadResults()
    {
        if (!$this->selectedClass) {
            $this->dispatch('error', 'Please select a class');
            return;
        }

        $classExists = MyClass::where('id', $this->selectedClass)
            ->whereHas('classGroup', function ($query) {
                $query->where('school_id', auth()->user()->school_id);
            })
            ->exists();
        if (!$classExists) {
            $this->dispatch('error', 'Selected class is not in your current school.');
            return;
        }

        if (!$this->currentUserCanViewClassTeacherClass($this->selectedClass)) {
            $this->dispatch('error', 'You can only view class results for your assigned class.');
            return;
        }

        $participation = ClassExamActivity::participation(
            (int) auth()->user()->school_id,
            (int) $this->academicYearId,
            (int) $this->semesterId,
            (int) $this->selectedClass
        );
        if ($participation) {
            $label = $participation->examination_name ?: str_replace('_', ' ', $participation->status);
            $this->classResults = collect();
            $this->resultPeriodNotice = "No internal result was issued: {$label}. {$participation->reason}";
            $this->pendingApprovalCount = 0;
            return;
        }

        if ($this->selectedSection) {
            $sectionExists = Section::where('id', $this->selectedSection)
                ->where('my_class_id', $this->selectedClass)
                ->whereHas('myClass.classGroup', function ($query) {
                    $query->where('school_id', auth()->user()->school_id);
                })
                ->exists();

            if (!$sectionExists) {
                $this->dispatch('error', 'Selected section is not valid for your current school/class.');
                return;
            }
        }
    
        $studentRecordIds = StudentRecord::activeStudentRecordIdsForSchoolAcademicYear(
            auth()->user()?->school_id,
            $this->academicYearId,
            (int) $this->selectedClass,
            $this->selectedSection ? (int) $this->selectedSection : null,
            true
        );
        $studentRecordIds = StudentPeriodActivity::filterIncluded(
            $studentRecordIds,
            (int) auth()->user()->school_id,
            (int) $this->academicYearId,
            (int) $this->semesterId
        );
    
        if ($studentRecordIds->isEmpty()) {
            $this->dispatch('error', 'No students found for this class in current academic year');
            $this->classResults = collect();
            $this->resultPeriodNotice = null;
            $this->pendingApprovalCount = 0;
            return;
        }
    
        // Get subjects for this class
        $this->subjects = $this->classSubjectsQuery((int) $this->selectedClass)->get();
        $this->pendingApprovalCount = Result::query()
            ->whereIn('student_record_id', $studentRecordIds)
            ->whereIn('subject_id', $this->subjects->pluck('id'))
            ->where('academic_year_id', $this->academicYearId)
            ->where('semester_id', $this->semesterId)
            ->where('approved', false)
            ->count();
    
        $students = StudentRecord::withoutGlobalScope('notGraduated')
            ->whereIn('student_records.id', $studentRecordIds)
            ->with([
                'user' => function ($query) {
                    $query->whereNull('deleted_at');
                },
                'results' => function ($q) {
                    $q->where('academic_year_id', $this->academicYearId)
                        ->where('semester_id', $this->semesterId)
                        ->with('subject');
                }
            ])
            ->whereHas('user', fn($q) => $q->where('school_id', auth()->user()->school_id)->whereNull('deleted_at'))
            ->orderByName()
            ->get();
    
        // Process results for each student
        foreach ($students as $student) {
            // Skip if user is null (soft-deleted)
            if (!$student->user) {
                continue;
            }
            
            $totalScore = 0;
            $subjectResults = [];
    
            foreach ($this->subjects as $subject) {
                $result = $student->results->firstWhere('subject_id', $subject->id);
                if ($result) {
                    $subjectResults[$subject->id] = [
                        'total_score' => $result->total_score,
                        'grade' => $this->calculateGrade($result->total_score),
                    ];
                    $totalScore += $result->total_score;
                }
            }
    
            $student->setAttribute('subject_results', $subjectResults);
            $student->setAttribute('total_score', $totalScore);
            $student->setAttribute('average_score', 
                count($subjectResults) > 0 ? round($totalScore / count($subjectResults), 2) : 0
            );
        }
    
        // Filter out any students without users
        $students = $students->filter(fn($student) => $student->user);

        if ($students->flatMap->results->isEmpty()) {
            $this->resultPeriodNotice = $this->buildResultPeriodNotice($studentRecordIds);
        } else {
            $this->resultPeriodNotice = null;
        }
    
        // Calculate positions
        $rankedStudents = $students->sortByDesc('average_score')->values();
        $rank = 1;
        $prevScore = null;
        $studentsAtRank = 0;
    
        foreach ($rankedStudents as $student) {
            if ($prevScore !== null && $student->average_score < $prevScore) {
                $rank += $studentsAtRank;
                $studentsAtRank = 1;
            } else {
                $studentsAtRank++;
            }
            $student->setAttribute('position', $rank);
            $prevScore = $student->average_score;
        }
    
        $this->classResults = $students->sortBy('position');
    }

    public function approveDisplayedResults(): void
    {
        abort_unless(auth()->user()?->hasAnyRole(['super-admin', 'super_admin']) === true, 403);

        $schoolId = (int) auth()->user()->school_id;
        $classId = (int) $this->selectedClass;
        $academicYearId = (int) $this->academicYearId;
        $semesterId = (int) $this->semesterId;

        abort_unless($classId && $academicYearId && $semesterId, 422, 'Select a valid class and result period.');
        abort_unless(
            AcademicYear::query()
                ->whereKey($academicYearId)
                ->where('school_id', $schoolId)
                ->exists(),
            422,
            'Select a valid academic year.'
        );
        abort_unless(
            Semester::query()
                ->whereKey($semesterId)
                ->where('academic_year_id', $academicYearId)
                ->where('school_id', $schoolId)
                ->exists(),
            422,
            'Select a valid term.'
        );
        abort_unless(
            MyClass::query()
                ->whereKey($classId)
                ->whereHas('classGroup', fn ($query) => $query->where('school_id', $schoolId))
                ->exists(),
            422,
            'Select a valid class.'
        );

        if ($this->selectedSection) {
            abort_unless(
                Section::query()
                    ->whereKey($this->selectedSection)
                    ->where('my_class_id', $classId)
                    ->whereHas('myClass.classGroup', fn ($query) => $query->where('school_id', $schoolId))
                    ->exists(),
                422,
                'Select a valid section.'
            );
        }

        $studentRecordIds = StudentPeriodActivity::filterIncluded(
            StudentRecord::activeStudentRecordIdsForSchoolAcademicYear(
                $schoolId,
                $academicYearId,
                $classId,
                $this->selectedSection ? (int) $this->selectedSection : null,
                true
            ),
            $schoolId,
            $academicYearId,
            $semesterId
        );
        $subjectIds = $this->classSubjectsQuery($classId)->pluck('subjects.id');

        $approvedCount = DB::transaction(function () use (
            $studentRecordIds,
            $subjectIds,
            $academicYearId,
            $semesterId
        ): int {
            $results = Result::query()
                ->whereIn('student_record_id', $studentRecordIds)
                ->whereIn('subject_id', $subjectIds)
                ->where('academic_year_id', $academicYearId)
                ->where('semester_id', $semesterId)
                ->where('approved', false)
                ->lockForUpdate()
                ->get();

            $results->each(fn (Result $result) => $result->update(['approved' => true]));

            return $results->count();
        });

        $this->approvalStatusMessage = $approvedCount > 0
            ? number_format($approvedCount).' displayed result entries were approved.'
            : 'No displayed result entries were awaiting approval.';
        $this->loadResults();
    }

    protected function classSubjectsQuery(int $classId)
    {
        return Subject::query()
            ->where('subjects.school_id', auth()->user()->school_id)
            ->where('subjects.is_legacy', false)
            ->whereHas('classes', function ($classQuery) use ($classId) {
                $classQuery->where('my_classes.id', $classId);
            })
            ->orderBy('subjects.name')
            ->distinct();
    }

    protected function buildResultPeriodNotice($studentRecordIds): ?string
    {
        if (!$this->academicYearId || !$this->semesterId || collect($studentRecordIds)->isEmpty()) {
            return null;
        }

        $availableSemesterIds = Result::query()
            ->whereIn('student_record_id', collect($studentRecordIds))
            ->where('academic_year_id', $this->academicYearId)
            ->where('semester_id', '!=', $this->semesterId)
            ->distinct()
            ->pluck('semester_id');

        if ($availableSemesterIds->isEmpty()) {
            return null;
        }

        $currentSemesterName = \App\Models\Semester::query()
            ->where('school_id', auth()->user()->school_id)
            ->where('id', $this->semesterId)
            ->value('name') ?? 'the active term';

        $availableTerms = \App\Models\Semester::query()
            ->where('school_id', auth()->user()->school_id)
            ->whereIn('id', $availableSemesterIds)
            ->orderBy('name')
            ->pluck('name')
            ->map(fn ($name) => trim($name))
            ->values();

        if ($availableTerms->isEmpty()) {
            return null;
        }

        return 'No uploaded results were found for ' . trim($currentSemesterName) .
            '. Results exist for ' . $availableTerms->join(', ') . '.';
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

    public function render()
    {
        $classes = $this->accessibleClassTeacherClassesQuery()
            ->orderBy('name')
            ->get();
        $sections = Section::when($this->selectedClass, function ($q) {
            $q->where('my_class_id', $this->selectedClass)
                ->whereHas('myClass.classGroup', function ($query) {
                    $query->where('school_id', auth()->user()->school_id);
                });
        })->get();

        return view('livewire.result.view.class-results', compact('classes', 'sections'))
            ->layout('layouts.result', [
                'title' => 'View Class Results',
                'page_heading' => 'View Class Results'
            ]);
    }
}
