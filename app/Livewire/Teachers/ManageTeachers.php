<?php

namespace App\Livewire\Teachers;

use App\Models\StaffDepartment;
use App\Models\User;
use App\Services\CloudinaryImageStorage;
use App\Support\Username;
use Carbon\Carbon;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class ManageTeachers extends Component
{
    use AuthorizesRequests, WithFileUploads, WithPagination;

    public $mode = 'list';

    // Filters
    public $search = '';

    public $selectedStatus = '';

    // Sorting & Pagination
    public $sortField = 'name';

    public $sortDirection = 'asc';

    public $perPage = 15;

    // Teacher form
    public $teacherId = null;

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

    public $profile_photo = null;

    public ?string $currentProfilePhotoUrl = null;

    protected $queryString = [
        'mode' => ['except' => 'list'],
        'search' => ['except' => ''],
    ];

    public function mount()
    {
        if ($this->mode === 'edit' && $this->teacherId) {
            $this->loadTeacherForEdit();
        } elseif ($this->mode === 'create') {
            $this->resetForm();
        }
    }

    public function switchMode($mode, $teacherId = null)
    {
        $this->mode = $mode;
        $this->teacherId = $teacherId;
        $this->resetValidation();

        if ($mode === 'edit' && $teacherId) {
            $this->loadTeacherForEdit();
        } elseif ($mode === 'create') {
            $this->resetForm();
        }
    }

    public function loadTeacherForEdit()
    {
        $teacher = User::role('teacher')
            ->where('school_id', auth()->user()->school_id)
            ->findOrFail($this->teacherId);

        $this->authorize('update', [$teacher, 'teacher']);
        $this->password = '';
        $this->profile_photo = null;
        $this->currentProfilePhotoUrl = $teacher->profile_photo_url;

        $this->fill([
            'name' => $teacher->name,
            'username' => $teacher->username ?? '',
            'email' => $teacher->email,
            'gender' => $teacher->gender ?? '',
            'birthday' => $teacher->birthday ?
                ($teacher->birthday instanceof Carbon ? $teacher->birthday->format('Y-m-d') : $teacher->birthday) : '',
            'phone' => $teacher->phone ?? '',
            'address' => $teacher->address ?? '',
            'blood_group' => $teacher->blood_group ?? '',
            'religion' => $teacher->religion ?? '',
            'nationality' => $teacher->nationality ?? '',
            'state' => $teacher->state ?? '',
            'city' => $teacher->city ?? '',
        ]);
    }

    public function createTeacher()
    {
        $this->authorize('create', [User::class, 'teacher']);
        $this->username = Username::normalize($this->username) ?? '';

        $this->validate([
            'name' => 'required|string|max:255',
            'username' => Username::rules(required: true),
            'email' => 'nullable|email|unique:users,email',
            'password' => 'nullable|string',
            'gender' => 'nullable|in:male,female',
            'birthday' => 'nullable|date|before:today',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:255',
            'blood_group' => 'nullable|string|max:100',
            'religion' => 'nullable|string|max:100',
            'nationality' => 'nullable|string|max:100',
            'state' => 'nullable|string|max:100',
            'city' => 'nullable|string|max:100',
            'profile_photo' => 'nullable|image|mimes:jpeg,jpg,png,webp|max:2048',
        ]);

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
                $userData['profile_photo_path'] = app(CloudinaryImageStorage::class)->upload(
                    $this->profile_photo,
                    CloudinaryImageStorage::STAFF_FOLDER
                );
            }

            $user = User::create($userData);

            $user->assignRole('teacher');
            StaffDepartment::ensureDefaultsForSchool((int) $user->school_id);
            $departmentId = StaffDepartment::query()->where('school_id', $user->school_id)->where('category', 'teachers')->value('id');
            $user->staffProfile()->create(['school_id' => $user->school_id, 'staff_department_id' => $departmentId, 'job_title' => 'Teacher', 'is_public' => true]);
        });

        session()->flash('success', 'Teacher created successfully');
        $this->switchMode('list');
    }

    public function updateTeacher()
    {
        $teacher = User::role('teacher')
            ->where('school_id', auth()->user()->school_id)
            ->findOrFail($this->teacherId);

        $this->authorize('update', [$teacher, 'teacher']);
        $this->username = Username::normalize($this->username) ?? '';

        $this->validate([
            'name' => 'required|string|max:255',
            'username' => Username::rules((int) $this->teacherId, required: true),
            'email' => 'nullable|email|unique:users,email,'.$this->teacherId,
            'password' => 'nullable|string',
            'gender' => 'nullable|in:male,female',
            'birthday' => 'nullable|date|before:today',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:255',
            'blood_group' => 'nullable|string|max:100',
            'religion' => 'nullable|string|max:100',
            'nationality' => 'nullable|string|max:100',
            'state' => 'nullable|string|max:100',
            'city' => 'nullable|string|max:100',
            'profile_photo' => 'nullable|image|mimes:jpeg,jpg,png,webp|max:2048',
        ]);

        DB::transaction(function () use ($teacher) {
            $teacherData = [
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

            if ($this->profile_photo) {
                $teacherData['profile_photo_path'] = app(CloudinaryImageStorage::class)->upload(
                    $this->profile_photo,
                    CloudinaryImageStorage::STAFF_FOLDER
                );
            }

            $teacher->update($teacherData);

            if ($this->password) {
                $teacher->update([
                    'password' => bcrypt($this->password),
                    'requires_password_change' => false,
                ]);
            }
        });

        session()->flash('success', 'Teacher updated successfully');
        $this->switchMode('list');
    }

    public function deleteTeacher($teacherId)
    {
        $teacher = User::role('teacher')
            ->where('school_id', auth()->user()->school_id)
            ->findOrFail($teacherId);

        $this->authorize('delete', [$teacher, 'teacher']);

        DB::transaction(function () use ($teacher) {
            $teacher->subjects()->detach();
            $teacher->delete();
        });

        session()->flash('success', 'Teacher deleted successfully');
    }

    public function clearFilters()
    {
        $this->reset(['search', 'selectedStatus']);
        $this->resetPage();
    }

    public function sortBy($field)
    {
        if ($this->sortField === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortField = $field;
            $this->sortDirection = 'asc';
        }
    }

    public function resetForm()
    {
        $this->reset([
            'teacherId', 'name', 'username', 'email', 'password', 'gender', 'birthday',
            'phone', 'address', 'blood_group', 'religion', 'nationality',
            'state', 'city', 'profile_photo', 'currentProfilePhotoUrl',
        ]);
    }

    protected function getTeachersQuery()
    {
        return User::role('teacher')
            ->where('school_id', auth()->user()->school_id)
            ->when($this->search, function ($q) {
                $q->where(function ($query) {
                    $query->where('name', 'like', '%'.$this->search.'%')
                        ->orWhere('username', 'like', '%'.$this->search.'%')
                        ->orWhere('email', 'like', '%'.$this->search.'%')
                        ->orWhere('phone', 'like', '%'.$this->search.'%');
                });
            })
            ->when($this->selectedStatus !== '', fn ($q) => $q->where('locked', $this->selectedStatus))
            ->orderBy($this->sortField, $this->sortDirection);
    }

    public function render()
    {
        $teachers = collect();

        if ($this->mode === 'list') {
            $teachers = $this->getTeachersQuery()
                ->withCount('subjects')
                ->paginate($this->perPage);
        }

        return view('livewire.teachers.manage-teachers', compact('teachers'))
            ->layout('layouts.dashboard', [
                'breadcrumbs' => [
                    ['href' => route('dashboard'), 'text' => 'Dashboard'],
                    ['href' => route('teachers.index'), 'text' => 'Teachers', 'active' => true],
                ],
            ])
            ->title('Manage Teachers');
    }
}
