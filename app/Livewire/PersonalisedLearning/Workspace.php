<?php

namespace App\Livewire\PersonalisedLearning;

use App\Models\MyClass;
use App\Models\PersonalisedLearning\Pathway;
use App\Models\PersonalisedLearning\Programme;
use App\Models\User;
use App\Services\PersonalisedLearning\ProgrammeService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithPagination;

class Workspace extends Component
{
    use WithPagination;

    public string $search = '';

    public string $statusFilter = 'all';

    public string $pathwayFilter = '';

    public bool $showProgrammeForm = false;

    public bool $showPathwayForm = false;

    public ?int $editingProgrammeId = null;

    public ?int $editingPathwayId = null;

    public string $code = '';

    public string $name = '';

    public string $summary = '';

    public string $description = '';

    public string $requirements = '';

    public string $expectedOutcomes = '';

    public array $deliveryMethods = [];

    public string $pricingType = 'free';

    public string $price = '';

    public string $capacity = '';

    public string $enrolmentOpensAt = '';

    public string $enrolmentClosesAt = '';

    public bool $requiresParentConsent = true;

    public bool $requiresCoordinatorApproval = true;

    public bool $requiresAdminApproval = false;

    public bool $requiresFinancialClearance = false;

    public array $pathwayIds = [];

    public array $classIds = [];

    public array $coordinatorIds = [];

    public string $pathwayName = '';

    public string $pathwayDescription = '';

    public string $pathwayIcon = 'fas fa-route';

    public string $pathwayColour = 'violet';

    public bool $pathwayActive = true;

