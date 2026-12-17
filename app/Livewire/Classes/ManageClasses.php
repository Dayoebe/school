<?php

namespace App\Livewire\Classes;

use App\Models\ClassGroup;
use App\Models\MyClass;
use App\Models\Section;
use App\Models\StudentPeriodStatus;
use App\Models\Subject;
use App\Models\StudentRecord;
use App\Models\User;
use App\Support\StudentPeriodActivity;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;

class ManageClasses extends Component
{
    use WithPagination, AuthorizesRequests;

    // ============================================
    // VIEW STATE
    // ============================================
    public $view = 'list';
    public $search = '';
    public $selectedClass = null;

    // ============================================
    // CLASS FORM
    // ============================================
    public $name = '';
    public $class_group_id = null;
    public $showInlineGroupForm = false;
    public $newClassGroupName = '';

    // ============================================
    // STUDENT MANAGEMENT
    // ============================================
    public $selectedStudents = [];
    public $selectAll = false;
    public $studentsCount = 0;
    public $sortField = 'name';
    public $sortDirection = 'asc';

    // ============================================
    // TEACHER MANAGEMENT
    // ============================================
    public $showTeacherModal = false;
    public $selectedTeachers = [];
    public $classTeachers = [];

    // ============================================
    // SECTION MANAGEMENT
    // ============================================
    public $showSectionModal = false;
    public $sectionName = '';
    public $editingSectionId = null;
    public $editingStudentSection = null;
    public $editingStudentSectionId = null;

    // ============================================
    // SUBJECT MANAGEMENT (UPDATED)
    // ============================================
    public $showSubjectModal = false;
    public $availableSubjects = [];
    public $subjectSearch = '';
    public $selectedSubjectIds = [];

    // ============================================
    // BULK OPERATIONS
    // ============================================
    public $targetClassId = null;
    public $targetSectionId = null;

    // ============================================
    // VALIDATION RULES
    // ============================================
    protected function rules()
    {
        return [
            'name' => [
                'required',
                'max:255',
                function ($attribute, $value, $fail) {
                    if (!$this->class_group_id) {
                        return;
                    }

                    $normalizedValue = trim((string) $value);

                    if (MyClass::lifecycleStatusForName($normalizedValue) !== null) {
                        $fail('This name is reserved for a student lifecycle status, not an academic class.');

                        return;
                    }

                    $query = MyClass::withTrashed()
                        ->where('class_group_id', $this->class_group_id)
                        ->where('name', $normalizedValue);

                    if ($this->selectedClass?->id) {
                        $query->where('id', '!=', $this->selectedClass->id);
                    }

                    if ($query->exists()) {
                        $fail('This class name already exists in the selected group.');
                    }
                },
            ],
            'class_group_id' => 'required|exists:class_groups,id',
        ];
    }

    // ============================================
    // LIFECYCLE HOOKS
    // ============================================
    public function mount()
    {
        $action = request()->query('action');
        $classId = request()->query('class') ?? request()->query('view');

        if ($action === 'create') {
            $this->showCreate();
        } elseif ($action === 'edit' && $classId) {
            $this->showEdit($classId);
        } elseif ($classId) {
            $this->showView($classId);
        }
    }

    // ============================================
    // VIEW NAVIGATION
    // ============================================
    public function showList()
    {
        $this->reset(['view', 'name', 'class_group_id', 'showInlineGroupForm', 'newClassGroupName', 'selectedClass', 'selectedStudents', 'selectAll']);
        $this->view = 'list';
    }

    public function showCreate()
    {
        $this->authorize('create', MyClass::class);
        $this->reset(['name', 'class_group_id', 'showInlineGroupForm', 'newClassGroupName']);
        $this->view = 'create';
    }

    public function openInlineGroupForm(): void
    {
        $this->authorize('create', ClassGroup::class);
        $this->resetValidation('newClassGroupName');
        $this->showInlineGroupForm = true;
    }

