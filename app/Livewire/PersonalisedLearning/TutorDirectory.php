<?php

namespace App\Livewire\PersonalisedLearning;

use App\Models\PersonalisedLearning\Pathway;
use App\Models\PersonalisedLearning\Programme;
use App\Models\PersonalisedLearning\TutorProfile;
use App\Models\Subject;
use App\Models\User;
use App\Services\PersonalisedLearning\TutorProfileService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithPagination;

class TutorDirectory extends Component
{
    use WithPagination;

    public string $search = '';

    public string $typeFilter = 'all';

    public bool $showForm = false;

    public ?int $editingProfileId = null;

    public string $tutorUserId = '';

    public string $tutorType = 'internal';

    public string $qualifications = '';

    public int $teachingExperienceYears = 0;

    public string $specialisations = '';

    public string $availabilitySummary = '';

    public int $studentCapacity = 10;

    public bool $isActive = true;

    public array $subjectIds = [];

    public array $pathwayIds = [];

    public array $programmeIds = [];

    public string $verificationDecision = 'verified';

    public string $verificationNotes = '';

    public function mount(): void
    {
        Gate::authorize('viewAny', TutorProfile::class);
    }

    public function openForm(): void
    {
        abort_unless(auth()->user()->can('manage personalised learning tutors'), 403);
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $profileId): void
    {
        $profile = TutorProfile::query()->with(['subjects', 'pathways', 'programmes'])->findOrFail($profileId);
        Gate::authorize('manage', $profile);
        $this->resetForm();
        $this->editingProfileId = $profile->id;
        $this->tutorUserId = (string) $profile->user_id;
        $this->tutorType = $profile->tutor_type;
        $this->qualifications = (string) $profile->qualifications;
        $this->teachingExperienceYears = $profile->teaching_experience_years;
        $this->specialisations = (string) $profile->specialisations;
        $this->availabilitySummary = (string) data_get($profile->availability, 'summary');
        $this->studentCapacity = $profile->student_capacity;
        $this->isActive = $profile->is_active;
        $this->subjectIds = $profile->subjects->modelKeys();
        $this->pathwayIds = $profile->pathways->modelKeys();
        $this->programmeIds = $profile->programmes->modelKeys();
        $this->showForm = true;
    }

    public function save(TutorProfileService $service): void
    {
        abort_unless(auth()->user()->can('manage personalised learning tutors'), 403);
        $schoolId = auth()->user()->school_id;
        $validated = $this->validate([
            'tutorUserId' => ['required', 'integer', Rule::exists('users', 'id')->where('school_id', $schoolId)->where('locked', false)],
            'tutorType' => ['required', Rule::in(array_keys(TutorProfile::TYPES))],
            'qualifications' => [$this->tutorType === 'external' ? 'required' : 'nullable', 'string', 'max:15000'],
            'teachingExperienceYears' => ['required', 'integer', 'min:0', 'max:80'],
            'specialisations' => ['nullable', 'string', 'max:10000'],
            'availabilitySummary' => ['nullable', 'string', 'max:10000'],
            'studentCapacity' => ['required', 'integer', 'min:1', 'max:500'],
            'isActive' => ['boolean'],
            'subjectIds' => ['array'],
            'subjectIds.*' => [Rule::exists('subjects', 'id')->where('school_id', $schoolId)],
            'pathwayIds' => ['required', 'array', 'min:1'],
            'pathwayIds.*' => [Rule::exists('pl_pathways', 'id')->where('school_id', $schoolId)],
            'programmeIds' => [$this->tutorType === 'external' ? 'required' : 'nullable', 'array', $this->tutorType === 'external' ? 'min:1' : 'max:500'],
            'programmeIds.*' => [Rule::exists('pl_programmes', 'id')->where('school_id', $schoolId)],
        ]);
        $profile = $this->editingProfileId ? TutorProfile::query()->findOrFail($this->editingProfileId) : null;
        if ($profile) {
            Gate::authorize('manage', $profile);
        }
        $user = User::query()->where('school_id', $schoolId)->findOrFail($validated['tutorUserId']);
        $service->save(auth()->user(), $user, [
            'tutor_type' => $validated['tutorType'],
            'qualifications' => $validated['qualifications'],
            'teaching_experience_years' => $validated['teachingExperienceYears'],
            'specialisations' => $validated['specialisations'],
            'availability' => ['summary' => $validated['availabilitySummary']],
            'student_capacity' => $validated['studentCapacity'],
            'is_active' => $validated['isActive'],
            'subject_ids' => array_map('intval', $validated['subjectIds']),
            'pathway_ids' => array_map('intval', $validated['pathwayIds']),
            'programme_ids' => array_map('intval', $validated['programmeIds']),
        ], $profile);
        $this->resetForm();
        session()->flash('success', 'Tutor profile saved. External specialists remain unavailable until verified.');
    }

