<div class="space-y-6">
    @if (session()->has('success'))
        <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">{{ session('success') }}</div>
    @endif

    <section class="overflow-hidden rounded-3xl bg-gradient-to-br from-sky-950 via-sky-900 to-indigo-900 p-6 text-white shadow-xl">
        <div class="flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-[.24em] text-sky-200">{{ $staff ? 'Library operations' : 'Student library' }}</p>
                <h1 class="mt-2 text-3xl font-black">{{ $staff ? 'Borrowing & returns' : 'My Library' }}</h1>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-sky-100">{{ $staff ? 'Process requests, issue and return books, monitor overdue loans, and keep inventory reconciled.' : 'Discover available books, request a copy, and follow every due date and borrowing update.' }}</p>
            </div>
            <a href="{{ route('resources.index') }}" wire:navigate class="inline-flex items-center justify-center rounded-xl border border-white/20 bg-white/10 px-4 py-2 text-sm font-bold hover:bg-white/20"><i class="fas fa-boxes-stacked mr-2"></i>Resource inventory</a>
        </div>
    </section>

    @if ($notifications->isNotEmpty())
        <section class="rounded-2xl border border-sky-200 bg-sky-50 p-4">
            <div class="flex items-center justify-between gap-3"><h2 class="font-black text-sky-950"><i class="fas fa-bell mr-2"></i>Library updates</h2><button type="button" wire:click="markNotificationsRead" class="text-xs font-bold text-sky-700">Mark all read</button></div>
            <div class="mt-3 grid gap-2 md:grid-cols-2">@foreach ($notifications as $notification)<div class="rounded-xl bg-white p-3 text-sm {{ $notification->read_at ? 'opacity-70' : 'ring-1 ring-sky-200' }}"><p class="font-bold text-slate-900">{{ $notification->title }}</p><p class="mt-1 text-xs text-slate-600">{{ $notification->message }}</p></div>@endforeach</div>
        </section>
    @endif

    <nav aria-label="Library sections" class="flex gap-2 overflow-x-auto rounded-2xl border border-slate-200 bg-white p-2 shadow-sm">
        @foreach ($staff ? ['requests' => 'Requests', 'catalogue' => 'Catalogue & issue', 'loans' => 'All loans', 'reports' => 'Reports', 'settings' => 'Settings'] : ['catalogue' => 'Browse books', 'my-library' => 'My borrowing'] as $value => $label)
            <button type="button" wire:click="$set('tab', '{{ $value }}')" class="whitespace-nowrap rounded-xl px-4 py-2 text-sm font-bold {{ $tab === $value ? 'bg-sky-700 text-white shadow' : 'text-slate-600 hover:bg-slate-100' }}">{{ $label }}</button>
        @endforeach
    </nav>

    @if ($staff && in_array($tab, ['requests', 'loans', 'reports'], true))
        <section class="grid gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm md:grid-cols-2 xl:grid-cols-7">
            <label class="xl:col-span-2"><span class="mb-1 block text-xs font-bold uppercase tracking-wide text-slate-500">Search</span><input type="search" wire:model.live.debounce.300ms="search" placeholder="Student, admission no. or title" class="w-full rounded-xl border-slate-300 text-sm"></label>
            <label><span class="mb-1 block text-xs font-bold uppercase tracking-wide text-slate-500">Status</span><select wire:model.live="statusFilter" class="w-full rounded-xl border-slate-300 text-sm"><option value="">All statuses</option>@foreach (['pending','approved','borrowed','overdue','returned','rejected'] as $status)<option value="{{ $status }}">{{ ucfirst($status) }}</option>@endforeach</select></label>
            <label><span class="mb-1 block text-xs font-bold uppercase tracking-wide text-slate-500">Class</span><select wire:model.live="classFilter" class="w-full rounded-xl border-slate-300 text-sm"><option value="">All classes</option>@foreach ($classes as $class)<option value="{{ $class->id }}">{{ $class->name }}</option>@endforeach</select></label>
            <label><span class="mb-1 block text-xs font-bold uppercase tracking-wide text-slate-500">Category</span><select wire:model.live="categoryFilter" class="w-full rounded-xl border-slate-300 text-sm"><option value="">All categories</option>@foreach ($categories as $category)<option value="{{ $category }}">{{ $category }}</option>@endforeach</select></label>
            <label><span class="mb-1 block text-xs font-bold uppercase tracking-wide text-slate-500">From</span><input type="date" wire:model.live="dateFrom" class="w-full rounded-xl border-slate-300 text-sm"></label>
            <label><span class="mb-1 block text-xs font-bold uppercase tracking-wide text-slate-500">To</span><input type="date" wire:model.live="dateTo" class="w-full rounded-xl border-slate-300 text-sm"></label>
        </section>
        @if($historyStudentId || $historyBookId)<div class="flex items-center justify-between gap-3 rounded-xl border border-indigo-200 bg-indigo-50 px-4 py-3 text-sm"><p class="font-bold text-indigo-900"><i class="fas fa-clock-rotate-left mr-2"></i>Showing one {{ $historyStudentId ? 'student' : 'book' }} borrowing history.</p><button type="button" wire:click="clearHistory" class="font-bold text-indigo-700">Clear history filter</button></div>@endif
    @endif

    @if ($tab === 'catalogue')
        <section class="space-y-4">
            <div class="grid gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm md:grid-cols-[1fr_16rem]">
                <label><span class="sr-only">Search catalogue</span><input type="search" wire:model.live.debounce.300ms="search" placeholder="Search title, author, ISBN or code" class="w-full rounded-xl border-slate-300"></label>
                <label><span class="sr-only">Filter category</span><select wire:model.live="categoryFilter" class="w-full rounded-xl border-slate-300"><option value="">All categories</option>@foreach ($categories as $category)<option value="{{ $category }}">{{ $category }}</option>@endforeach</select></label>
            </div>
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                @forelse ($books as $book)
                    <article class="flex flex-col rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
                        <div class="flex gap-4">
                            <div class="flex h-24 w-16 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-gradient-to-br from-sky-100 to-indigo-100 text-2xl text-sky-700">@if($book->cover_image_path)<img src="{{ str_starts_with($book->cover_image_path, 'http') ? $book->cover_image_path : asset('storage/'.$book->cover_image_path) }}" alt="Cover of {{ $book->name }}" class="h-full w-full object-cover">@else<i class="fas fa-book"></i>@endif</div>
                            <div class="min-w-0"><p class="text-xs font-bold uppercase tracking-wide text-sky-700">{{ $book->category ?: 'Uncategorised' }}</p><h2 class="mt-1 line-clamp-2 text-lg font-black text-slate-950">{{ $book->name }}</h2><p class="mt-1 text-sm text-slate-500">{{ $book->author_or_brand ?: 'Author not recorded' }}</p><p class="mt-2 text-xs font-bold {{ $book->available_quantity > 0 ? 'text-emerald-700' : 'text-red-700' }}">{{ $book->available_quantity }} of {{ $book->quantity }} available</p></div>
                        </div>
                        <p class="mt-4 line-clamp-3 text-sm leading-6 text-slate-600">{{ $book->description ?: $book->notes ?: 'No description has been added yet.' }}</p>
                        <div class="mt-auto flex gap-2 pt-4"><button type="button" wire:click="showBook({{ $book->id }})" class="flex-1 rounded-xl border border-slate-300 px-3 py-2 text-sm font-bold text-slate-700">Details</button>@if($staff)<button type="button" wire:click="viewBookHistory({{ $book->id }})" class="rounded-xl border border-indigo-200 px-3 py-2 text-sm font-bold text-indigo-700" title="Book borrowing history"><i class="fas fa-clock-rotate-left"></i></button><button type="button" wire:click="beginIssueBook({{ $book->id }})" @disabled($book->available_quantity < 1) class="flex-1 rounded-xl bg-emerald-700 px-3 py-2 text-sm font-bold text-white disabled:cursor-not-allowed disabled:opacity-40">Issue</button>@elseif($studentRequestsEnabled)<button type="button" wire:click="requestBook({{ $book->id }})" wire:confirm="Request this book from the library?" wire:loading.attr="disabled" @disabled($book->available_quantity < 1) class="flex-1 rounded-xl bg-sky-700 px-3 py-2 text-sm font-bold text-white disabled:cursor-not-allowed disabled:opacity-40"><span wire:loading.remove wire:target="requestBook({{ $book->id }})">Request</span><span wire:loading wire:target="requestBook({{ $book->id }})">Sending…</span></button>@endif</div>
                    </article>
                @empty
                    <div class="sm:col-span-2 xl:col-span-3 rounded-2xl border border-dashed border-slate-300 bg-white py-16 text-center"><i class="fas fa-book-open text-4xl text-slate-300"></i><p class="mt-3 font-bold text-slate-700">No matching library books</p><p class="mt-1 text-sm text-slate-500">Try a different title, author, code, or category.</p></div>
                @endforelse
            </div>
            {{ $books->links() }}
        </section>
    @endif

    @if ($tab === 'my-library')
        @php
            $current = $loans->getCollection()->whereIn('status', ['pending','approved','borrowed']);
            $overdueCount = $current->where('display_status', 'overdue')->count();
        @endphp
        <section class="grid gap-4 sm:grid-cols-3"><div class="rounded-2xl border bg-white p-5"><p class="text-xs font-bold uppercase text-slate-500">Current & pending</p><p class="mt-2 text-3xl font-black">{{ $current->count() }}</p></div><div class="rounded-2xl border bg-white p-5"><p class="text-xs font-bold uppercase text-slate-500">Overdue</p><p class="mt-2 text-3xl font-black text-red-700">{{ $overdueCount }}</p></div><div class="rounded-2xl border bg-white p-5"><p class="text-xs font-bold uppercase text-slate-500">Borrowing limit</p><p class="mt-2 text-3xl font-black">{{ $maximumActiveBooks }}</p></div></section>
        @include('livewire.resources.partials.library-loans-table', ['studentView' => true])
    @endif

    @if ($staff && in_array($tab, ['requests', 'loans'], true))
        @if($tab === 'requests')
            <div class="grid gap-4 sm:grid-cols-3"><div class="rounded-2xl border bg-white p-5"><p class="text-xs font-bold uppercase text-slate-500">Pending</p><p class="mt-2 text-3xl font-black text-amber-700">{{ (clone $loans->getCollection())->where('status','pending')->count() }}</p></div><div class="rounded-2xl border bg-white p-5"><p class="text-xs font-bold uppercase text-slate-500">Approved to issue</p><p class="mt-2 text-3xl font-black text-sky-700">{{ (clone $loans->getCollection())->where('status','approved')->count() }}</p></div><div class="rounded-2xl border bg-white p-5"><p class="text-xs font-bold uppercase text-slate-500">Overdue shown</p><p class="mt-2 text-3xl font-black text-red-700">{{ $loans->getCollection()->where('display_status','overdue')->count() }}</p></div></div>
        @endif
        @include('livewire.resources.partials.library-loans-table', ['studentView' => false])
    @endif

    @if ($staff && $tab === 'reports')
        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-6">@foreach(['issued'=>'Total issued','borrowed'=>'Currently borrowed','available'=>'Available copies','overdue'=>'Overdue','returned'=>'Returned','pending'=>'Pending'] as $key=>$label)<div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><p class="text-xs font-bold uppercase leading-5 text-slate-500">{{ $label }}</p><p class="mt-2 text-3xl font-black {{ $key === 'overdue' ? 'text-red-700' : 'text-slate-950' }}">{{ $report[$key] }}</p></div>@endforeach</section>
        <div class="flex justify-end"><button type="button" wire:click="exportCsv" class="rounded-xl bg-emerald-700 px-4 py-2 text-sm font-bold text-white"><i class="fas fa-file-csv mr-2"></i>Export filtered CSV</button></div>
        <section class="grid gap-5 lg:grid-cols-2"><div class="rounded-2xl border bg-white p-5"><h2 class="font-black">Most borrowed books</h2><div class="mt-3 divide-y">@forelse($report['popular'] as $book)<div class="flex justify-between gap-3 py-3 text-sm"><span class="font-semibold">{{ $book->name }}</span><span class="font-black text-sky-700">{{ $book->borrow_count }}</span></div>@empty<p class="py-8 text-center text-sm text-slate-500">No issue history yet.</p>@endforelse</div></div><div class="rounded-2xl border bg-white p-5"><h2 class="font-black">Students with outstanding books</h2><div class="mt-3 divide-y">@forelse($report['outstandingStudents'] as $student)<div class="flex justify-between gap-3 py-3 text-sm"><span class="font-semibold">{{ $student->name }}</span><span class="font-black text-amber-700">{{ $student->outstanding_count }}</span></div>@empty<p class="py-8 text-center text-sm text-slate-500">No outstanding books.</p>@endforelse</div></div></section>
        <section class="rounded-2xl border bg-white p-5"><h2 class="font-black">Borrowing activity over time</h2><div class="mt-4 flex min-h-40 items-end gap-2 overflow-x-auto" aria-label="Borrowing activity chart">@forelse($report['activity'] as $point)<div class="flex min-w-12 flex-1 flex-col items-center gap-2"><span class="text-xs font-bold">{{ $point->total }}</span><div class="w-full rounded-t-lg bg-sky-600" style="height: {{ max(12, min(120, (int)$point->total * 12)) }}px"></div><span class="text-[10px] text-slate-500">{{ \Carbon\Carbon::parse($point->activity_date)->format('d M') }}</span></div>@empty<p class="m-auto text-sm text-slate-500">No activity in this filter period.</p>@endforelse</div></section>
    @endif

    @if ($staff && $tab === 'settings')
        <section class="mx-auto max-w-3xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm"><h2 class="text-xl font-black">Borrowing rules</h2><p class="mt-1 text-sm text-slate-500">These school-wide values control both student requests and staff issue validation.</p><form wire:submit="saveSettings" class="mt-6 grid gap-5 md:grid-cols-2"><label><span class="mb-1 block text-sm font-bold">Maximum active books per student</span><input type="number" min="1" max="50" wire:model="maximumActiveBooks" class="w-full rounded-xl border-slate-300">@error('maximumActiveBooks')<span class="text-xs text-red-600">{{ $message }}</span>@enderror</label><label><span class="mb-1 block text-sm font-bold">Default loan duration (days)</span><input type="number" min="1" max="365" wire:model="defaultLoanDays" class="w-full rounded-xl border-slate-300">@error('defaultLoanDays')<span class="text-xs text-red-600">{{ $message }}</span>@enderror</label><label class="flex items-start gap-3 rounded-xl bg-slate-50 p-4"><input type="checkbox" wire:model="studentRequestsEnabled" class="mt-1 rounded text-sky-700"><span><strong class="block">Allow student requests</strong><small class="text-slate-500">Students may request available books from their portal.</small></span></label><label class="flex items-start gap-3 rounded-xl bg-slate-50 p-4"><input type="checkbox" wire:model="requestsRequireApproval" class="mt-1 rounded text-sky-700"><span><strong class="block">Require staff approval</strong><small class="text-slate-500">Requests remain pending until library staff approve them.</small></span></label><label class="flex items-start gap-3 rounded-xl bg-slate-50 p-4 md:col-span-2"><input type="checkbox" wire:model="overdueNotificationsEnabled" class="mt-1 rounded text-sky-700"><span><strong class="block">Due and overdue notifications</strong><small class="text-slate-500">The scheduled library reminder task may create one due-soon and one overdue alert per loan.</small></span></label><div class="md:col-span-2 flex justify-end"><button class="rounded-xl bg-sky-700 px-5 py-2.5 font-bold text-white" wire:loading.attr="disabled"><span wire:loading.remove>Save settings</span><span wire:loading>Saving…</span></button></div></form></section>
    @endif

    @if ($selectedBook && $actionMode === '')
        <section class="rounded-2xl border border-sky-200 bg-sky-50 p-5"><div class="flex items-start justify-between gap-4"><div><p class="text-xs font-bold uppercase text-sky-700">Book details</p><h2 class="mt-1 text-xl font-black">{{ $selectedBook->name }}</h2><p class="mt-1 text-sm text-slate-600">{{ $selectedBook->author_or_brand ?: 'Author not recorded' }} · {{ $selectedBook->category ?: 'Uncategorised' }} · {{ $selectedBook->code ?: 'No ISBN/code' }}</p><p class="mt-4 max-w-3xl text-sm leading-6 text-slate-700">{{ $selectedBook->description ?: $selectedBook->notes ?: 'No description has been added.' }}</p></div><button type="button" wire:click="$set('selectedBookId', null)" aria-label="Close details" class="rounded-lg bg-white px-3 py-2 text-slate-500">×</button></div></section>
    @endif

    @if ($staff && $selectedBook && $actionMode === 'issue')
        <div class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-slate-950/60 p-4 backdrop-blur-sm" role="dialog" aria-modal="true" aria-labelledby="confirm-library-issue-title" x-data x-on:keydown.escape.window="$wire.resetAction()" wire:key="library-issue-modal-{{ $selectedBook->id }}">
            <button type="button" class="absolute inset-0 cursor-default" wire:click="resetAction" aria-label="Close issue dialog"></button>
            <section class="relative z-10 w-full max-w-5xl rounded-2xl border border-emerald-200 bg-white p-5 shadow-2xl sm:p-6">
                <div class="flex justify-between gap-3"><div><p class="text-xs font-bold uppercase tracking-wide text-emerald-700">Confirm issue</p><h2 id="confirm-library-issue-title" class="mt-1 text-xl font-black">{{ $selectedBook->name }}</h2></div><button type="button" wire:click="resetAction" class="rounded-lg p-2 text-xl leading-none text-slate-500 hover:bg-slate-100" aria-label="Close">×</button></div>
                <form wire:submit="issue" class="mt-5 grid gap-4 md:grid-cols-6">
                    <label><span class="mb-1 block text-xs font-bold">Find student</span><input type="search" wire:model.live.debounce.250ms="borrowerSearch" placeholder="Name or admission no." class="w-full rounded-xl border-slate-300"></label>
                    <label class="md:col-span-2"><span class="mb-1 block text-xs font-bold">Student</span><select wire:model="borrowerId" class="w-full rounded-xl border-slate-300"><option value="">Select student</option>@foreach($students as $student)<option value="{{ $student->id }}">{{ $student->name }} · {{ $student->studentRecord?->admission_number }} · {{ $student->studentRecord?->baseClass?->name }}</option>@endforeach</select>@error('borrowerId')<span class="text-xs text-red-600">{{ $message }}</span>@enderror</label>
                    <label><span class="mb-1 block text-xs font-bold">Quantity</span><input type="number" min="1" max="{{ $selectedBook->available_quantity }}" wire:model="quantity" class="w-full rounded-xl border-slate-300">@error('quantity')<span class="text-xs text-red-600">{{ $message }}</span>@enderror</label>
                    <label><span class="mb-1 block text-xs font-bold">Borrowed on</span><input type="date" wire:model="issuedAt" class="w-full rounded-xl border-slate-300"></label>
                    <label><span class="mb-1 block text-xs font-bold">Expected return</span><input type="date" wire:model="dueAt" class="w-full rounded-xl border-slate-300">@error('dueAt')<span class="text-xs text-red-600">{{ $message }}</span>@enderror</label>
                    <div class="flex justify-end gap-2 md:col-span-6"><button type="button" wire:click="resetAction" class="rounded-xl border border-slate-300 px-4 py-2 font-bold">Cancel</button><button wire:confirm="Issue this book and reduce available inventory?" wire:loading.attr="disabled" class="rounded-xl bg-emerald-700 px-5 py-2 font-bold text-white"><span wire:loading.remove>Issue book</span><span wire:loading>Issuing…</span></button></div>
                </form>
            </section>
        </div>
    @endif

    @if ($staff && $actionLoan && $actionMode === 'reject')
        <section class="rounded-2xl border border-red-200 bg-red-50 p-5"><h2 class="font-black text-red-950">Reject request for {{ $actionLoan->resource->name }}</h2><form wire:submit="reject" class="mt-3 flex flex-col gap-3 sm:flex-row"><label class="flex-1"><span class="sr-only">Reason</span><textarea wire:model="rejectionReason" rows="2" placeholder="Give the student a clear reason" class="w-full rounded-xl border-red-300"></textarea>@error('rejectionReason')<span class="text-xs text-red-700">{{ $message }}</span>@enderror</label><div class="flex items-end gap-2"><button type="button" wire:click="resetAction" class="rounded-xl border px-4 py-2 font-bold">Cancel</button><button class="rounded-xl bg-red-700 px-4 py-2 font-bold text-white">Reject</button></div></form></section>
    @endif

    @if ($staff && $actionLoan && $actionMode === 'return')
        <section class="rounded-2xl border border-emerald-200 bg-emerald-50 p-5"><h2 class="font-black text-emerald-950">Record return · {{ $actionLoan->resource->name }}</h2><form wire:submit="recordReturn" class="mt-3 grid gap-3 md:grid-cols-[14rem_1fr_auto]"><label><span class="mb-1 block text-xs font-bold">Return condition</span><select wire:model="returnCondition" class="w-full rounded-xl border-emerald-300"><option value="good">Good — restore stock</option><option value="fair">Fair — restore stock</option><option value="damaged">Damaged — do not restore</option><option value="lost">Lost — do not restore</option></select></label><label><span class="mb-1 block text-xs font-bold">Notes</span><input wire:model="returnNotes" placeholder="Optional condition or return note" class="w-full rounded-xl border-emerald-300"></label><div class="flex items-end gap-2"><button type="button" wire:click="resetAction" class="rounded-xl border px-4 py-2 font-bold">Cancel</button><button wire:confirm="Record this return? This action cannot be repeated." class="rounded-xl bg-emerald-700 px-4 py-2 font-bold text-white">Confirm return</button></div></form></section>
    @endif

    @if ($staff && $actionLoan && $actionMode === 'edit')
        <section class="rounded-2xl border border-sky-200 bg-sky-50 p-5"><h2 class="font-black text-sky-950">Edit borrowing dates · {{ $actionLoan->resource->name }}</h2><form wire:submit="saveLoanEdit" class="mt-3 grid gap-3 sm:grid-cols-[1fr_1fr_auto]"><label><span class="mb-1 block text-xs font-bold">Borrowed on</span><input type="date" wire:model="issuedAt" class="w-full rounded-xl border-sky-300"></label><label><span class="mb-1 block text-xs font-bold">Expected return</span><input type="date" wire:model="dueAt" class="w-full rounded-xl border-sky-300">@error('dueAt')<span class="text-xs text-red-600">{{ $message }}</span>@enderror</label><div class="flex items-end gap-2"><button type="button" wire:click="resetAction" class="rounded-xl border px-4 py-2 font-bold">Cancel</button><button class="rounded-xl bg-sky-700 px-4 py-2 font-bold text-white">Save dates</button></div></form></section>
    @endif
</div>