    public function cancelInlineGroupForm(): void
    {
        $this->reset(['showInlineGroupForm', 'newClassGroupName']);
        $this->resetValidation('newClassGroupName');
    }

    public function createInlineClassGroup(): void
    {
        $this->authorize('create', ClassGroup::class);
        $this->newClassGroupName = trim($this->newClassGroupName);
        $schoolId = (int) auth()->user()->school_id;

        $this->validate([
            'newClassGroupName' => [
                'required',
                'string',
                'max:100',
                \Illuminate\Validation\Rule::unique('class_groups', 'name')->where('school_id', $schoolId),
            ],
        ], [
            'newClassGroupName.unique' => 'A class group with this name already exists in your school.',
        ]);

        try {
            $group = ClassGroup::create([
                'name' => $this->newClassGroupName,
                'school_id' => $schoolId,
            ]);
        } catch (\Illuminate\Database\UniqueConstraintViolationException $exception) {
            $this->addError('newClassGroupName', 'A class group with this name already exists in your school.');
            return;
        }

        $this->class_group_id = $group->id;
        $this->cancelInlineGroupForm();
        session()->flash('success', 'Class group created and selected. You can now finish creating the class.');
    }

    public function showEdit($id)
    {
        $this->selectedClass = $this->getClassForCurrentSchool($id, ['classGroup']);
        $this->authorize('update', $this->selectedClass);
        $this->name = $this->selectedClass->name;
        $this->class_group_id = $this->selectedClass->class_group_id;
        $this->view = 'edit';
    }

    public function showView($id)
    {
        $this->selectedClass = $this->getClassForCurrentSchool($id, [
            'classGroup', 
            'sections', 
            'subjects.teachers',
            'subjects.classes.classGroup' // Also load the classes for each subject
        ]);
        
        $this->authorize('view', $this->selectedClass);
        
        $this->selectedStudents = [];
        $this->selectAll = false;
        $this->loadClassTeachers();
        $this->studentsCount = $this->selectedClass->studentsCount();
        
        $this->view = 'view';
    }
    
    
    // ============================================
    // CLASS CRUD OPERATIONS
    // ============================================
    public function create()
    {
        $this->authorize('create', MyClass::class);
        $this->name = trim($this->name);
        $this->validate();

        if (!$this->classGroupBelongsToCurrentSchool($this->class_group_id)) {
            $this->addError('class_group_id', 'Selected class group is not in your current school.');
            return;
        }

        try {
            MyClass::create([
                'name' => $this->name,
                'class_group_id' => $this->class_group_id,
            ]);
        } catch (\Illuminate\Database\UniqueConstraintViolationException $e) {
            $this->addError('name', 'This class name already exists in the selected group.');
            return;
        }

        session()->flash('success', 'Class created successfully!');
        $this->showList();
    }

    public function update()
    {
        $this->authorize('update', $this->selectedClass);
        $this->name = trim($this->name);
        $this->validate();

        if (!$this->classGroupBelongsToCurrentSchool($this->class_group_id)) {
            $this->addError('class_group_id', 'Selected class group is not in your current school.');
            return;
        }

        try {
            $this->selectedClass->update([
                'name' => $this->name,
                'class_group_id' => $this->class_group_id,
            ]);
        } catch (\Illuminate\Database\UniqueConstraintViolationException $e) {
            $this->addError('name', 'This class name already exists in the selected group.');
            return;
        }

        session()->flash('success', 'Class updated successfully!');
        $this->showList();
    }

    public function delete($id)
    {
        $class = $this->getClassForCurrentSchool($id);
        $this->authorize('delete', $class);

        $currentAcademicYearId = auth()->user()->school->academic_year_id;
        $hasStudents = DB::table('academic_year_student_record')
            ->where('my_class_id', $class->id)
            ->where('academic_year_id', $currentAcademicYearId)
            ->exists();

        if ($hasStudents) {
            session()->flash('error', 'Cannot delete class that contains students.');
            return;
        }

        $class->delete();
        session()->flash('success', 'Class deleted successfully!');
    }

