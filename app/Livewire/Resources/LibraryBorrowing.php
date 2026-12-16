<?php

namespace App\Livewire\Resources;

use App\Models\LibraryBorrowingSetting;
use App\Models\LibraryLoanNotification;
use App\Models\MyClass;
use App\Models\SchoolResource;
use App\Models\SchoolResourceLoan;
use App\Models\User;
use App\Services\AuditTrail;
use App\Services\LibraryBorrowingService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithPagination;

class LibraryBorrowing extends Component
{
    use WithPagination;

    public string $tab = 'catalogue';

    public string $search = '';

    public string $statusFilter = '';

    public string $classFilter = '';

    public string $categoryFilter = '';

    public string $dateFrom = '';

    public string $dateTo = '';

    public ?int $selectedBookId = null;

    public ?int $actionLoanId = null;

    public ?int $historyStudentId = null;

    public ?int $historyBookId = null;

    public string $borrowerId = '';

    public string $borrowerSearch = '';

    public int $quantity = 1;

    public string $issuedAt = '';

    public string $dueAt = '';

    public string $rejectionReason = '';

    public string $returnCondition = 'good';

    public string $returnNotes = '';

    public string $actionMode = '';

    public int $maximumActiveBooks = 3;

    public int $defaultLoanDays = 14;

    public bool $studentRequestsEnabled = true;

    public bool $requestsRequireApproval = true;

    public bool $overdueNotificationsEnabled = true;

    public bool $staff = false;

    public function mount(): void
    {
        $user = auth()->user();
        abort_unless($user?->can('read school resources'), 403);
        $this->staff = $user->can('manage school resources');
        abort_unless($this->staff || ($user->hasRole('student') && $user->studentRecord), 403);
        $this->tab = $this->staff ? 'requests' : 'catalogue';
        $this->loadSettings();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage('loansPage');
    }

    public function updatedClassFilter(): void
    {
        $this->resetPage('loansPage');
    }

    public function updatedCategoryFilter(): void
    {
        $this->resetPage();
    }

    public function updatedDateFrom(): void
    {
        $this->resetPage('loansPage');
    }

    public function updatedDateTo(): void
    {
        $this->resetPage('loansPage');
    }

    public function updatedBorrowerSearch(): void
    {
        $this->resetValidation('borrowerId');
    }

    public function showBook(int $id): void
    {
        $this->selectedBookId = $this->bookQuery()->findOrFail($id)->id;
    }

    public function requestBook(int $id, LibraryBorrowingService $service): void
    {
        abort_unless(! $this->staff && auth()->user()->can('request library books'), 403);
        $service->request($this->bookQuery()->findOrFail($id), auth()->user());
        session()->flash('success', 'Your borrowing request was submitted.');
        $this->tab = 'my-library';
    }

    public function approve(int $id, LibraryBorrowingService $service): void
    {
        $this->ensureStaff();
        $service->approve($this->loanQuery()->findOrFail($id), auth()->user());
        session()->flash('success', 'Request approved. It can now be issued.');
    }

    public function beginReject(int $id): void
    {
        $this->ensureStaff();
        $this->actionLoanId = $this->loanQuery()->findOrFail($id)->id;
        $this->actionMode = 'reject';
        $this->rejectionReason = '';
    }

    public function reject(LibraryBorrowingService $service): void
    {
        $this->ensureStaff();
        $data = $this->validate(['actionLoanId' => ['required', 'integer'], 'rejectionReason' => ['required', 'string', 'max:1000']]);
        $service->reject($this->loanQuery()->findOrFail($data['actionLoanId']), auth()->user(), $data['rejectionReason']);
        $this->resetAction();
        session()->flash('success', 'Request rejected without changing inventory.');
    }

    public function beginIssueBook(int $bookId): void
    {
        $this->ensureStaff();
        $book = $this->bookQuery()->where('available_quantity', '>', 0)->findOrFail($bookId);
        $this->selectedBookId = $book->id;
        $this->actionLoanId = null;
        $this->actionMode = 'issue';
        $this->borrowerId = '';
        $this->borrowerSearch = '';
        $this->quantity = 1;
        $this->issuedAt = today()->toDateString();
        $this->dueAt = today()->addDays($this->defaultLoanDays)->toDateString();
    }

