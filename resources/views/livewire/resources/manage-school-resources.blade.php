<div class="space-y-6">
    @if (session('success'))<div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-bold text-emerald-800">{{ session('success') }}</div>@endif
    @error('archive')<div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm font-bold text-red-700">{{ $message }}</div>@enderror

    <section class="rounded-2xl bg-slate-950 p-6 text-white shadow-sm sm:p-8">
        <div class="flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
            <div><p class="text-xs font-black uppercase tracking-[0.2em] text-cyan-300">School operations</p><h1 class="mt-2 text-3xl font-black">Library, inventory & assets</h1><p class="mt-2 max-w-2xl text-sm leading-6 text-slate-300">Maintain stock, locations, condition, loans, and complete return history.</p></div>
            @if($canManage)<button type="button" wire:click="create" class="rounded-xl bg-cyan-700 px-5 py-3 text-sm font-black text-white hover:bg-cyan-600"><i class="fas fa-plus mr-2"></i>Add resource</button>@endif
        </div>
        <div class="mt-6 grid gap-3 md:grid-cols-[1fr_auto]">
            <input type="search" wire:model.live.debounce.300ms="search" placeholder="Search name, code, or category" class="rounded-xl border-slate-700 bg-slate-900 text-sm text-white placeholder:text-slate-400">
            <div class="inline-flex rounded-xl bg-slate-800 p-1">@foreach(['library'=>'Library','inventory'=>'Inventory','asset'=>'Assets'] as $value=>$label)<button type="button" wire:click="$set('type','{{ $value }}')" class="rounded-lg px-4 py-2 text-sm font-black {{ $type===$value?'bg-white text-slate-950':'text-slate-300' }}">{{ $label }}</button>@endforeach</div>
        </div>
    </section>

    @if($canManage && $showForm)
        <section class="rounded-2xl border border-cyan-200 bg-white p-5 shadow-sm sm:p-6">
            <div class="flex items-center justify-between"><div><h2 class="text-xl font-black">{{ $editingId ? 'Edit resource' : 'Add resource' }}</h2><p class="mt-1 text-sm text-slate-500">Available stock is calculated from the total minus active loans.</p></div><button type="button" wire:click="cancelForms" aria-label="Close resource form" class="rounded-lg border px-3 py-2"><i class="fas fa-times"></i></button></div>
            <form wire:submit="save" class="mt-5 grid gap-4 md:grid-cols-3">
                <label><span class="text-sm font-bold">Name</span><input wire:model="name" class="mt-1 w-full rounded-xl border-slate-300"></label>
                <label><span class="text-sm font-bold">Code / ISBN / Tag</span><input wire:model="code" class="mt-1 w-full rounded-xl border-slate-300"></label>
                <label><span class="text-sm font-bold">Category</span><input wire:model="category" class="mt-1 w-full rounded-xl border-slate-300"></label>
                <label><span class="text-sm font-bold">{{ $type==='library'?'Author / Publisher':'Brand / Model' }}</span><input wire:model="authorOrBrand" class="mt-1 w-full rounded-xl border-slate-300"></label>
                <label><span class="text-sm font-bold">Location</span><input wire:model="location" class="mt-1 w-full rounded-xl border-slate-300"></label>
                <label><span class="text-sm font-bold">Condition</span><select wire:model="condition" class="mt-1 w-full rounded-xl border-slate-300">@foreach(['new','good','fair','poor','damaged','retired'] as $value)<option value="{{ $value }}">{{ ucfirst($value) }}</option>@endforeach</select></label>
                <label><span class="text-sm font-bold">Total quantity</span><input type="number" min="1" wire:model="quantity" class="mt-1 w-full rounded-xl border-slate-300"></label>
                <label><span class="text-sm font-bold">Unit cost</span><input type="number" min="0" step="0.01" wire:model="unitCost" class="mt-1 w-full rounded-xl border-slate-300"></label>
                <label><span class="text-sm font-bold">Acquired on</span><input type="date" wire:model="acquiredOn" class="mt-1 w-full rounded-xl border-slate-300"></label>
                <label class="md:col-span-3"><span class="text-sm font-bold">Internal notes</span><textarea wire:model="notes" rows="3" class="mt-1 w-full rounded-xl border-slate-300"></textarea></label>
                <div class="md:col-span-3">@foreach(['name','code','category','authorOrBrand','location','condition','quantity','unitCost','acquiredOn','notes'] as $field)@error($field)<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror @endforeach</div>
                <div class="flex justify-end gap-2 md:col-span-3"><button type="button" wire:click="cancelForms" class="rounded-xl border px-5 py-3 text-sm font-bold">Cancel</button><button class="rounded-xl bg-cyan-700 px-5 py-3 text-sm font-black text-white">Save resource</button></div>
            </form>
        </section>
    @endif

    @if($canManage && $loanResourceId)
        <section class="rounded-2xl border border-emerald-200 bg-emerald-50 p-5"><h2 class="text-lg font-black text-emerald-950">Issue resource</h2><form wire:submit="issue" class="mt-4 grid gap-3 md:grid-cols-4"><select wire:model="borrowerId" class="rounded-xl border-emerald-300"><option value="">Select active borrower</option>@foreach($borrowers as $borrower)<option value="{{ $borrower->id }}">{{ $borrower->name }}</option>@endforeach</select><input type="number" min="1" wire:model="loanQuantity" class="rounded-xl border-emerald-300" aria-label="Loan quantity"><input type="date" wire:model="dueAt" class="rounded-xl border-emerald-300" aria-label="Due date"><button class="rounded-xl bg-emerald-700 px-4 py-2 font-black text-white">Confirm issue</button></form>@error('borrowerId')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror @error('loanQuantity')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror @error('dueAt')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror<button type="button" wire:click="cancelForms" class="mt-3 text-sm font-bold text-emerald-900 underline">Cancel</button></section>
    @endif

    @if($canManage && $returnLoanId)
        <section class="rounded-2xl border border-amber-200 bg-amber-50 p-5"><h2 class="text-lg font-black text-amber-950">Record return</h2><form wire:submit="recordReturn" class="mt-4 grid gap-3 md:grid-cols-[220px_1fr_auto]"><select wire:model="returnCondition" class="rounded-xl border-amber-300">@foreach(['new','good','fair','poor','damaged'] as $value)<option value="{{ $value }}">{{ ucfirst($value) }}</option>@endforeach</select><input wire:model="returnNotes" class="rounded-xl border-amber-300" placeholder="Optional return note"><button class="rounded-xl bg-amber-700 px-5 py-2 font-black text-white">Complete return</button></form>@error('returnLoanId')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror<button type="button" wire:click="cancelForms" class="mt-3 text-sm font-bold text-amber-900 underline">Cancel</button></section>
    @endif

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto"><table class="min-w-full divide-y divide-slate-200"><thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500"><tr><th class="px-4 py-3">Resource</th><th class="px-4 py-3">Location</th><th class="px-4 py-3">Condition</th><th class="px-4 py-3">Available</th>@if($canManage)<th class="px-4 py-3 text-right">Actions</th>@endif</tr></thead><tbody class="divide-y divide-slate-100">
            @forelse($items as $item)<tr><td class="px-4 py-3"><p class="font-black text-slate-900">{{ $item->name }}</p><p class="text-xs text-slate-500">{{ $item->code ?: 'No code' }} · {{ $item->category ?: 'Uncategorised' }}@if($item->author_or_brand) · {{ $item->author_or_brand }}@endif</p></td><td class="px-4 py-3 text-sm text-slate-600">{{ $item->location ?: '—' }}</td><td class="px-4 py-3"><span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-bold text-slate-700">{{ ucfirst($item->condition) }}</span></td><td class="px-4 py-3 text-sm"><strong>{{ $item->available_quantity }}</strong> / {{ $item->quantity }}</td>@if($canManage)<td class="px-4 py-3"><div class="flex justify-end gap-2">@if($item->available_quantity>0 && in_array($item->condition,['new','good','fair'],true))<button type="button" wire:click="beginLoan({{ $item->id }})" class="rounded-lg border border-emerald-200 px-3 py-1.5 text-xs font-black text-emerald-700">Issue</button>@endif<button type="button" wire:click="edit({{ $item->id }})" class="rounded-lg border border-cyan-200 px-3 py-1.5 text-xs font-black text-cyan-700">Edit</button><button type="button" wire:click="archive({{ $item->id }})" wire:confirm="Archive this resource? Loan history will be retained." class="rounded-lg border border-red-200 px-3 py-1.5 text-xs font-black text-red-700">Archive</button></div></td>@endif</tr>@empty<tr><td colspan="5" class="px-4 py-12 text-center text-sm text-slate-500">No persisted resources found in this section.</td></tr>@endforelse
        </tbody></table></div><div class="border-t p-4">{{ $items->links() }}</div>
    </section>

    @if($canManage && $activeLoans->isNotEmpty())
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><h2 class="text-lg font-black">Active loans & allocations</h2><div class="mt-3 divide-y">@foreach($activeLoans as $loan)<div class="flex flex-col gap-3 py-4 sm:flex-row sm:items-center sm:justify-between"><div><p class="font-bold">{{ $loan->resource->name }} <span class="text-slate-400">× {{ $loan->quantity }}</span></p><p class="text-xs {{ $loan->due_at?->isPast() ? 'font-bold text-red-600':'text-slate-500' }}">{{ $loan->borrower->name }} · Due {{ $loan->due_at?->format('j M Y') ?? 'not set' }}{{ $loan->due_at?->isPast() ? ' · Overdue':'' }}</p></div><button type="button" wire:click="beginReturn({{ $loan->id }})" class="w-fit rounded-lg border border-emerald-200 px-3 py-2 text-xs font-black text-emerald-700">Record return</button></div>@endforeach</div></section>
    @endif
</div>