    // ============================================
    // STUDENT OPERATIONS
    // ============================================
    public function updatedSelectAll($value)
    {
        if ($value) {
            $this->selectedStudents = $this->getStudentsForClass($this->selectedClass->id)
                ->pluck('id')->toArray();
        } else {
            $this->selectedStudents = [];
        }
    }

    public function updatedSelectedStudents()
    {
        $totalStudents = $this->getStudentsForClass($this->selectedClass->id)->count();
        $this->selectAll = count($this->selectedStudents) === $totalStudents;
    }

    public function sortBy($field)
    {
        if ($this->sortField === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortDirection = 'asc';
        }
        
        $this->sortField = $field;
    }

    private function getStudentsForClass($classId)
    {
        $currentAcademicYearId = auth()->user()->school->academic_year_id;
        
        if (!$currentAcademicYearId) {
            return collect();
        }
    
        $pivotData = DB::table('academic_year_student_record')
            ->where('my_class_id', $classId)
            ->where('academic_year_id', $currentAcademicYearId)
            ->select('student_record_id', 'my_class_id', 'section_id')
            ->get()
            ->keyBy('student_record_id');

        $fallbackStudents = StudentRecord::query()
            ->select('student_records.id', 'student_records.section_id')
            ->join('users', 'users.id', '=', 'student_records.user_id')
            ->where('student_records.my_class_id', $classId)
            ->whereNotExists(function ($query) use ($currentAcademicYearId) {
                $query->selectRaw('1')
                    ->from('academic_year_student_record as current_year_placement')
                    ->whereColumn('current_year_placement.student_record_id', 'student_records.id')
                    ->where('current_year_placement.academic_year_id', $currentAcademicYearId);
            })
            ->where('student_records.is_graduated', false)
            ->whereNull('users.deleted_at')
            ->where('users.school_id', auth()->user()->school_id)
            ->get();

        foreach ($fallbackStudents as $fallbackStudent) {
            if (!$pivotData->has($fallbackStudent->id)) {
                $pivotData->put($fallbackStudent->id, (object) [
                    'student_record_id' => $fallbackStudent->id,
                    'my_class_id' => $classId,
                    'section_id' => $fallbackStudent->section_id,
                ]);
            }
        }

        $studentRecordIds = StudentPeriodActivity::filterIncluded(
            $pivotData->pluck('student_record_id')->map(fn ($id) => (int) $id),
            (int) auth()->user()->school_id,
            (int) $currentAcademicYearId,
            auth()->user()->school?->semester_id ? (int) auth()->user()->school->semester_id : null
        );

        $pivotData = $pivotData->only($studentRecordIds->all());
    
        if ($studentRecordIds->isEmpty()) {
            return collect();
        }
    
        $classIds = $pivotData->pluck('my_class_id')->unique();
        $sectionIds = $pivotData->pluck('section_id')->filter()->unique();
        
        $classes = MyClass::whereIn('id', $classIds)
            ->whereHas('classGroup', fn ($q) => $q->where('school_id', auth()->user()->school_id))
            ->get()
            ->keyBy('id');
        $sections = Section::whereIn('id', $sectionIds)
            ->whereHas('myClass.classGroup', fn ($q) => $q->where('school_id', auth()->user()->school_id))
            ->get()
            ->keyBy('id');
    
        $query = StudentRecord::whereIn('student_records.id', $studentRecordIds)
            ->with(['user', 'studentSubjects'])
            ->select('student_records.*')
            ->join('users', 'student_records.user_id', '=', 'users.id')
            ->leftJoin('sections', 'student_records.section_id', '=', 'sections.id')
            ->whereNull('users.deleted_at')
            ->where('users.school_id', auth()->user()->school_id);
    
        switch ($this->sortField) {
            case 'name':
                $query->orderBy('users.name', $this->sortDirection);
                break;
            case 'section':
                if ($this->sortDirection === 'asc') {
                    $query->orderByRaw('sections.name IS NULL, sections.name ASC');
                } else {
                    $query->orderByRaw('sections.name IS NOT NULL, sections.name DESC');
                }
                break;
            case 'email':
                $query->orderBy('users.email', $this->sortDirection);
                break;
            default:
                $query->orderBy('users.name', 'asc');
        }
    
        $students = $query->get();
    
        $students->each(function($student) use ($pivotData, $classes, $sections) {
            if (isset($pivotData[$student->id])) {
                $pivot = $pivotData[$student->id];
                $student->setRelation('myClass', $classes->get($pivot->my_class_id));
                $student->setRelation('section', $pivot->section_id ? $sections->get($pivot->section_id) : null);
            }
        });
    
        return $students;
    }
    