    public function beginIssueRequest(int $loanId): void
    {
        $this->ensureStaff();
        $loan = $this->loanQuery()->where('status', SchoolResourceLoan::APPROVED)->findOrFail($loanId);
        $this->actionLoanId = $loan->id;
        $this->actionMode = 'issue';
        $this->selectedBookId = $loan->school_resource_id;
        $this->borrowerId = (string) $loan->borrower_id;
        $this->borrowerSearch = $loan->borrower?->name ?? '';
        $this->quantity = $loan->quantity;
        $this->issuedAt = today()->toDateString();
        $this->dueAt = today()->addDays($this->defaultLoanDays)->toDateString();
    }

    public function issue(LibraryBorrowingService $service): void
    {
        $this->ensureStaff();
        $data = $this->validate([
            'selectedBookId' => ['required', 'integer'],
            'borrowerId' => ['required', 'integer'],
            'quantity' => ['required', 'integer', 'min:1', 'max:100'],
            'issuedAt' => ['required', 'date'],
            'dueAt' => ['required', 'date', 'after_or_equal:issuedAt'],
        ]);
        $book = $this->bookQuery()->findOrFail($data['selectedBookId']);
        $student = User::query()->students()->activeStudents()->where('school_id', auth()->user()->school_id)->findOrFail($data['borrowerId']);
        $approved = $this->actionLoanId ? $this->loanQuery()->findOrFail($this->actionLoanId) : null;
        $service->issue($book, $student, auth()->user(), Carbon::parse($data['issuedAt'])->startOfDay(), Carbon::parse($data['dueAt'])->endOfDay(), $data['quantity'], $approved);
        $this->resetAction();
        session()->flash('success', 'Book issued and inventory updated.');
        $this->tab = 'loans';
    }

    public function beginReturn(int $id): void
    {
        $this->ensureStaff();
        $this->actionLoanId = $this->loanQuery()->outstanding()->findOrFail($id)->id;
        $this->actionMode = 'return';
        $this->returnCondition = 'good';
        $this->returnNotes = '';
    }

    public function recordReturn(LibraryBorrowingService $service): void
    {
        $this->ensureStaff();
        $data = $this->validate([
            'actionLoanId' => ['required', 'integer'],
            'returnCondition' => ['required', Rule::in(['good', 'fair', 'damaged', 'lost'])],
            'returnNotes' => ['nullable', 'string', 'max:2000'],
        ]);
        $service->return($this->loanQuery()->findOrFail($data['actionLoanId']), auth()->user(), $data['returnCondition'], $data['returnNotes']);
        $this->resetAction();
        session()->flash('success', in_array($data['returnCondition'], ['lost', 'damaged'], true) ? 'Return recorded; inventory was not restored for the lost/damaged copy.' : 'Return recorded and the available quantity restored.');
    }

    public function beginEditLoan(int $id): void
    {
        $this->ensureStaff();
        $loan = $this->loanQuery()->where('status', SchoolResourceLoan::BORROWED)->findOrFail($id);
        $this->actionLoanId = $loan->id;
        $this->actionMode = 'edit';
        $this->issuedAt = $loan->issued_at?->format('Y-m-d') ?? '';
        $this->dueAt = $loan->due_at?->format('Y-m-d') ?? '';
    }

    public function saveLoanEdit(AuditTrail $audit): void
    {
        $this->ensureStaff();
        $data = $this->validate([
            'actionLoanId' => ['required', 'integer'],
            'issuedAt' => ['required', 'date'],
            'dueAt' => ['required', 'date', 'after_or_equal:issuedAt'],
        ]);
        $loan = DB::transaction(function () use ($data): SchoolResourceLoan {
            $locked = $this->loanQuery()->lockForUpdate()->findOrFail($data['actionLoanId']);
            if ($locked->status !== SchoolResourceLoan::BORROWED || $locked->returned_at) {
                throw ValidationException::withMessages(['loan' => 'Only an outstanding issued loan can be edited.']);
            }
            $locked->update(['issued_at' => Carbon::parse($data['issuedAt'])->startOfDay(), 'due_at' => Carbon::parse($data['dueAt'])->endOfDay()]);

            return $locked->fresh(['resource']);
        }, 3);
        $audit->record((int) $loan->resource->school_id, 'library', 'library.loan_edited', 'Library borrowing dates were edited.', $loan, newValues: ['issued_at' => $loan->issued_at?->toIso8601String(), 'due_at' => $loan->due_at?->toIso8601String()], actor: auth()->user(), subjectLabel: $loan->resource->name);
        $this->resetAction();
        session()->flash('success', 'Borrowing dates updated.');
    }

