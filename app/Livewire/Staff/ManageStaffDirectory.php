<?php

namespace App\Livewire\Staff;

use App\Models\StaffDepartment;
use App\Models\StaffProfile;
use App\Models\User;
use App\Services\CloudinaryImageStorage;
use App\Support\Username;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class ManageStaffDirectory extends Component
{
    use WithFileUploads, WithPagination;

    public string $search = '';

    public bool $showForm = false;

    public ?int $profileId = null;

    public ?int $userId = null;

    public string $name = '';

    public string $username = '';

    public string $email = '';

    public string $password = '';

    public $profile_photo = null;

    public ?string $currentProfilePhotoUrl = null;

    public string $departmentId = '';

    public string $jobTitle = '';

    public string $bio = '';

    public string $qualifications = '';

    public string $responsibilities = '';

    public string $joinedOn = '';

    public bool $isPublic = true;

    public int $displayOrder = 0;

    public string $newDepartmentName = '';

    public string $newDepartmentCategory = 'other';

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('manage staff directory'), 403);

        StaffDepartment::ensureDefaultsForSchool((int) auth()->user()->school_id);
    }

    public function edit(int $id): void
    {
        $this->resetValidation();

        $user = $this->staffQuery()
            ->with('staffProfile')
            ->findOrFail($id);
        $profile = $user->staffProfile;

        $this->userId = $user->id;
        $this->profileId = $profile?->id;
        $this->name = $user->name;
        $this->profile_photo = null;
        $this->currentProfilePhotoUrl = $user->profile_photo_url;
        $this->username = (string) $user->username;
        $this->email = $user->email;
        $this->departmentId = (string) $profile?->staff_department_id;
        $this->jobTitle = $profile?->job_title ?? 'Teacher';
        $this->bio = (string) $profile?->bio;
        $this->qualifications = (string) $profile?->qualifications;
        $this->responsibilities = (string) $profile?->responsibilities;
        $this->joinedOn = $profile?->joined_on?->format('Y-m-d') ?? '';
        $this->isPublic = $profile?->is_public ?? false;
        $this->displayOrder = $profile?->display_order ?? 0;
        $this->password = '';
        $this->showForm = true;
    }

    public function create(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function save(): void
    {
        $schoolId = auth()->user()->school_id;
        $this->username = Username::normalize($this->username) ?? '';
        $this->validate(['name' => 'required|string|max:255', 'username' => Username::rules($this->userId), 'email' => ['required', 'email', Rule::unique('users')->ignore($this->userId)],
            'password' => [$this->userId ? 'nullable' : 'required', 'string'], 'departmentId' => ['nullable', Rule::exists('staff_departments', 'id')->where('school_id', $schoolId)],
            'jobTitle' => 'required|string|max:100', 'bio' => 'nullable|string|max:5000', 'qualifications' => 'nullable|string|max:3000',
            'responsibilities' => 'nullable|string|max:3000', 'joinedOn' => 'nullable|date', 'displayOrder' => 'integer|min:0',
            'profile_photo' => 'nullable|image|mimes:jpeg,jpg,png,webp|max:2048']);

        $profilePhotoPath = null;
        if ($this->profile_photo) {
            $profilePhotoPath = app(CloudinaryImageStorage::class)->upload(
                $this->profile_photo,
                CloudinaryImageStorage::STAFF_FOLDER
            );
        }

        DB::transaction(function () use ($schoolId, $profilePhotoPath): void {
            if ($this->userId) {
                $user = $this->staffQuery()->findOrFail($this->userId);
                $data = ['name' => $this->name, 'username' => $this->username, 'email' => $this->email];
                if ($this->password !== '') {
                    $data['password'] = $this->password;
                }
                if ($profilePhotoPath) {
                    $data['profile_photo_path'] = $profilePhotoPath;
                }
                $user->update($data);
                $profile = $user->staffProfile ?? new StaffProfile(['school_id' => $schoolId, 'user_id' => $user->id]);
            } else {
                $userData = ['name' => $this->name, 'username' => $this->username, 'email' => $this->email, 'password' => $this->password, 'school_id' => $schoolId];
                if ($profilePhotoPath) {
                    $userData['profile_photo_path'] = $profilePhotoPath;
                }
                $user = User::create($userData);
                $user->assignRole('user');
                $profile = new StaffProfile(['school_id' => $schoolId, 'user_id' => $user->id]);
            }
            $profile->fill(['staff_department_id' => $this->departmentId ?: null, 'job_title' => $this->jobTitle, 'bio' => $this->bio ?: null,
                'qualifications' => $this->qualifications ?: null, 'responsibilities' => $this->responsibilities ?: null,
                'joined_on' => $this->joinedOn ?: null, 'is_public' => $this->isPublic, 'display_order' => $this->displayOrder])->save();
        });
        $this->resetForm();
        session()->flash('success', 'Staff profile saved successfully.');
    }

    public function addDepartment(): void
    {
        $this->validate(['newDepartmentName' => 'required|string|max:100', 'newDepartmentCategory' => 'required|string|max:40']);
        StaffDepartment::firstOrCreate(['school_id' => auth()->user()->school_id, 'name' => trim($this->newDepartmentName)], ['category' => $this->newDepartmentCategory, 'is_active' => true]);
        $this->reset(['newDepartmentName']);
        session()->flash('success', 'Department added.');
    }

    public function resetForm(): void
    {
        $this->reset(['showForm', 'profileId', 'userId', 'name', 'username', 'email', 'password', 'profile_photo', 'currentProfilePhotoUrl', 'departmentId', 'jobTitle', 'bio', 'qualifications', 'responsibilities', 'joinedOn', 'displayOrder']);
        $this->isPublic = true;
        $this->resetValidation();
    }

    public function render()
    {
        $staff = $this->staffQuery()
            ->with(['staffProfile.department', 'roles'])
            ->when($this->search, fn ($query) => $query->where(function ($inner): void {
                $term = '%'.$this->search.'%';
                $inner->where('name', 'like', $term)
                    ->orWhere('username', 'like', $term)
                    ->orWhere('email', 'like', $term)
                    ->orWhereHas('staffProfile', fn ($profile) => $profile
                        ->where('job_title', 'like', $term)
                        ->orWhereHas('department', fn ($department) => $department->where('name', 'like', $term)));
            }))
            ->orderBy('name')
            ->paginate(15);
        $departments = StaffDepartment::where('school_id', auth()->user()->school_id)->orderBy('display_order')->get();

        return view('livewire.staff.manage-staff-directory', compact('staff', 'departments'))
            ->layout('layouts.dashboard', [
                'description' => 'Manage staff accounts, departments, biographies, and public team profiles.',
                'icon' => 'fas fa-users-gear',
                'breadcrumbs' => [
                    ['href' => route('dashboard'), 'text' => 'Dashboard'],
                    ['href' => route('staff.index'), 'text' => 'Staff', 'active' => true],
                ],
            ])
            ->title('Staff');
    }

    private function staffQuery()
    {
        return User::query()
            ->where('school_id', auth()->user()->school_id)
            ->where(fn ($query) => $query
                ->whereHas('roles', fn ($role) => $role->where('name', 'teacher'))
                ->orWhereHas('staffProfile'));
    }
}