    public function showEditStudentSection($studentId)
    {
        $student = $this->getStudentRecordForCurrentSchool($studentId);
        if (!$student) {
            session()->flash('error', 'Student record not found for current school.');
            return;
        }

        $this->editingStudentSectionId = $student->id;
        $this->editingStudentSection = $student->section_id;
        $this->dispatch('open-modal', id: 'student-section-modal');
    }

    public function updateStudentSection()
    {
        if (!$this->editingStudentSectionId) return;

        $student = $this->getStudentRecordForCurrentSchool($this->editingStudentSectionId);
        if (!$student) {
            session()->flash('error', 'Student record not found for current school.');
            return;
        }

        $currentAcademicYearId = auth()->user()->school->academic_year_id;

        $isInClass = DB::table('academic_year_student_record')
            ->where('student_record_id', $student->id)
            ->where('my_class_id', $this->selectedClass->id)
            ->where('academic_year_id', $currentAcademicYearId)
            ->exists();

        if (!$isInClass) {
            session()->flash('error', 'Student is not in this class.');
            return;
        }

        DB::table('academic_year_student_record')
            ->where('student_record_id', $student->id)
            ->where('academic_year_id', $currentAcademicYearId)
            ->update(['section_id' => $this->editingStudentSection]);

        $student->update(['section_id' => $this->editingStudentSection]);
        $student->assignSubjectsAutomatically();

        session()->flash('success', 'Student section updated successfully!');

        $this->reset(['editingStudentSection', 'editingStudentSectionId']);
        $this->dispatch('close-modal', id: 'student-section-modal');
        $this->showView($this->selectedClass->id);
    }

    // ============================================
    // BULK STUDENT OPERATIONS
    // ============================================
    public function updateMultipleStudentsSection()
    {
        if (empty($this->selectedStudents) || !$this->targetSectionId) {
            session()->flash('error', 'Please select students and a target section.');
            return;
        }

        $targetSection = Section::where('id', $this->targetSectionId)
            ->where('my_class_id', $this->selectedClass->id)
            ->whereHas('myClass.classGroup', fn ($q) => $q->where('school_id', auth()->user()->school_id))
            ->first();

        if (!$targetSection) {
            session()->flash('error', 'Selected section is not valid for this class/school.');
            return;
        }

        $currentAcademicYearId = auth()->user()->school->academic_year_id;
        $updatedCount = 0;

        foreach ($this->selectedStudents as $studentRecordId) {
            $student = $this->getStudentRecordForCurrentSchool($studentRecordId);
            if (!$student) continue;

            $belongsToSelectedClass = DB::table('academic_year_student_record')
                ->where('student_record_id', $studentRecordId)
                ->where('academic_year_id', $currentAcademicYearId)
                ->where('my_class_id', $this->selectedClass->id)
                ->exists();
            if (!$belongsToSelectedClass) {
                continue;
            }

            DB::table('academic_year_student_record')
                ->where('student_record_id', $studentRecordId)
                ->where('academic_year_id', $currentAcademicYearId)
                ->update(['section_id' => $this->targetSectionId]);

            $student->update(['section_id' => $this->targetSectionId]);
            $student->assignSubjectsAutomatically();
            $updatedCount++;
        }

        session()->flash('success', "{$updatedCount} students moved to new section successfully!");
        $this->reset(['selectedStudents', 'selectAll', 'targetSectionId']);
        $this->showView($this->selectedClass->id);
    }

