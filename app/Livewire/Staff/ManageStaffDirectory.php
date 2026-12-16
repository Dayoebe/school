<?php

namespace App\Livewire\Staff;

use App\Models\StaffDepartment;
use App\Models\StaffProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithPagination;

class ManageStaffDirectory extends Component
{
    use WithPagination;

    private const STAFF_ROLES = ['teacher', 'principal', 'admin', 'super-admin', 'super_admin'];

    public string $search = '';

    public bool $showProfileForm = false;

    public ?int $profileId = null;

    public string $userId = '';

    public string $departmentId = '';

    public string $jobTitle = '';

    public string $bio = '';

    public string $qualifications = '';

    public string $responsibilities = '';

    public string $joinedOn = '';

    public bool $isPublic = false;

    public int $displayOrder = 0;

    public ?int $departmentEditId = null;

    public string $departmentName = '';

    public string $departmentCategory = 'other';

    public string $departmentDescription = '';

    public int $departmentDisplayOrder = 0;

    public bool $departmentIsActive = true;

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('manage staff directory'), 403);
        abort_if($this->schoolId() === null, 403, 'Select a school before managing its staff directory.');
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function openProfileForm(): void
    {
        $this->resetProfileForm();
        $this->showProfileForm = true;
    }

    public function editProfile(int $profileId): void
    {
        $profile = $this->profilesQuery()->findOrFail($profileId);

        $this->profileId = $profile->id;
        $this->userId = (string) $profile->user_id;
        $this->departmentId = (string) $profile->staff_department_id;
        $this->jobTitle = $profile->job_title;
        $this->bio = (string) $profile->bio;
        $this->qualifications = (string) $profile->qualifications;
        $this->responsibilities = (string) $profile->responsibilities;
        $this->joinedOn = $profile->joined_on?->format('Y-m-d') ?? '';
        $this->isPublic = $profile->is_public;
        $this->displayOrder = $profile->display_order;
        $this->showProfileForm = true;
    }

    public function saveProfile(): void
    {
        $schoolId = $this->schoolId();
        abort_if($schoolId === null, 403);

        $validated = $this->validate([
            'userId' => ['required', 'integer'],
            'departmentId' => ['required', 'integer', Rule::exists('staff_departments', 'id')->where('school_id', $schoolId)],
            'jobTitle' => ['required', 'string', 'max:160'],
            'bio' => ['nullable', 'string', 'max:5000'],
            'qualifications' => ['nullable', 'string', 'max:3000'],
            'responsibilities' => ['nullable', 'string', 'max:3000'],
            'joinedOn' => ['nullable', 'date', 'before_or_equal:today'],
            'isPublic' => ['boolean'],
            'displayOrder' => ['integer', 'min:0', 'max:100000'],
        ]);

        $profile = $this->profileId ? $this->profilesQuery()->findOrFail($this->profileId) : null;
        if ($profile && (int) $validated['userId'] !== $profile->user_id) {
            $this->addError('userId', 'The staff account linked to an existing profile cannot be changed.');

            return;
        }

        $user = User::query()
            ->where('school_id', $schoolId)
            ->whereKey((int) $validated['userId'])
            ->whereHas('roles', fn (Builder $query): Builder => $query->whereIn('name', self::STAFF_ROLES))
            ->first();

        if (! $user) {
            $this->addError('userId', 'Choose an active staff account from this school.');

            return;
        }

        $duplicate = StaffProfile::query()
            ->where('user_id', $user->id)
            ->when($this->profileId, fn (Builder $query): Builder => $query->where('id', '!=', $this->profileId))
            ->exists();

        if ($duplicate) {
            $this->addError('userId', 'This account already has a staff directory profile.');

            return;
        }

        $profile ??= new StaffProfile(['school_id' => $schoolId]);

        $profile->fill([
            'user_id' => $user->id,
            'staff_department_id' => (int) $validated['departmentId'],
            'job_title' => trim($validated['jobTitle']),
            'bio' => trim((string) $validated['bio']) ?: null,
            'qualifications' => trim((string) $validated['qualifications']) ?: null,
            'responsibilities' => trim((string) $validated['responsibilities']) ?: null,
            'joined_on' => $validated['joinedOn'] ?: null,
            'is_public' => (bool) $validated['isPublic'],
            'display_order' => (int) $validated['displayOrder'],
        ])->save();

        $this->resetProfileForm();
        session()->flash('success', 'Staff directory profile saved.');
    }

    public function resetProfileForm(): void
    {
        $this->reset([
            'showProfileForm', 'profileId', 'userId', 'departmentId', 'jobTitle', 'bio',
            'qualifications', 'responsibilities', 'joinedOn', 'isPublic', 'displayOrder',
        ]);
        $this->isPublic = false;
        $this->resetValidation();
    }

    public function editDepartment(int $departmentId): void
    {
        $department = $this->departmentsQuery()->findOrFail($departmentId);

        $this->departmentEditId = $department->id;
        $this->departmentName = $department->name;
        $this->departmentCategory = $department->category;
        $this->departmentDescription = (string) $department->description;
        $this->departmentDisplayOrder = $department->display_order;
        $this->departmentIsActive = $department->is_active;
    }

    public function saveDepartment(): void
    {
        $schoolId = $this->schoolId();
        abort_if($schoolId === null, 403);

        $validated = $this->validate([
            'departmentName' => [
                'required', 'string', 'max:160',
                Rule::unique('staff_departments', 'name')->where('school_id', $schoolId)->ignore($this->departmentEditId),
            ],
            'departmentCategory' => ['required', Rule::in(['management', 'teachers', 'student_support', 'non_teaching', 'maintenance', 'health_safety', 'security', 'transport', 'catering', 'other'])],
            'departmentDescription' => ['nullable', 'string', 'max:2000'],
            'departmentDisplayOrder' => ['integer', 'min:0', 'max:100000'],
            'departmentIsActive' => ['boolean'],
        ]);

        $department = $this->departmentEditId
            ? $this->departmentsQuery()->findOrFail($this->departmentEditId)
            : new StaffDepartment(['school_id' => $schoolId]);

        $department->fill([
            'name' => trim($validated['departmentName']),
            'category' => $validated['departmentCategory'],
            'description' => trim((string) $validated['departmentDescription']) ?: null,
            'display_order' => (int) $validated['departmentDisplayOrder'],
            'is_active' => (bool) $validated['departmentIsActive'],
        ])->save();

        $this->resetDepartmentForm();
        session()->flash('success', 'Staff department saved.');
    }

    public function resetDepartmentForm(): void
    {
        $this->reset([
            'departmentEditId', 'departmentName', 'departmentCategory', 'departmentDescription',
            'departmentDisplayOrder', 'departmentIsActive',
        ]);
        $this->departmentCategory = 'other';
        $this->departmentIsActive = true;
        $this->resetValidation();
    }

    public function render()
    {
        $profiles = $this->profilesQuery()
            ->with(['user.roles', 'department'])
            ->when($this->search !== '', function (Builder $query): void {
                $search = '%'.trim($this->search).'%';
                $query->where(function (Builder $inner) use ($search): void {
                    $inner->where('job_title', 'like', $search)
                        ->orWhereHas('user', fn (Builder $user): Builder => $user->where('name', 'like', $search))
                        ->orWhereHas('department', fn (Builder $department): Builder => $department->where('name', 'like', $search));
                });
            })
            ->orderBy('display_order')
            ->orderBy('id')
            ->paginate(15);

        $departments = $this->departmentsQuery()->withCount('staffProfiles')->orderBy('display_order')->orderBy('name')->get();
        $eligibleUsers = User::query()
            ->where('school_id', $this->schoolId())
            ->whereHas('roles', fn (Builder $query): Builder => $query->whereIn('name', self::STAFF_ROLES))
            ->where(function (Builder $query): void {
                $query->whereDoesntHave('staffProfile');
                if ($this->profileId) {
                    $query->orWhereHas('staffProfile', fn (Builder $profile): Builder => $profile->whereKey($this->profileId));
                }
            })
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        return view('livewire.staff.manage-staff-directory', compact('profiles', 'departments', 'eligibleUsers'))
            ->layout('layouts.dashboard', [
                'description' => 'Curate school-scoped staff profiles and explicitly control public visibility.',
                'icon' => 'fas fa-address-card',
                'breadcrumbs' => [
                    ['href' => route('dashboard'), 'text' => 'Dashboard'],
                    ['href' => route('staff-directory.index'), 'text' => 'Staff Directory', 'active' => true],
                ],
            ])
            ->title('Staff Directory');
    }

    private function profilesQuery(): Builder
    {
        return StaffProfile::query()->where('school_id', $this->schoolId());
    }

    private function departmentsQuery(): Builder
    {
        return StaffDepartment::query()->where('school_id', $this->schoolId());
    }

    private function schoolId(): ?int
    {
        return auth()->user()?->school_id ? (int) auth()->user()->school_id : null;
    }
}