    public function verify(int $profileId, TutorProfileService $service): void
    {
        $profile = TutorProfile::query()->findOrFail($profileId);
        Gate::authorize('manage', $profile);
        $this->validate([
            'verificationDecision' => ['required', Rule::in(['verified', 'rejected', 'suspended'])],
            'verificationNotes' => ['required', 'string', 'min:5', 'max:10000'],
        ]);
        $service->verify(auth()->user(), $profile, $this->verificationDecision, $this->verificationNotes);
        $this->reset(['verificationNotes']);
        $this->verificationDecision = 'verified';
        session()->flash('success', 'Tutor verification decision recorded.');
    }

    public function resetForm(): void
    {
        $this->reset(['showForm', 'editingProfileId', 'tutorUserId', 'qualifications', 'teachingExperienceYears', 'specialisations', 'availabilitySummary', 'subjectIds', 'pathwayIds', 'programmeIds']);
        $this->tutorType = 'internal';
        $this->studentCapacity = 10;
        $this->isActive = true;
        $this->resetValidation();
    }

    public function render()
    {
        $profiles = TutorProfile::query()->with(['user', 'subjects', 'pathways', 'programmes'])->withCount(['activeAssignments'])
            ->when($this->search, fn (Builder $query) => $query->where(fn (Builder $inner) => $inner->whereHas('user', fn (Builder $user) => $user->where('name', 'like', '%'.$this->search.'%')->orWhere('email', 'like', '%'.$this->search.'%'))->orWhere('specialisations', 'like', '%'.$this->search.'%')))
            ->when($this->typeFilter !== 'all', fn (Builder $query) => $query->where('tutor_type', $this->typeFilter))
            ->latest()->paginate(12);
        $eligibleUsers = User::query()->where('school_id', auth()->user()->school_id)->where('locked', false)
            ->whereHas('roles', fn (Builder $query) => $query->whereIn('name', ['teacher', 'principal', 'admin', 'super-admin', 'super_admin', 'external-tutor']))
            ->orderBy('name')->get(['id', 'name', 'email']);

        return view('livewire.personalised-learning.tutor-directory', [
            'profiles' => $profiles,
            'eligibleUsers' => $eligibleUsers,
            'subjects' => Subject::query()->where('school_id', auth()->user()->school_id)->active()->orderBy('name')->get(),
            'pathways' => Pathway::query()->where('is_active', true)->orderBy('sort_order')->get(),
            'programmes' => Programme::query()->whereIn('status', ['active', 'inactive'])->orderBy('name')->get(),
        ])->layout('layouts.dashboard', [
            'description' => 'Configure internal teachers and verified external specialists for personalised learning.',
            'icon' => 'fas fa-chalkboard-user',
            'breadcrumbs' => [
                ['href' => route('dashboard'), 'text' => 'Dashboard'],
                ['href' => route('personalised-learning.index'), 'text' => 'Personalised Learning'],
                ['href' => route('personalised-learning.tutors'), 'text' => 'Tutors', 'active' => true],
            ],
        ])->title('Personalised Learning Tutors');
    }
}