    public function moveStudents()
    {
        if (empty($this->selectedStudents) || !$this->targetClassId) {
            session()->flash('error', 'Please select students and target class.');
            return;
        }

        $targetClass = $this->getClassForCurrentSchool($this->targetClassId);
        $targetSectionId = null;

        if ($targetClass->lifecycleStatus() === 'alumni') {
            session()->flash('error', 'Use Graduate Students to move learners into Alumni so graduation history and certificates are recorded correctly.');

            return;
        }

        if ($targetClass->lifecycleStatus()) {
            $this->moveStudentsToLifecycleStatus($targetClass);

            return;
        }

        if ($this->targetSectionId) {
            $targetSection = Section::where('id', $this->targetSectionId)
                ->where('my_class_id', $targetClass->id)
                ->whereHas('myClass.classGroup', fn ($q) => $q->where('school_id', auth()->user()->school_id))
                ->first();

            if (!$targetSection) {
                session()->flash('error', 'Selected target section is not valid for the target class.');
                return;
            }

            $targetSectionId = $targetSection->id;
        }

        $currentAcademicYearId = auth()->user()->school->academic_year_id;
        $movedCount = 0;

        foreach ($this->selectedStudents as $studentRecordId) {
            $student = $this->getStudentRecordForCurrentSchool($studentRecordId);
            if (!$student) {
                continue;
            }

            $belongsToSelectedClass = DB::table('academic_year_student_record')
                ->where('student_record_id', $studentRecordId)
                ->where('academic_year_id', $currentAcademicYearId)
                ->where('my_class_id', $this->selectedClass->id)
                ->exists();
            if (!$belongsToSelectedClass) {
                continue;
            }

            DB::table('academic_year_student_record')
                ->where('student_record_id', $studentRecordId)
                ->where('academic_year_id', $currentAcademicYearId)
                ->update([
                    'my_class_id' => $targetClass->id,
                    'section_id' => $targetSectionId,
                ]);

            $student->update([
                'my_class_id' => $targetClass->id,
                'section_id' => $targetSectionId,
            ]);
            $movedCount++;
        }

        session()->flash('success', $movedCount . ' students moved successfully!');
        $this->reset(['selectedStudents', 'selectAll', 'targetClassId', 'targetSectionId']);
        $this->showView($this->selectedClass->id);
    }

    private function moveStudentsToLifecycleStatus(MyClass $destination): void
    {
        $academicYearId = auth()->user()->school?->academic_year_id;
        $status = $destination->lifecycleStatus();

        if (! $academicYearId || ! $status || ! in_array($status, StudentPeriodStatus::EXCLUDED_STATUSES, true)) {
            session()->flash('error', 'The selected lifecycle destination is not valid.');

            return;
        }

        $movedCount = 0;

        DB::transaction(function () use ($academicYearId, $status, $destination, &$movedCount) {
            foreach ($this->selectedStudents as $studentRecordId) {
                $student = $this->getStudentRecordForCurrentSchool($studentRecordId);

                if (! $student) {
                    continue;
                }

                $belongsToSelectedClass = DB::table('academic_year_student_record')
                    ->where('student_record_id', $studentRecordId)
                    ->where('academic_year_id', $academicYearId)
                    ->where('my_class_id', $this->selectedClass->id)
                    ->exists();

                if (! $belongsToSelectedClass) {
                    continue;
                }

                StudentPeriodStatus::query()->updateOrCreate(
                    [
                        'student_record_id' => $student->id,
                        'academic_year_id' => $academicYearId,
                    ],
                    [
                        'school_id' => auth()->user()->school_id,
                        'semester_id' => auth()->user()->school?->semester_id,
                        'status' => $status,
                        'reason' => 'Moved to '.$destination->name.' by '.auth()->user()->name,
                        'notes' => 'Original academic-year class placement was preserved.',
                        'recorded_by' => auth()->id(),
                    ]
                );

                $movedCount++;
            }
        });

        session()->flash('success', $movedCount.' student(s) marked as '.$destination->name.'. Their academic-year class history was preserved.');
        $this->reset(['selectedStudents', 'selectAll', 'targetClassId', 'targetSectionId']);
        $this->showView($this->selectedClass->id);
    }

