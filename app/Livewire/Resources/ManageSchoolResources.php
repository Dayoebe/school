<?php

namespace App\Livewire\Resources;

use App\Models\SchoolResource;
use App\Models\SchoolResourceLoan;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithPagination;

class ManageSchoolResources extends Component
{
    use WithPagination;

    private const ISSUABLE_CONDITIONS = ['new', 'good', 'fair'];

    public string $type = 'library';

    public string $search = '';

    public bool $showForm = false;

    public ?int $editingId = null;

    public string $name = '';

    public string $code = '';

    public string $category = '';

    public string $authorOrBrand = '';

    public string $location = '';

    public string $condition = 'good';

    public int $quantity = 1;

    public string $unitCost = '';

    public string $acquiredOn = '';

    public string $notes = '';

    public ?int $loanResourceId = null;

    public string $borrowerId = '';

    public int $loanQuantity = 1;

    public string $dueAt = '';

    public ?int $returnLoanId = null;

    public string $returnCondition = 'good';

    public string $returnNotes = '';

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('read school resources'), 403);
        abort_if($this->schoolId() === null, 403, 'Select a school before opening resources.');
    }

    public function updatedType(string $type): void
    {
        if (! in_array($type, ['library', 'inventory', 'asset'], true)) {
            $this->type = 'library';
        }
        $this->resetPage();
        $this->cancelForms();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function create(): void
    {
        $this->ensureManage();
        $this->cancelForms();
        $this->showForm = true;
    }

    public function edit(int $resourceId): void
    {
        $this->ensureManage();
        $resource = $this->resourcesQuery()->findOrFail($resourceId);

        $this->editingId = $resource->id;
        $this->type = $resource->type;
        $this->name = $resource->name;
        $this->code = (string) $resource->code;
        $this->category = (string) $resource->category;
        $this->authorOrBrand = (string) $resource->author_or_brand;
        $this->location = (string) $resource->location;
        $this->condition = $resource->condition;
        $this->quantity = $resource->quantity;
        $this->unitCost = (string) ($resource->unit_cost ?? '');
        $this->acquiredOn = $resource->acquired_on?->format('Y-m-d') ?? '';
        $this->notes = (string) $resource->notes;
        $this->showForm = true;
        $this->loanResourceId = null;
        $this->returnLoanId = null;
    }

    public function save(): void
    {
        $this->ensureManage();
        $schoolId = $this->schoolId();
        abort_if($schoolId === null, 403);

        $data = $this->validate([
            'type' => ['required', Rule::in(['library', 'inventory', 'asset'])],
            'name' => ['required', 'string', 'max:180'],
            'code' => ['nullable', 'string', 'max:80', Rule::unique('school_resources', 'code')->where('school_id', $schoolId)->ignore($this->editingId)],
            'category' => ['nullable', 'string', 'max:100'],
            'authorOrBrand' => ['nullable', 'string', 'max:180'],
            'location' => ['nullable', 'string', 'max:180'],
            'condition' => ['required', Rule::in(['new', 'good', 'fair', 'poor', 'damaged', 'retired'])],
            'quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'unitCost' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'acquiredOn' => ['nullable', 'date', 'before_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $resource = $this->editingId
            ? $this->resourcesQuery()->findOrFail($this->editingId)
            : new SchoolResource(['school_id' => $schoolId, 'created_by' => auth()->id()]);

        $checkedOut = $resource->exists ? max(0, $resource->quantity - $resource->available_quantity) : 0;
        if ((int) $data['quantity'] < $checkedOut) {
            $this->addError('quantity', "At least {$checkedOut} item(s) are currently issued.");

            return;
        }

        $resource->fill([
            'type' => $data['type'],
            'name' => trim($data['name']),
            'code' => trim((string) $data['code']) ?: null,
            'category' => trim((string) $data['category']) ?: null,
            'author_or_brand' => trim((string) $data['authorOrBrand']) ?: null,
            'location' => trim((string) $data['location']) ?: null,
            'condition' => $data['condition'],
            'quantity' => (int) $data['quantity'],
            'available_quantity' => (int) $data['quantity'] - $checkedOut,
            'unit_cost' => $data['unitCost'] !== '' ? $data['unitCost'] : null,
            'acquired_on' => $data['acquiredOn'] ?: null,
            'notes' => trim((string) $data['notes']) ?: null,
        ])->save();

        $this->cancelForms();
        session()->flash('success', 'Resource saved.');
    }

    public function beginLoan(int $resourceId): void
    {
        $this->ensureManage();
        $resource = $this->resourcesQuery()
            ->whereIn('condition', self::ISSUABLE_CONDITIONS)
            ->where('available_quantity', '>', 0)
            ->findOrFail($resourceId);

        $this->cancelForms();
        $this->loanResourceId = $resource->id;
        $this->dueAt = now()->addWeeks($resource->type === 'library' ? 2 : 1)->format('Y-m-d');
    }

    public function issue(): void
    {
        $this->ensureManage();
        $schoolId = $this->schoolId();
        abort_if($schoolId === null, 403);

        $data = $this->validate([
            'borrowerId' => ['required', 'integer'],
            'loanQuantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'dueAt' => ['nullable', 'date', 'after_or_equal:today'],
        ]);

        $borrower = User::query()->where('school_id', $schoolId)->where('locked', false)->find((int) $data['borrowerId']);
        if (! $borrower) {
            $this->addError('borrowerId', 'Choose an active borrower from this school.');

            return;
        }

        $issued = DB::transaction(function () use ($borrower, $data, $schoolId): bool {
            $resource = SchoolResource::query()
                ->forSchool($schoolId)
                ->whereIn('condition', self::ISSUABLE_CONDITIONS)
                ->lockForUpdate()
                ->find($this->loanResourceId);

            if (! $resource || (int) $data['loanQuantity'] > $resource->available_quantity) {
                return false;
            }

            SchoolResourceLoan::query()->create([
                'school_id' => $schoolId,
                'school_resource_id' => $resource->id,
                'borrower_id' => $borrower->id,
                'quantity' => (int) $data['loanQuantity'],
                'issued_at' => now(),
                'due_at' => $data['dueAt'] ?: null,
                'issued_by' => auth()->id(),
            ]);
            $resource->update(['available_quantity' => $resource->available_quantity - (int) $data['loanQuantity']]);

            return true;
        });

        if (! $issued) {
            $this->addError('loanQuantity', 'The requested quantity is no longer available or the item cannot be issued.');

            return;
        }

        $this->cancelForms();
        session()->flash('success', 'Resource issued.');
    }

    public function beginReturn(int $loanId): void
    {
        $this->ensureManage();
        $loan = $this->activeLoansQuery()->findOrFail($loanId);
        $this->cancelForms();
        $this->returnLoanId = $loan->id;
    }

    public function recordReturn(): void
    {
        $this->ensureManage();
        $schoolId = $this->schoolId();
        abort_if($schoolId === null, 403);

        $data = $this->validate([
            'returnCondition' => ['required', Rule::in(['new', 'good', 'fair', 'poor', 'damaged'])],
            'returnNotes' => ['nullable', 'string', 'max:2000'],
        ]);

        $returned = DB::transaction(function () use ($data, $schoolId): bool {
            $loan = SchoolResourceLoan::query()
                ->forSchool($schoolId)
                ->whereNull('returned_at')
                ->lockForUpdate()
                ->find($this->returnLoanId);

            if (! $loan) {
                return false;
            }

            $resource = SchoolResource::query()->withTrashed()->forSchool($schoolId)->lockForUpdate()->find($loan->school_resource_id);
            if (! $resource) {
                return false;
            }

            $loan->update([
                'returned_at' => now(),
                'received_by' => auth()->id(),
                'condition_on_return' => $data['returnCondition'],
                'notes' => trim((string) $data['returnNotes']) ?: null,
            ]);
            $resource->update(['available_quantity' => min($resource->quantity, $resource->available_quantity + $loan->quantity)]);

            return true;
        });

        if (! $returned) {
            $this->addError('returnLoanId', 'This loan was already returned or is not available in your school.');

            return;
        }

        $this->cancelForms();
        session()->flash('success', 'Return recorded.');
    }

    public function archive(int $resourceId): void
    {
        $this->ensureManage();
        $resource = $this->resourcesQuery()->findOrFail($resourceId);
        if ($resource->loans()->whereNull('returned_at')->exists()) {
            $this->addError('archive', 'Return all issued items before archiving this resource.');

            return;
        }

        $resource->delete();
        session()->flash('success', 'Resource archived; its loan history was retained.');
    }

    public function cancelForms(): void
    {
        $this->reset([
            'showForm', 'editingId', 'name', 'code', 'category', 'authorOrBrand', 'location',
            'unitCost', 'acquiredOn', 'notes', 'loanResourceId', 'borrowerId', 'dueAt',
            'returnLoanId', 'returnNotes',
        ]);
        $this->condition = 'good';
        $this->quantity = 1;
        $this->loanQuantity = 1;
        $this->returnCondition = 'good';
        $this->resetValidation();
    }

    public function render()
    {
        $type = in_array($this->type, ['library', 'inventory', 'asset'], true) ? $this->type : 'library';
        $items = $this->resourcesQuery()
            ->withCount(['loans as active_loans_count' => fn (Builder $query): Builder => $query->whereNull('returned_at')])
            ->where('type', $type)
            ->when(trim($this->search) !== '', function (Builder $query): void {
                $search = '%'.trim($this->search).'%';
                $query->where(fn (Builder $inner): Builder => $inner
                    ->where('name', 'like', $search)
                    ->orWhere('code', 'like', $search)
                    ->orWhere('category', 'like', $search));
            })
            ->orderBy('name')
            ->paginate(15);

        $canManage = auth()->user()->can('manage school resources');
        $activeLoans = $canManage
            ? $this->activeLoansQuery()->with(['resource', 'borrower:id,name'])->whereHas('resource', fn (Builder $query): Builder => $query->where('type', $type))->orderBy('due_at')->get()
            : collect();
        $borrowers = $canManage
            ? User::query()->where('school_id', $this->schoolId())->where('locked', false)->orderBy('name')->get(['id', 'name'])
            : collect();

        return view('livewire.resources.manage-school-resources', compact('items', 'activeLoans', 'borrowers', 'canManage'))
            ->layout('layouts.dashboard', [
                'description' => 'Track library materials, inventory, assets, allocations, and returns.',
                'icon' => 'fas fa-boxes-stacked',
                'breadcrumbs' => [
                    ['href' => route('dashboard'), 'text' => 'Dashboard'],
                    ['href' => route('school-resources.index'), 'text' => 'Resources', 'active' => true],
                ],
            ])
            ->title('Library, Inventory & Assets');
    }

    private function ensureManage(): void
    {
        abort_unless(auth()->user()?->can('manage school resources'), 403);
    }

    private function resourcesQuery(): Builder
    {
        return SchoolResource::query()->forSchool((int) $this->schoolId());
    }

    private function activeLoansQuery(): Builder
    {
        return SchoolResourceLoan::query()->forSchool((int) $this->schoolId())->whereNull('returned_at');
    }

    private function schoolId(): ?int
    {
        return auth()->user()?->school_id ? (int) auth()->user()->school_id : null;
    }
}