    public function saveSettings(AuditTrail $audit): void
    {
        $this->ensureStaff();
        $data = $this->validate([
            'maximumActiveBooks' => ['required', 'integer', 'min:1', 'max:50'],
            'defaultLoanDays' => ['required', 'integer', 'min:1', 'max:365'],
            'studentRequestsEnabled' => ['boolean'],
            'requestsRequireApproval' => ['boolean'],
            'overdueNotificationsEnabled' => ['boolean'],
        ]);
        $settings = LibraryBorrowingSetting::forSchool((int) auth()->user()->school_id);
        $settings->update([
            'maximum_active_books' => $data['maximumActiveBooks'],
            'default_loan_days' => $data['defaultLoanDays'],
            'student_requests_enabled' => $data['studentRequestsEnabled'],
            'requests_require_approval' => $data['requestsRequireApproval'],
            'overdue_notifications_enabled' => $data['overdueNotificationsEnabled'],
            'updated_by' => auth()->id(),
        ]);
        $audit->record((int) auth()->user()->school_id, 'library', 'library.settings_updated', 'Library borrowing settings were updated.', $settings, newValues: $settings->only(['maximum_active_books', 'default_loan_days', 'student_requests_enabled', 'requests_require_approval', 'overdue_notifications_enabled']), actor: auth()->user(), subjectLabel: 'Library borrowing settings');
        session()->flash('success', 'Borrowing settings saved.');
    }

    public function markNotificationsRead(): void
    {
        LibraryLoanNotification::query()->where('recipient_id', auth()->id())->whereNull('read_at')->update(['read_at' => now()]);
    }

    public function viewStudentHistory(int $studentId): void
    {
        $this->ensureStaff();
        User::query()->where('school_id', auth()->user()->school_id)->findOrFail($studentId);
        $this->historyStudentId = $studentId;
        $this->historyBookId = null;
        $this->tab = 'loans';
        $this->resetPage('loansPage');
    }

    public function viewBookHistory(int $bookId): void
    {
        $this->ensureStaff();
        SchoolResource::query()->withTrashed()->where('school_id', auth()->user()->school_id)->where('type', 'library')->findOrFail($bookId);
        $this->historyBookId = $bookId;
        $this->historyStudentId = null;
        $this->tab = 'loans';
        $this->resetPage('loansPage');
    }

    public function clearHistory(): void
    {
        $this->reset(['historyStudentId', 'historyBookId']);
        $this->resetPage('loansPage');
    }