    public function deleteSelectedStudents()
    {
        if (empty($this->selectedStudents)) {
            session()->flash('error', 'Please select students to delete.');
            return;
        }

        foreach ($this->selectedStudents as $studentRecordId) {
            $studentRecord = $this->getStudentRecordForCurrentSchool($studentRecordId);
            if ($studentRecord) {
                $belongsToSelectedClass = DB::table('academic_year_student_record')
                    ->where('student_record_id', $studentRecordId)
                    ->where('academic_year_id', auth()->user()->school->academic_year_id)
                    ->where('my_class_id', $this->selectedClass->id)
                    ->exists();

                if (!$belongsToSelectedClass) {
                    continue;
                }

                $user = $studentRecord->user;
                $studentRecord->delete();

                if ($user && $user->school_id === auth()->user()->school_id && $user->hasRole('student')) {
                    $user->delete();
                }
            }
        }

        session()->flash('success', count($this->selectedStudents) . ' students deleted successfully!');
        $this->reset(['selectedStudents', 'selectAll']);
        $this->showView($this->selectedClass->id);
    }

    // ============================================
    // SUBJECT OPERATIONS (UPDATED)
    // ============================================
    public function assignSubjects()
    {
        $this->showAddSubjects();
    }

    public function showAddSubjects()
    {
        $this->authorize('update', $this->selectedClass);
        
        // Get subjects not already in this class
        $currentSubjectIds = $this->selectedClass->subjects->pluck('id')->toArray();
        
        $this->availableSubjects = Subject::query()
            ->active()
            ->whereNotIn('id', $currentSubjectIds)
            ->with('classes')
            ->orderBy('name')
            ->get();
        
        $this->selectedSubjectIds = [];
        $this->subjectSearch = '';
        $this->showSubjectModal = true;
    }

    public function toggleSubjectSelection($subjectId)
    {
        if (in_array($subjectId, $this->selectedSubjectIds)) {
            $this->selectedSubjectIds = array_values(array_filter($this->selectedSubjectIds, fn($id) => $id != $subjectId));
        } else {
            $this->selectedSubjectIds[] = $subjectId;
        }
    }

    public function addSelectedSubjects()
    {
        $this->authorize('update', $this->selectedClass);

        if (empty($this->selectedSubjectIds)) {
            session()->flash('error', 'Please select at least one subject.');
            return;
        }

        $addedCount = 0;
        
        DB::transaction(function() use (&$addedCount) {
            foreach ($this->selectedSubjectIds as $subjectId) {
                $subject = Subject::query()->find($subjectId);
                
                if ($subject) {
                    // Add this class to the subject's classes
                    $subject->assignToClass($this->selectedClass->id);
                    $addedCount++;
                }
            }
        });

        session()->flash('success', "{$addedCount} subject(s) added to class successfully!");
        
        $this->reset(['showSubjectModal', 'selectedSubjectIds', 'subjectSearch', 'availableSubjects']);
        
        // Reload the class with fresh subjects data
        $this->selectedClass->refresh();
        $this->selectedClass->load(['classGroup', 'sections', 'subjects.teachers', 'subjects.classes']);
        
        $this->showView($this->selectedClass->id);
    }