    public function mount(ProgrammeService $service): void
    {
        Gate::authorize('viewAny', Programme::class);
        if ($this->canManage()) {
            $service->ensureDefaultPathways(auth()->user());
        }
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedPathwayFilter(): void
    {
        $this->resetPage();
    }

    public function openProgrammeForm(): void
    {
        Gate::authorize('create', Programme::class);
        $this->resetProgrammeForm();
        $this->showProgrammeForm = true;
    }

    public function editProgramme(int $programmeId): void
    {
        $programme = Programme::query()->with(['pathways', 'targetClasses', 'coordinators'])->findOrFail($programmeId);
        Gate::authorize('update', $programme);
        $this->resetProgrammeForm();
        $this->editingProgrammeId = $programme->id;
        $this->code = $programme->code;
        $this->name = $programme->name;
        $this->summary = (string) $programme->summary;
        $this->description = $programme->description;
        $this->requirements = (string) $programme->requirements;
        $this->expectedOutcomes = (string) $programme->expected_outcomes;
        $this->deliveryMethods = $programme->delivery_methods ?? [];
        $this->pricingType = $programme->pricing_type;
        $this->price = (string) ($programme->price ?? '');
        $this->capacity = (string) ($programme->capacity ?? '');
        $this->enrolmentOpensAt = $programme->enrolment_opens_at?->format('Y-m-d\TH:i') ?? '';
        $this->enrolmentClosesAt = $programme->enrolment_closes_at?->format('Y-m-d\TH:i') ?? '';
        $this->requiresParentConsent = $programme->requires_parent_consent;
        $this->requiresCoordinatorApproval = $programme->requires_coordinator_approval;
        $this->requiresAdminApproval = $programme->requires_admin_approval;
        $this->requiresFinancialClearance = $programme->requires_financial_clearance;
        $this->pathwayIds = $programme->pathways->modelKeys();
        $this->classIds = $programme->targetClasses->modelKeys();
        $this->coordinatorIds = $programme->coordinators->modelKeys();
        $this->showProgrammeForm = true;
    }

    public function saveProgramme(ProgrammeService $service): void
    {
        $programme = $this->editingProgrammeId ? Programme::query()->findOrFail($this->editingProgrammeId) : null;
        Gate::authorize($programme ? 'update' : 'create', $programme ?? Programme::class);
        $schoolId = (int) auth()->user()->school_id;
        $pathwayIds = Pathway::query()->where('school_id', $schoolId)->pluck('id')->all();
        $classIds = MyClass::query()->whereHas('classGroup', fn ($query) => $query->where('school_id', $schoolId))->pluck('id')->all();
        $coordinatorIds = $this->coordinatorOptions()->pluck('id')->all();

        $validated = $this->validate([
            'code' => ['required', 'string', 'max:40', Rule::unique('pl_programmes', 'code')->where('school_id', $schoolId)->ignore($programme?->id)],
            'name' => ['required', 'string', 'max:180'],
            'summary' => ['nullable', 'string', 'max:500'],
            'description' => ['required', 'string', 'min:10', 'max:30000'],
            'requirements' => ['nullable', 'string', 'max:20000'],
            'expectedOutcomes' => ['nullable', 'string', 'max:20000'],
            'deliveryMethods' => ['required', 'array', 'min:1'],
            'deliveryMethods.*' => [Rule::in(array_keys(Programme::DELIVERY_METHODS))],
            'pricingType' => ['required', Rule::in(array_keys(Programme::PRICING_TYPES))],
            'price' => [Rule::requiredIf($this->pricingType !== 'free'), 'nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'enrolmentOpensAt' => ['nullable', 'date'],
            'enrolmentClosesAt' => ['nullable', 'date', 'after:enrolmentOpensAt'],
            'requiresParentConsent' => ['boolean'],
            'requiresCoordinatorApproval' => ['boolean'],
            'requiresAdminApproval' => ['boolean'],
            'requiresFinancialClearance' => ['boolean'],
            'pathwayIds' => ['required', 'array', 'min:1'],
            'pathwayIds.*' => ['integer', Rule::in($pathwayIds)],
            'classIds' => ['array'],
            'classIds.*' => ['integer', Rule::in($classIds)],
            'coordinatorIds' => ['array'],
            'coordinatorIds.*' => ['integer', Rule::in($coordinatorIds)],
        ]);

        $service->saveProgramme(auth()->user(), [
            'code' => $validated['code'], 'name' => $validated['name'], 'summary' => $validated['summary'],
            'description' => $validated['description'], 'requirements' => $validated['requirements'],
            'expected_outcomes' => $validated['expectedOutcomes'], 'delivery_methods' => $validated['deliveryMethods'],
            'pricing_type' => $validated['pricingType'], 'price' => $validated['price'], 'capacity' => $validated['capacity'],
            'enrolment_opens_at' => $validated['enrolmentOpensAt'], 'enrolment_closes_at' => $validated['enrolmentClosesAt'],
            'requires_parent_consent' => $validated['requiresParentConsent'],
            'requires_coordinator_approval' => $validated['requiresCoordinatorApproval'],
            'requires_admin_approval' => $validated['requiresAdminApproval'],
            'requires_financial_clearance' => $validated['requiresFinancialClearance'],
            'pathway_ids' => $validated['pathwayIds'], 'class_ids' => $validated['classIds'],
            'coordinator_ids' => $validated['coordinatorIds'],
        ], $programme);

        $this->showProgrammeForm = false;
        $this->resetProgrammeForm();
        session()->flash('success', $programme ? 'Programme updated.' : 'Programme created as a draft.');
    }

    public function changeProgrammeStatus(int $programmeId, string $status, ProgrammeService $service): void
    {
        abort_unless(array_key_exists($status, Programme::STATUSES), 422);
        $programme = Programme::query()->findOrFail($programmeId);
        Gate::authorize('update', $programme);
        $service->changeStatus(auth()->user(), $programme, $status);
        session()->flash('success', 'Programme status changed to '.Programme::STATUSES[$status].'.');
    }

    public function openPathwayForm(): void
    {
        Gate::authorize('create', Programme::class);
        $this->resetPathwayForm();
        $this->showPathwayForm = true;
    }

    public function editPathway(int $pathwayId): void
    {
        Gate::authorize('create', Programme::class);
        $pathway = Pathway::query()->findOrFail($pathwayId);
        $this->editingPathwayId = $pathway->id;
        $this->pathwayName = $pathway->name;
        $this->pathwayDescription = (string) $pathway->description;
        $this->pathwayIcon = $pathway->icon;
        $this->pathwayColour = $pathway->colour;
        $this->pathwayActive = $pathway->is_active;
        $this->showPathwayForm = true;
    }

    public function savePathway(ProgrammeService $service): void
    {
        Gate::authorize('create', Programme::class);
        $pathway = $this->editingPathwayId ? Pathway::query()->findOrFail($this->editingPathwayId) : null;
        $validated = $this->validate([
            'pathwayName' => ['required', 'string', 'max:120'],
            'pathwayDescription' => ['nullable', 'string', 'max:5000'],
            'pathwayIcon' => ['required', 'string', 'max:60', 'regex:/^fa[srb] fa-[a-z0-9-]+$/'],
            'pathwayColour' => ['required', Rule::in(['blue', 'violet', 'emerald', 'amber', 'rose', 'slate'])],
            'pathwayActive' => ['boolean'],
        ]);
        $service->savePathway(auth()->user(), [
            'name' => $validated['pathwayName'], 'description' => $validated['pathwayDescription'],
            'icon' => $validated['pathwayIcon'], 'colour' => $validated['pathwayColour'],
            'is_active' => $validated['pathwayActive'],
        ], $pathway);
        $this->showPathwayForm = false;
        $this->resetPathwayForm();
        session()->flash('success', $pathway ? 'Pathway updated.' : 'Pathway created.');
    }

    protected function resetProgrammeForm(): void
    {
        $this->reset([
            'editingProgrammeId', 'code', 'name', 'summary', 'description', 'requirements',
            'expectedOutcomes', 'deliveryMethods', 'price', 'capacity', 'enrolmentOpensAt',
            'enrolmentClosesAt', 'pathwayIds', 'classIds', 'coordinatorIds',
        ]);
        $this->pricingType = 'free';
        $this->requiresParentConsent = true;
        $this->requiresCoordinatorApproval = true;
        $this->requiresAdminApproval = false;
        $this->requiresFinancialClearance = false;
        $this->resetValidation();
    }

    protected function resetPathwayForm(): void
    {
        $this->reset(['editingPathwayId', 'pathwayName', 'pathwayDescription']);
        $this->pathwayIcon = 'fas fa-route';
        $this->pathwayColour = 'violet';
        $this->pathwayActive = true;
        $this->resetValidation();
    }

    protected function canManage(): bool
    {
        return auth()->user()->canAny(['manage personalised learning programmes', 'coordinate personalised learning']);
    }

    protected function coordinatorOptions()
    {
        return User::query()->where('school_id', auth()->user()->school_id)->where('locked', false)
            ->whereNull('deleted_at')->whereHas('roles', fn ($query) => $query->whereIn('name', ['principal', 'admin', 'teacher']))
            ->orderBy('name')->get(['id', 'name']);
    }

    protected function visibleProgrammes(): Builder
    {
        $query = Programme::query()->with(['pathways', 'targetClasses', 'coordinators']);
        if ($this->canManage()) {
            return $query;
        }

        $query->available();
        $user = auth()->user();
        $classIds = collect();
        if ($user->hasRole('student') && $user->studentRecord) {
            $classId = $user->studentRecord->getClassForYear($user->school?->academic_year_id)?->id ?? $user->studentRecord->my_class_id;
            $classIds = collect([$classId])->filter();
        } elseif ($user->hasRole('parent')) {
            $classIds = $user->children()->with('studentRecord')->get()->map(function (User $student) use ($user) {
                return $student->studentRecord?->getClassForYear($user->school?->academic_year_id)?->id ?? $student->studentRecord?->my_class_id;
            })->filter()->unique();
        }
        if ($classIds->isNotEmpty()) {
            $query->where(fn (Builder $query) => $query->whereDoesntHave('targetClasses')
                ->orWhereHas('targetClasses', fn (Builder $classes) => $classes->whereIn('my_classes.id', $classIds)));
        }

        return $query;
    }

    public function render()
    {
        $query = $this->visibleProgrammes();
        if ($this->search !== '') {
            $query->where(fn (Builder $query) => $query->where('name', 'like', '%'.$this->search.'%')
                ->orWhere('code', 'like', '%'.$this->search.'%')->orWhere('summary', 'like', '%'.$this->search.'%'));
        }
        if ($this->statusFilter !== 'all' && $this->canManage()) {
            $query->where('status', $this->statusFilter);
        }
        if ($this->pathwayFilter !== '') {
            $query->whereHas('pathways', fn (Builder $query) => $query->whereKey((int) $this->pathwayFilter));
        }

        return view('livewire.personalised-learning.workspace', [
            'programmes' => $query->latest()->paginate(9),
            'pathways' => Pathway::query()->orderBy('sort_order')->orderBy('name')->get(),
            'classes' => MyClass::query()->whereHas('classGroup', fn ($query) => $query->where('school_id', auth()->user()->school_id))->instructional()->orderBy('name')->get(['id', 'name']),
            'coordinators' => $this->coordinatorOptions(),
            'canManage' => $this->canManage(),
        ])->layout('layouts.dashboard', [
            'description' => 'Personalised support, enrichment and individual learning journeys.',
            'icon' => 'fas fa-route',
            'breadcrumbs' => [
                ['href' => route('dashboard'), 'text' => 'Dashboard'],
                ['href' => route('personalised-learning.index'), 'text' => 'Personalised Learning', 'active' => true],
            ],
        ])->title('Personalised Learning');
    }
}