    public function exportCsv()
    {
        $this->ensureStaff();
        $rows = $this->filteredLoans()->with(['resource', 'borrower.studentRecord.baseClass'])->orderByDesc('created_at')->get();

        return response()->streamDownload(function () use ($rows): void {
            $output = fopen('php://output', 'w');
            fputcsv($output, ['Student', 'Admission Number', 'Class', 'Book', 'Category', 'Status', 'Requested', 'Issued', 'Due', 'Returned', 'Return Condition']);
            foreach ($rows as $loan) {
                fputcsv($output, [
                    $loan->borrower?->name,
                    $loan->borrower?->studentRecord?->admission_number,
                    $loan->borrower?->studentRecord?->baseClass?->name,
                    $loan->resource?->name,
                    $loan->resource?->category,
                    $loan->display_status,
                    $loan->requested_at?->toDateString(),
                    $loan->issued_at?->toDateString(),
                    $loan->due_at?->toDateString(),
                    $loan->returned_at?->toDateString(),
                    $loan->condition_on_return,
                ]);
            }
            fclose($output);
        }, 'library-borrowing-'.today()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv']);
    }

    public function resetAction(): void
    {
        $this->reset(['selectedBookId', 'actionLoanId', 'borrowerId', 'borrowerSearch', 'issuedAt', 'dueAt', 'rejectionReason', 'returnNotes', 'actionMode']);
        $this->quantity = 1;
        $this->returnCondition = 'good';
        $this->resetValidation();
    }

    public function render()
    {
        $books = $this->bookQuery()
            ->when($this->search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query->where('name', 'like', '%'.$this->search.'%')->orWhere('author_or_brand', 'like', '%'.$this->search.'%')->orWhere('code', 'like', '%'.$this->search.'%')))
            ->when($this->categoryFilter !== '', fn (Builder $query) => $query->where('category', $this->categoryFilter))
            ->orderBy('name')->paginate(12);
        $loans = $this->filteredLoans()->with(['resource' => fn ($query) => $query->withTrashed(), 'borrower.studentRecord.baseClass'])->latest('created_at')->paginate(20, ['*'], 'loansPage');
        $settings = LibraryBorrowingSetting::forSchool((int) auth()->user()->school_id);
        $selectedBook = $this->selectedBookId ? $this->bookQuery()->find($this->selectedBookId) : null;
        $actionLoan = $this->actionLoanId ? $this->loanQuery()->with(['resource', 'borrower'])->find($this->actionLoanId) : null;
        $students = $this->staff ? User::query()->students()->activeStudents()->where('school_id', auth()->user()->school_id)
            ->when($this->borrowerSearch !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query->where('name', 'like', '%'.$this->borrowerSearch.'%')->orWhereHas('studentRecord', fn (Builder $record) => $record->where('admission_number', 'like', '%'.$this->borrowerSearch.'%'))))
            ->with(['studentRecord.baseClass'])->orderBy('name')->limit(100)->get() : collect();
        $classes = MyClass::query()->whereHas('classGroup', fn ($query) => $query->where('school_id', auth()->user()->school_id))->instructional()->orderBy('name')->get();
        $categories = $this->bookQuery()->whereNotNull('category')->distinct()->orderBy('category')->pluck('category');
        $notifications = LibraryLoanNotification::query()->where('recipient_id', auth()->id())->latest()->limit(8)->get();
        $report = $this->staff ? $this->report() : [];

