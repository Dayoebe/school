<?php

namespace App\Livewire\Students;

use App\Models\MyClass;
use App\Models\Section;
use App\Models\StudentRecord;
use App\Models\User;
use App\Services\CloudinaryImageStorage;
use App\Support\Username;
use Carbon\Carbon;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class ManageStudents extends Component
{
    use AuthorizesRequests, WithFileUploads, WithPagination;

    public $mode = 'list';

    // Filters
    public $search = '';

    public $selectedClass = '';

    public $appliedClass = '';

    public $selectedStatus = '';

    public $appliedStatus = '';

    public $selectedSection = '';

    // Sorting & Pagination
    public $sortField = 'name';

    public $sortDirection = 'asc';

    public $perPage = 15;

    // Data
    public $classes = [];

    public $sections = [];

    // Bulk actions
    public $selectedStudents = [];

    public $selectAll = false;

    public $showBulkModal = false;

    public $bulkAction = '';

    public $bulkSection = '';

    public $bulkClass = '';

    public $bulkClassSections = [];

    // Student form
    public $studentId = null;

    public $name = '';

    public $username = '';

    public $email = '';

    public $password = '';

    public $gender = '';

    public $birthday = '';

    public $phone = '';

    public $address = '';

    public $blood_group = '';

    public $religion = '';

    public $nationality = '';

    public $state = '';

    public $city = '';

    public $my_class_id = '';

    public $section_id = '';

    public $admission_number = '';

    public $admission_date = '';

    public $profile_photo = null;

    public $currentProfilePhotoUrl = null;

    public $parent_id = '';

    public $assignedParent = null;

    public bool $showParentPanel = false;

    public string $parentEntryMode = 'select';

    public string $newParentName = '';

    public string $newParentUsername = '';

    public string $newParentEmail = '';

    public string $newParentPassword = '';

    public string $newParentPasswordConfirmation = '';

    public string $newParentGender = '';

    public string $newParentPhone = '';

    protected $queryString = [
        'mode' => ['except' => 'list'],
        'search' => ['except' => ''],
        'appliedClass' => ['except' => ''],
    ];

    protected $listeners = ['refreshStudents' => '$refresh'];

    public function mount()
    {
        $this->classes = auth()->user()->school
            ->myClasses()
            ->instructional()
            ->with(['classGroup', 'sections'])
            ->orderBy('name')
            ->get();

        if ($this->mode === 'edit' && $this->studentId) {
            $this->loadStudentForEdit();
        } elseif ($this->mode === 'create') {
            $this->resetForm();
        }
    }

    public function updatedSelectedClass()
    {
        $this->sections = Section::where('my_class_id', $this->selectedClass)
            ->whereHas('myClass.classGroup', function ($query) {
                $query->where('school_id', auth()->user()->school_id);
            })
            ->orderBy('name')->get();
        $this->selectedSection = '';
    }

    public function updatedMyClassId()
    {
        $this->sections = Section::where('my_class_id', $this->my_class_id)
            ->whereHas('myClass.classGroup', function ($query) {
                $query->where('school_id', auth()->user()->school_id);
            })
            ->orderBy('name')->get();
        $this->section_id = '';
    }

    public function updatedBulkClass()
    {
        $this->bulkClassSections = Section::where('my_class_id', $this->bulkClass)
            ->whereHas('myClass.classGroup', function ($query) {
                $query->where('school_id', auth()->user()->school_id);
            })
            ->orderBy('name')->get();
        $this->bulkSection = '';
    }

    public function updatedSelectAll($value)
    {
        if ($value) {
            $this->selectedStudents = $this->getStudentsQuery()
                ->pluck('users.id')
                ->toArray();
        } else {
            $this->selectedStudents = [];
        }
    }

    public function switchMode($mode, $studentId = null)
    {
        $this->mode = $mode;
        $this->studentId = $studentId;
        $this->resetValidation();

        if ($mode === 'list') {
            $this->resetForm();

            return;
        }

        if ($mode === 'edit' && $studentId) {
            $this->loadStudentForEdit();
        } elseif ($mode === 'create') {
            $this->resetForm();
        }
    }

    public function loadStudentForEdit()
    {
        $student = User::with(['studentRecord', 'parents'])
            ->role('student')
            ->where('school_id', auth()->user()->school_id)
            ->findOrFail($this->studentId);

        $this->authorize('update', [$student, 'student']);
        $this->password = '';
        $this->assignedParent = $student->parents->first();
        $this->parent_id = $this->assignedParent?->id ?? '';
        $this->currentProfilePhotoUrl = $student->profile_photo_url;

        $this->fill([
            'name' => $student->name,
            'username' => $student->username ?? '',
            'email' => $student->email,
            'gender' => $student->gender ?? '',
            'birthday' => $student->birthday ?
                ($student->birthday instanceof Carbon ? $student->birthday->format('Y-m-d') : $student->birthday) : '',
            'phone' => $student->phone ?? '',
            'address' => $student->address ?? '',
            'blood_group' => $student->blood_group ?? '',
            'religion' => $student->religion ?? '',
            'nationality' => $student->nationality ?? '',
            'state' => $student->state ?? '',
            'city' => $student->city ?? '',
        ]);

        if ($student->studentRecord) {
            $this->my_class_id = $student->studentRecord->my_class_id;
            $this->section_id = $student->studentRecord->section_id ?? '';
            $this->admission_number = $student->studentRecord->admission_number;
            $this->admission_date = $student->studentRecord->admission_date ?
                ($student->studentRecord->admission_date instanceof Carbon ?
                    $student->studentRecord->admission_date->format('Y-m-d') :
                    $student->studentRecord->admission_date) : '';
            $this->updatedMyClassId();
        }
    }

    public function createStudent()
    {
        $this->authorize('create', [User::class, 'student']);
        $this->username = Username::normalize($this->username) ?? '';

        $validated = $this->validate([
            'name' => 'required|string|max:255',
            'username' => Username::rules(required: true),
            'email' => 'nullable|email|unique:users,email',
            'password' => 'nullable|string',
            'gender' => 'nullable|in:male,female',
            'my_class_id' => 'nullable|exists:my_classes,id',
            'section_id' => 'nullable|exists:sections,id',
            'birthday' => 'nullable|date|before:today',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:255',
            'blood_group' => 'nullable|string|max:100',
            'religion' => 'nullable|string|max:100',
            'nationality' => 'nullable|string|max:100',
            'state' => 'nullable|string|max:100',
            'city' => 'nullable|string|max:100',
            'profile_photo' => 'nullable|image|mimes:jpeg,jpg,png,webp|max:2048',
            'admission_number' => 'nullable|string|max:100|unique:student_records,admission_number',
            'admission_date' => 'nullable|date',
            'parent_id' => 'nullable|integer',
        ]);

        if ($this->parent_id && ! User::role('parent')
            ->where('school_id', auth()->user()->school_id)
            ->whereKey($this->parent_id)
            ->exists()) {
            $this->addError('parent_id', 'Select a valid parent from this school.');

            return;
        }

        if ($this->my_class_id) {
            $classExistsForSchool = MyClass::where('id', $this->my_class_id)
                ->instructional()
                ->whereHas('classGroup', function ($query) {
                    $query->where('school_id', auth()->user()->school_id);
                })
                ->exists();

            if (! $classExistsForSchool) {
                $this->addError('my_class_id', 'Selected class does not belong to your current school.');

                return;
            }
        }

        if ($this->section_id) {
            $sectionExistsForClass = Section::where('id', $this->section_id)
                ->where('my_class_id', $this->my_class_id)
                ->whereHas('myClass.classGroup', function ($query) {
                    $query->where('school_id', auth()->user()->school_id);
                })
                ->exists();

            if (! $sectionExistsForClass) {
                $this->addError('section_id', 'Selected section does not belong to your current school/class.');

                return;
            }
        }

        DB::transaction(function () {
            $userData = [
                'name' => trim($this->name),
                'username' => $this->username,
                'email' => filled($this->email) ? trim($this->email) : null,
                'password' => filled($this->password) ? bcrypt($this->password) : null,
                'requires_password_change' => blank($this->password),
                'gender' => $this->gender ?: null,
                'birthday' => $this->birthday ?: null,
                'phone' => filled($this->phone) ? trim($this->phone) : null,
                'address' => filled($this->address) ? trim($this->address) : null,
                'blood_group' => filled($this->blood_group) ? trim($this->blood_group) : null,
                'religion' => filled($this->religion) ? trim($this->religion) : null,
                'nationality' => filled($this->nationality) ? trim($this->nationality) : null,
                'state' => filled($this->state) ? trim($this->state) : null,
                'city' => filled($this->city) ? trim($this->city) : null,
                'school_id' => auth()->user()->school_id,
            ];

            if ($this->profile_photo) {
                $storage = app(CloudinaryImageStorage::class);
                $userData['profile_photo_path'] = $storage->upload(
                    $this->profile_photo,
                    $storage->folder('profile-photos', auth()->user()->school_id)
                );
            }

            $user = User::create($userData);

            $user->assignRole('student');

            $studentRecord = $user->studentRecord()->create([
                'my_class_id' => $this->my_class_id ?: null,
                'section_id' => $this->section_id ?: null,
                'admission_number' => filled($this->admission_number) ? trim($this->admission_number) : null,
                'admission_date' => $this->admission_date ?: null,
            ]);

            $currentAcademicYear = auth()->user()->school->academicYear;
            if ($currentAcademicYear && $this->my_class_id) {
                $studentRecord->academicYears()->syncWithoutDetaching([
                    $currentAcademicYear->id => [
                        'my_class_id' => $this->my_class_id,
                        'section_id' => $this->section_id ?: null,
                    ],
                ]);
            }

            if ($this->parent_id) {
                DB::table('parent_records')->insert([
                    'user_id' => (int) $this->parent_id,
                    'student_id' => $user->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });

        session()->flash('success', 'Student created successfully');
        $this->switchMode('list');
        $this->dispatch('refreshStudents');
    }

    public function toggleParentPanel(): void
    {
        $this->showParentPanel = ! $this->showParentPanel;
        $this->resetValidation([
            'parent_id', 'newParentName', 'newParentUsername', 'newParentEmail', 'newParentPassword',
            'newParentPasswordConfirmation', 'newParentGender', 'newParentPhone',
        ]);
    }

    public function createInlineParent(): void
    {
        abort_unless(auth()->user()->can('create parent'), 403);
        $this->newParentUsername = Username::normalize($this->newParentUsername) ?? '';

        $validated = $this->validate([
            'newParentName' => ['required', 'string', 'max:255'],
            'newParentUsername' => Username::rules(),
            'newParentEmail' => ['required', 'email', 'max:255', 'unique:users,email'],
            'newParentPassword' => ['required', 'string', 'min:8', 'same:newParentPasswordConfirmation'],
            'newParentPasswordConfirmation' => ['required', 'string', 'min:8'],
            'newParentGender' => ['required', 'in:male,female'],
            'newParentPhone' => ['nullable', 'string', 'max:20'],
        ], [
            'newParentPassword.same' => 'The parent password confirmation does not match.',
        ]);

        $parent = DB::transaction(function () use ($validated): User {
            $parent = User::create([
                'name' => trim($validated['newParentName']),
                'username' => $validated['newParentUsername'],
                'email' => strtolower(trim($validated['newParentEmail'])),
                'password' => bcrypt($validated['newParentPassword']),
                'gender' => $validated['newParentGender'],
                'phone' => trim((string) ($validated['newParentPhone'] ?? '')) ?: null,
                'school_id' => auth()->user()->school_id,
            ]);
            $parent->assignRole('parent');

            return $parent;
        });

        $this->parent_id = (string) $parent->id;
        $this->parentEntryMode = 'select';
        $this->reset([
            'newParentName', 'newParentUsername', 'newParentEmail', 'newParentPassword',
            'newParentPasswordConfirmation', 'newParentGender', 'newParentPhone',
        ]);
        session()->flash('parent_created', 'Parent account created and selected for this student.');
    }

    public function updateStudent()
    {
        $student = User::role('student')
            ->where('school_id', auth()->user()->school_id)
            ->findOrFail($this->studentId);

        $this->authorize('update', [$student, 'student']);
        $this->username = Username::normalize($this->username) ?? '';

        $this->validate([
            'name' => 'required|string|max:255',
            'username' => Username::rules((int) $this->studentId, required: true),
            'email' => 'nullable|email|unique:users,email,'.$this->studentId,
            'password' => 'nullable|string',
            'my_class_id' => 'nullable|exists:my_classes,id',
            'section_id' => 'nullable|exists:sections,id',
            'gender' => 'nullable|in:male,female',
            'birthday' => 'nullable|date|before:today',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:255',
            'blood_group' => 'nullable|string|max:100',
            'religion' => 'nullable|string|max:100',
            'nationality' => 'nullable|string|max:100',
            'state' => 'nullable|string|max:100',
            'city' => 'nullable|string|max:100',
            'admission_date' => 'nullable|date',
            'parent_id' => 'nullable|integer',
            'profile_photo' => 'nullable|image|mimes:jpeg,jpg,png,webp|max:2048',
        ]);

        $existingParent = $student->parents()->first();

        if ($existingParent && (int) $this->parent_id !== $existingParent->id) {
            $this->addError('parent_id', 'This student is already linked to '.$existingParent->name.'. The parent relationship cannot be reassigned.');

            return;
        }

        if (! $existingParent && $this->parent_id) {
            $parentExists = User::role('parent')
                ->where('school_id', auth()->user()->school_id)
                ->whereKey($this->parent_id)
                ->exists();

            if (! $parentExists) {
                $this->addError('parent_id', 'Select a valid parent from this school.');

                return;
            }
        }

        if ($this->my_class_id) {
            $classExistsForSchool = MyClass::where('id', $this->my_class_id)
                ->instructional()
                ->whereHas('classGroup', function ($query) {
                    $query->where('school_id', auth()->user()->school_id);
                })
                ->exists();

            if (! $classExistsForSchool) {
                $this->addError('my_class_id', 'Selected class does not belong to your current school.');

                return;
            }
        }

        if ($this->section_id) {
            $sectionExistsForClass = Section::where('id', $this->section_id)
                ->where('my_class_id', $this->my_class_id)
                ->whereHas('myClass.classGroup', function ($query) {
                    $query->where('school_id', auth()->user()->school_id);
                })
                ->exists();

            if (! $sectionExistsForClass) {
                $this->addError('section_id', 'Selected section does not belong to your current school/class.');

                return;
            }
        }

        DB::transaction(function () use ($student) {
            $studentData = [
                'name' => trim($this->name),
                'username' => $this->username,
                'email' => filled($this->email) ? trim($this->email) : null,
                'email_is_placeholder' => filled($this->email) && str_ends_with(strtolower(trim($this->email)), '.admission.local'),
                'gender' => $this->gender ?: null,
                'birthday' => $this->birthday ?: null,
                'phone' => filled($this->phone) ? trim($this->phone) : null,
                'address' => filled($this->address) ? trim($this->address) : null,
                'blood_group' => filled($this->blood_group) ? trim($this->blood_group) : null,
                'religion' => filled($this->religion) ? trim($this->religion) : null,
                'nationality' => filled($this->nationality) ? trim($this->nationality) : null,
                'state' => filled($this->state) ? trim($this->state) : null,
                'city' => filled($this->city) ? trim($this->city) : null,
            ];

            if (filled($this->password)) {
                $studentData['password'] = trim($this->password);
                $studentData['requires_password_change'] = false;
            }

            if ($this->profile_photo) {
                $storage = app(CloudinaryImageStorage::class);
                $studentData['profile_photo_path'] = $storage->upload(
                    $this->profile_photo,
                    $storage->folder('profile-photos', auth()->user()->school_id)
                );
            }

            $student->update($studentData);

            if (! $student->parents()->exists() && $this->parent_id) {
                DB::table('parent_records')->insert([
                    'user_id' => (int) $this->parent_id,
                    'student_id' => $student->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            if ($student->studentRecord) {
                $student->studentRecord->update([
                    'my_class_id' => $this->my_class_id ?: null,
                    'section_id' => $this->section_id ?: null,
                    'admission_date' => $this->admission_date ?: null,
                ]);

                $currentAcademicYear = auth()->user()->school->academicYear;
                if ($currentAcademicYear) {
                    DB::table('academic_year_student_record')
                        ->where('student_record_id', $student->studentRecord->id)
                        ->where('academic_year_id', $currentAcademicYear->id)
                        ->delete();

                    if ($this->my_class_id) {
                        DB::table('academic_year_student_record')->insert([
                            'student_record_id' => $student->studentRecord->id,
                            'academic_year_id' => $currentAcademicYear->id,
                            'my_class_id' => $this->my_class_id,
                            'section_id' => $this->section_id ?: null,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }
                }
            }
        });

        session()->flash('success', 'Student updated successfully');
        $this->switchMode('list');
    }

    public function deleteStudent($studentId)
    {
        $student = User::role('student')
            ->where('school_id', auth()->user()->school_id)
            ->findOrFail($studentId);

        $this->authorize('delete', [$student, 'student']);

        DB::transaction(function () use ($student) {
            if ($student->studentRecord) {
                $student->studentRecord->delete();
            }
            $student->delete();
        });

        session()->flash('success', 'Student deleted successfully');
    }

    public function toggleStatus($studentId)
    {
        abort_unless(auth()->user()->can('update student'), 403);

        $student = User::role('student')
            ->where('school_id', auth()->user()->school_id)
            ->findOrFail($studentId);

        $student->update(['locked' => ! $student->locked]);

        session()->flash(
            'success',
            $student->locked
                ? "{$student->name} is now inactive and cannot sign in."
                : "{$student->name} is now active and can sign in."
        );
    }

    public function applyFilters()
    {
        $this->appliedClass = $this->selectedClass;
        $this->appliedStatus = $this->selectedStatus;
        $this->resetPage();
    }

    public function clearFilters()
    {
        $this->reset(['search', 'selectedClass', 'appliedClass', 'selectedStatus', 'appliedStatus', 'selectedSection', 'sections']);
        $this->resetPage();
    }

    public function sortBy($field)
    {
        if (! in_array($field, ['name', 'email', 'admission_number', 'locked'], true)) {
            return;
        }

        if ($this->sortField === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortField = $field;
            $this->sortDirection = 'asc';
        }
    }

    public function openBulkModal($action)
    {
        if (empty($this->selectedStudents)) {
            session()->flash('error', 'Please select at least one student');

            return;
        }

        $this->bulkAction = $action;
        $this->showBulkModal = true;
    }

    public function executeBulkAction()
    {
        if (empty($this->selectedStudents)) {
            session()->flash('error', 'No students selected');

            return;
        }

        DB::transaction(function () {
            if ($this->bulkAction === 'assign_section') {
                $this->bulkAssignSection();
            } elseif ($this->bulkAction === 'move_class') {
                $this->bulkMoveClass();
            }
        });

        $this->closeBulkModal();
        $this->reset(['selectedStudents', 'selectAll']);
    }

    protected function bulkAssignSection()
    {
        $currentAcademicYear = auth()->user()->school->academic_year_id;

        if (! $currentAcademicYear) {
            session()->flash('error', 'No active academic year is set.');

            return;
        }

        $studentRecords = StudentRecord::query()
            ->whereIn('user_id', $this->selectedStudents)
            ->whereHas('user', function ($query) {
                $query->where('school_id', auth()->user()->school_id)
                    ->whereNull('deleted_at');
            })
            ->get();

        $updatedCount = 0;

        foreach ($studentRecords as $studentRecord) {
            DB::table('academic_year_student_record')->updateOrInsert(
                [
                    'student_record_id' => $studentRecord->id,
                    'academic_year_id' => $currentAcademicYear,
                ],
                [
                    'my_class_id' => $studentRecord->my_class_id,
                    'section_id' => $this->bulkSection ?: null,
                    'updated_at' => now(),
                ]
            );

            $studentRecord->update([
                'section_id' => $this->bulkSection ?: null,
            ]);

            $updatedCount++;
        }

        session()->flash('success', $updatedCount.' students assigned to section');
    }

    protected function bulkMoveClass()
    {
        $currentAcademicYear = auth()->user()->school->academic_year_id;

        if (! $currentAcademicYear) {
            session()->flash('error', 'No active academic year is set.');

            return;
        }

        $targetClass = MyClass::query()
            ->where('id', $this->bulkClass)
            ->instructional()
            ->whereHas('classGroup', function ($query) {
                $query->where('school_id', auth()->user()->school_id);
            })
            ->first();

        if (! $targetClass) {
            session()->flash('error', 'Selected class does not belong to your current school.');

            return;
        }

        if ($this->bulkSection) {
            $targetSection = Section::query()
                ->where('id', $this->bulkSection)
                ->where('my_class_id', $targetClass->id)
                ->whereHas('myClass.classGroup', function ($query) {
                    $query->where('school_id', auth()->user()->school_id);
                })
                ->first();

            if (! $targetSection) {
                session()->flash('error', 'Selected section does not belong to the selected class.');

                return;
            }
        }

        $studentRecords = StudentRecord::query()
            ->whereIn('user_id', $this->selectedStudents)
            ->whereHas('user', function ($query) {
                $query->where('school_id', auth()->user()->school_id)
                    ->whereNull('deleted_at');
            })
            ->get();

        $updatedCount = 0;

        foreach ($studentRecords as $studentRecord) {
            DB::table('academic_year_student_record')->updateOrInsert(
                [
                    'student_record_id' => $studentRecord->id,
                    'academic_year_id' => $currentAcademicYear,
                ],
                [
                    'my_class_id' => $targetClass->id,
                    'section_id' => $this->bulkSection ?: null,
                    'updated_at' => now(),
                ]
            );

            $studentRecord->update([
                'my_class_id' => $targetClass->id,
                'section_id' => $this->bulkSection ?: null,
            ]);

            $updatedCount++;
        }

        session()->flash('success', $updatedCount.' students moved to new class');
    }

    public function closeBulkModal()
    {
        $this->showBulkModal = false;
        $this->reset(['bulkAction', 'bulkSection', 'bulkClass', 'bulkClassSections']);
    }

    public function resetForm()
    {
        $this->reset([
            'studentId', 'name', 'username', 'email', 'password', 'gender', 'birthday',
            'phone', 'address', 'blood_group', 'religion', 'nationality',
            'state', 'city', 'my_class_id', 'section_id', 'admission_number', 'admission_date',
            'profile_photo', 'currentProfilePhotoUrl',
            'parent_id', 'assignedParent',
            'showParentPanel', 'parentEntryMode', 'newParentName', 'newParentUsername', 'newParentEmail',
            'newParentPassword', 'newParentPasswordConfirmation', 'newParentGender', 'newParentPhone',
        ]);

        $this->parentEntryMode = 'select';
    }

    protected function getStudentsQuery()
    {
        $schoolId = auth()->user()->school_id;
        $currentAcademicYearId = auth()->user()->school->academic_year_id;

        $query = User::role('student')
            ->select('users.*')
            ->join('student_records', 'student_records.user_id', '=', 'users.id')
            ->where('users.school_id', $schoolId);

        if ($currentAcademicYearId) {
            $pivotData = DB::table('academic_year_student_record')
                ->where('academic_year_id', $currentAcademicYearId)
                ->when($this->appliedClass, fn ($q) => $q->where('my_class_id', $this->appliedClass))
                ->when($this->selectedSection, fn ($q) => $q->where('section_id', $this->selectedSection))
                ->select('student_record_id')
                ->get();

            $studentRecordIds = $pivotData->pluck('student_record_id')->filter()->values();

            $fallbackStudentRecordIds = DB::table('student_records')
                ->join('users', 'users.id', '=', 'student_records.user_id')
                ->where('users.school_id', $schoolId)
                ->whereNull('users.deleted_at')
                ->where('student_records.is_graduated', false)
                ->whereNotExists(function ($query) use ($currentAcademicYearId) {
                    $query->selectRaw('1')
                        ->from('academic_year_student_record as current_year_placement')
                        ->whereColumn('current_year_placement.student_record_id', 'student_records.id')
                        ->where('current_year_placement.academic_year_id', $currentAcademicYearId);
                })
                ->when($this->appliedClass, fn ($q) => $q->where('student_records.my_class_id', $this->appliedClass))
                ->when($this->selectedSection, fn ($q) => $q->where('student_records.section_id', $this->selectedSection))
                ->pluck('student_records.id')
                ->filter()
                ->values();

            $studentRecordIds = $studentRecordIds
                ->merge($fallbackStudentRecordIds)
                ->unique()
                ->values();

            if ($studentRecordIds->isEmpty()) {
                $query->whereRaw('1 = 0');
            } else {
                $query->whereIn('student_records.id', $studentRecordIds);
            }
        } else {
            $query->when($this->appliedClass, fn ($q) => $q->where('student_records.my_class_id', $this->appliedClass))
                ->when($this->selectedSection, fn ($q) => $q->where('student_records.section_id', $this->selectedSection));
        }

        $sortColumns = [
            'name' => 'users.name',
            'email' => 'users.email',
            'admission_number' => 'student_records.admission_number',
            'locked' => 'users.locked',
        ];

        return $query
            ->when($this->search, function ($q) {
                $q->where(function ($query) {
                    $query->where('users.name', 'like', '%'.$this->search.'%')
                        ->orWhere('users.username', 'like', '%'.$this->search.'%')
                        ->orWhere('users.email', 'like', '%'.$this->search.'%')
                        ->orWhere('student_records.admission_number', 'like', '%'.$this->search.'%');
                });
            })
            ->when($this->appliedStatus !== '', fn ($q) => $q->where('users.locked', $this->appliedStatus))
            ->orderBy($sortColumns[$this->sortField] ?? 'users.name', $this->sortDirection)
            ->orderBy('users.name');
    }

    public function render()
    {
        $students = collect();

        if ($this->mode === 'list') {
            $students = $this->getStudentsQuery()
                ->with('studentRecord')
                ->paginate($this->perPage);

            $currentAcademicYearId = auth()->user()->school->academic_year_id;

            if ($currentAcademicYearId) {
                $pivotData = DB::table('academic_year_student_record')
                    ->where('academic_year_id', $currentAcademicYearId)
                    ->whereIn('student_record_id', $students->pluck('studentRecord.id')->filter())
                    ->get()
                    ->keyBy('student_record_id');

                $classIds = $pivotData->pluck('my_class_id')->unique();
                $sectionIds = $pivotData->pluck('section_id')->filter()->unique();

                $classes = MyClass::whereIn('id', $classIds)->get()->keyBy('id');
                $sections = Section::whereIn('id', $sectionIds)->get()->keyBy('id');

                $students->getCollection()->transform(function ($student) use ($pivotData, $classes, $sections) {
                    // Initialize properties to avoid null errors
                    if (! $student->studentRecord) {
                        $student->studentRecord = (object) [
                            'current_year_class' => null,
                            'current_year_section' => null,
                            'admission_number' => 'N/A',
                        ];

                        return $student;
                    }

                    if (isset($pivotData[$student->studentRecord->id])) {
                        $pivot = $pivotData[$student->studentRecord->id];
                        $student->studentRecord->current_year_class = $classes->get($pivot->my_class_id);
                        $student->studentRecord->current_year_section = $pivot->section_id
                            ? $sections->get($pivot->section_id)
                            : null;
                    } else {
                        // Fall back to the base student record when the current-year pivot is missing.
                        $student->studentRecord->current_year_class = $student->studentRecord->myClass;
                        $student->studentRecord->current_year_section = $student->studentRecord->section;
                    }

                    return $student;
                });
            } else {
                // No current academic year set
                $students->getCollection()->transform(function ($student) {
                    if (! $student->studentRecord) {
                        $student->studentRecord = (object) [
                            'current_year_class' => null,
                            'current_year_section' => null,
                            'admission_number' => 'N/A',
                        ];
                    } else {
                        $student->studentRecord->current_year_class = null;
                        $student->studentRecord->current_year_section = null;
                    }

                    return $student;
                });
            }
        }

        $availableParents = in_array($this->mode, ['create', 'edit'], true)
            ? User::role('parent')
                ->where('school_id', auth()->user()->school_id)
                ->orderBy('name')
                ->get(['id', 'name', 'email', 'phone'])
            : collect();

        return view('livewire.students.manage-students', compact('students', 'availableParents'))
            ->layout('layouts.dashboard', [
                'breadcrumbs' => [
                    ['href' => route('dashboard'), 'text' => 'Dashboard'],
                    ['href' => route('students.index'), 'text' => 'Students', 'active' => true],
                ],
            ])
            ->title('Manage Students');
    }
}