    public function removeSubjectFromClass($subjectId)
    {
        $this->authorize('update', $this->selectedClass);
        
        $subject = Subject::query()->findOrFail($subjectId);
        
        // Remove this class from the subject
        $subject->removeFromClass($this->selectedClass->id);
        
        session()->flash('success', 'Subject removed from class successfully!');
        $this->showView($this->selectedClass->id);
    }

    public function getFilteredAvailableSubjectsProperty()
    {
        if (empty($this->subjectSearch)) {
            return $this->availableSubjects;
        }

        return $this->availableSubjects->filter(function($subject) {
            return stripos($subject->name, $this->subjectSearch) !== false || 
                   stripos($subject->short_name, $this->subjectSearch) !== false;
        });
    }

    // ============================================
    // SECTION OPERATIONS
    // ============================================
    public function showCreateSection()
    {
        $this->reset(['sectionName', 'editingSectionId']);
        $this->showSectionModal = true;
    }

    public function showEditSection($sectionId)
    {
        $section = $this->getSectionForCurrentSchool($sectionId);
        if ($section->my_class_id !== $this->selectedClass->id) {
            session()->flash('error', 'Section does not belong to selected class.');
            return;
        }

        $this->editingSectionId = $section->id;
        $this->sectionName = $section->name;
        $this->showSectionModal = true;
    }

    public function saveSection()
    {
        $this->validate([
            'sectionName' => 'required|max:255',
        ]);

        if ($this->editingSectionId) {
            $section = $this->getSectionForCurrentSchool($this->editingSectionId);
            if ($section->my_class_id !== $this->selectedClass->id) {
                session()->flash('error', 'Section does not belong to selected class.');
                return;
            }

            $section->update(['name' => $this->sectionName]);
            session()->flash('success', 'Section updated successfully!');
        } else {
            Section::create([
                'name' => $this->sectionName,
                'my_class_id' => $this->selectedClass->id,
            ]);
            session()->flash('success', 'Section created successfully!');
        }

        $this->showSectionModal = false;
        $this->showView($this->selectedClass->id);
    }

    public function deleteSection($sectionId)
    {
        $section = $this->getSectionForCurrentSchool($sectionId);
        if ($section->my_class_id !== $this->selectedClass->id) {
            session()->flash('error', 'Section does not belong to selected class.');
            return;
        }

        if ($section->studentsCount() > 0) {
            session()->flash('error', 'Cannot delete section with students.');
            return;
        }

        $section->delete();
        session()->flash('success', 'Section deleted successfully!');
        $this->showView($this->selectedClass->id);
    }

    // ============================================
    // TEACHER OPERATIONS
    // ============================================
    public function toggleTeacherModal()
    {
        $this->showTeacherModal = !$this->showTeacherModal;
        if ($this->showTeacherModal) {
            $this->loadClassTeachers();
            $this->selectedTeachers = collect($this->classTeachers)->pluck('id')->toArray();
        }
    }

    protected function loadClassTeachers()
    {
        $this->classTeachers = DB::table('class_teacher')
            ->where('class_id', $this->selectedClass->id)
            ->join('users', 'class_teacher.teacher_id', '=', 'users.id')
            ->where('users.school_id', auth()->user()->school_id)
            ->select('users.*')
            ->get()
            ->toArray();
    }