        return view('livewire.resources.library-borrowing', compact('books', 'loans', 'settings', 'selectedBook', 'actionLoan', 'students', 'classes', 'categories', 'notifications', 'report'))
            ->layout('layouts.dashboard')->title($this->staff ? 'Library Borrowing Management' : 'My Library');
    }

    private function filteredLoans(): Builder
    {
        $query = $this->loanQuery();
        if (! $this->staff) {
            return $query->where('borrower_id', auth()->id());
        }

        return $query
            ->when($this->tab === 'requests' && $this->statusFilter === '', fn (Builder $query) => $query->whereIn('status', [SchoolResourceLoan::PENDING, SchoolResourceLoan::APPROVED, SchoolResourceLoan::REJECTED]))
            ->when($this->historyStudentId, fn (Builder $query) => $query->where('borrower_id', $this->historyStudentId))
            ->when($this->historyBookId, fn (Builder $query) => $query->where('school_resource_id', $this->historyBookId))
            ->when($this->search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->whereHas('borrower', fn (Builder $q) => $q->where('name', 'like', '%'.$this->search.'%'))
                ->orWhereHas('borrower.studentRecord', fn (Builder $q) => $q->where('admission_number', 'like', '%'.$this->search.'%'))
                ->orWhereHas('resource', fn (Builder $q) => $q->where('name', 'like', '%'.$this->search.'%'))))
            ->when($this->statusFilter !== '', function (Builder $query): void {
                $this->statusFilter === 'overdue'
                    ? $query->overdue()
                    : $query->where('status', $this->statusFilter);
            })
            ->when($this->classFilter !== '', fn (Builder $query) => $query->whereHas('borrower.studentRecord', fn (Builder $q) => $q->where('my_class_id', $this->classFilter)))
            ->when($this->categoryFilter !== '', fn (Builder $query) => $query->whereHas('resource', fn (Builder $q) => $q->where('category', $this->categoryFilter)))
            ->when($this->dateFrom !== '', fn (Builder $query) => $query->whereDate(DB::raw('COALESCE(issued_at, requested_at, created_at)'), '>=', $this->dateFrom))
            ->when($this->dateTo !== '', fn (Builder $query) => $query->whereDate(DB::raw('COALESCE(issued_at, requested_at, created_at)'), '<=', $this->dateTo));
    }

    private function report(): array
    {
        $base = $this->filteredLoans();
        $schoolId = (int) auth()->user()->school_id;
        $popularCounts = (clone $base)->whereNotNull('issued_at')->selectRaw('school_resource_id, SUM(quantity) as aggregate')->groupBy('school_resource_id')->orderByDesc('aggregate')->limit(5)->pluck('aggregate', 'school_resource_id');
        $popular = SchoolResource::query()->withTrashed()->whereIn('id', $popularCounts->keys())->get()->each(fn (SchoolResource $book) => $book->setAttribute('borrow_count', (int) $popularCounts[$book->id]))->sortByDesc('borrow_count')->values();
        $outstandingCounts = (clone $base)->outstanding()->selectRaw('borrower_id, SUM(quantity) as aggregate')->groupBy('borrower_id')->orderByDesc('aggregate')->limit(5)->pluck('aggregate', 'borrower_id');
        $outstandingStudents = User::query()->whereIn('id', $outstandingCounts->keys())->get()->each(fn (User $student) => $student->setAttribute('outstanding_count', (int) $outstandingCounts[$student->id]))->sortByDesc('outstanding_count')->values();

        return [
            'issued' => (clone $base)->whereNotNull('issued_at')->count(),
            'borrowed' => (clone $base)->outstanding()->sum('quantity'),
            'overdue' => (clone $base)->overdue()->sum('quantity'),
            'returned' => (clone $base)->where('status', SchoolResourceLoan::RETURNED)->count(),
            'pending' => (clone $base)->where('status', SchoolResourceLoan::PENDING)->count(),
            'available' => SchoolResource::query()->where('school_id', $schoolId)->where('type', 'library')->whereNull('archived_at')->when($this->categoryFilter !== '', fn (Builder $query) => $query->where('category', $this->categoryFilter))->sum('available_quantity'),
            'popular' => $popular,
            'outstandingStudents' => $outstandingStudents,
            'activity' => (clone $base)->whereNotNull('issued_at')->selectRaw('DATE(issued_at) as activity_date, SUM(quantity) as total')->groupBy('activity_date')->orderBy('activity_date')->limit(30)->get(),
        ];
    }

    private function bookQuery(): Builder
    {
        return SchoolResource::query()->where('school_id', auth()->user()->school_id)->where('type', 'library')->whereNull('archived_at');
    }

    private function loanQuery(): Builder
    {
        return SchoolResourceLoan::query()->whereHas('resource', fn (Builder $query) => $query->withTrashed()->where('school_id', auth()->user()->school_id)->where('type', 'library'));
    }

    private function loadSettings(): void
    {
        $settings = LibraryBorrowingSetting::forSchool((int) auth()->user()->school_id);
        $this->maximumActiveBooks = (int) ($settings->maximum_active_books ?? LibraryBorrowingSetting::DEFAULTS['maximum_active_books']);
        $this->defaultLoanDays = (int) ($settings->default_loan_days ?? LibraryBorrowingSetting::DEFAULTS['default_loan_days']);
        $this->studentRequestsEnabled = (bool) ($settings->student_requests_enabled ?? LibraryBorrowingSetting::DEFAULTS['student_requests_enabled']);
        $this->requestsRequireApproval = (bool) ($settings->requests_require_approval ?? LibraryBorrowingSetting::DEFAULTS['requests_require_approval']);
        $this->overdueNotificationsEnabled = (bool) ($settings->overdue_notifications_enabled ?? LibraryBorrowingSetting::DEFAULTS['overdue_notifications_enabled']);
    }

    private function ensureStaff(): void
    {
        abort_unless($this->staff && auth()->user()?->can('manage school resources'), 403);
    }
}