    public function updateClassTeachers()
    {
        $this->authorize('update', $this->selectedClass);

        $validTeacherIds = User::role('teacher')
            ->where('school_id', auth()->user()->school_id)
            ->whereIn('id', $this->selectedTeachers)
            ->pluck('id')
            ->toArray();

        DB::table('class_teacher')->where('class_id', $this->selectedClass->id)->delete();

        foreach ($validTeacherIds as $teacherId) {
            DB::table('class_teacher')->insert([
                'class_id' => $this->selectedClass->id,
                'teacher_id' => $teacherId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->loadClassTeachers();
        $this->showTeacherModal = false;
        session()->flash('success', 'Class teachers updated successfully!');
    }

    protected function classGroupBelongsToCurrentSchool($classGroupId): bool
    {
        if (!$classGroupId) {
            return false;
        }

        return ClassGroup::query()
            ->where('id', $classGroupId)
            ->where('school_id', auth()->user()->school_id)
            ->exists();
    }

    protected function getClassForCurrentSchool($id, array $with = []): MyClass
    {
        return MyClass::with($with)
            ->whereHas('classGroup', fn ($q) => $q->where('school_id', auth()->user()->school_id))
            ->findOrFail($id);
    }

    protected function getSectionForCurrentSchool($id): Section
    {
        return Section::whereHas('myClass.classGroup', fn ($q) => $q->where('school_id', auth()->user()->school_id))
            ->findOrFail($id);
    }

    protected function getStudentRecordForCurrentSchool($id): ?StudentRecord
    {
        return StudentRecord::whereHas('user', function ($query) {
            $query->where('school_id', auth()->user()->school_id)
                ->whereNull('deleted_at');
        })->find($id);
    }

    // ============================================
    // RENDER
    // ============================================
    public function render()
    {
        $classes = MyClass::whereHas('classGroup', fn($q) => 
                $q->where('school_id', auth()->user()->school_id)
            )
            ->instructional()
            ->with(['classGroup', 'subjects'])
            ->when($this->search, fn($q) => $q->where('name', 'like', "%{$this->search}%"))
            ->paginate(12);
    
        $classGroups = ClassGroup::query()
            ->where('school_id', auth()->user()->school_id)
            ->withCount(['classes' => fn ($query) => $query->instructional()])
            ->orderBy('name')
            ->get();
        
        $students = null;
        if ($this->view === 'view') {
            $students = $this->getStudentsForClass($this->selectedClass->id);
        }
    
        $allClasses = MyClass::whereHas('classGroup', fn($q) => 
            $q->where('school_id', auth()->user()->school_id)
        )->instructional()->orderBy('name')->get();

        $lifecycleDestinations = MyClass::query()
            ->whereHas('classGroup', fn ($query) => $query->where('school_id', auth()->user()->school_id))
            ->lifecycle()
            ->get()
            ->filter(fn (MyClass $class) => $class->lifecycleStatus() !== 'alumni')
            ->sortBy('name')
            ->values();
    
        $teachers = User::role('teacher')
            ->where('school_id', auth()->user()->school_id)
            ->get();

        $schoolId = (int) auth()->user()->school_id;
        $academicYearId = auth()->user()->school?->academic_year_id;
        $activeStudentIds = StudentRecord::activeStudentRecordIdsForSchoolAcademicYear($schoolId, $academicYearId);

        if ($academicYearId) {
            $activeStudentIds = StudentPeriodActivity::filterIncluded(
                $activeStudentIds,
                $schoolId,
                (int) $academicYearId,
                auth()->user()->school?->semester_id ? (int) auth()->user()->school->semester_id : null
            );
        }
    
        return view('livewire.classes.manage-classes', [
            'classes' => $classes,
            'classGroups' => $classGroups,
            'students' => $students,
            'allClasses' => $allClasses,
            'lifecycleDestinations' => $lifecycleDestinations,
            'teachers' => $teachers,
            'totalClasses' => MyClass::whereHas('classGroup', fn($q) => $q->where('school_id', auth()->user()->school_id))->instructional()->count(),
            'totalClassGroups' => $classGroups->count(),
            'totalStudents' => $activeStudentIds->count(),
        ])->layout('layouts.dashboard');
    }
}
