<div class="space-y-6">
    @if(session()->has('success'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">{{ session('success') }}</div>
    @endif

    <section class="overflow-hidden rounded-2xl bg-slate-950 px-6 py-7 text-white shadow-sm">
        <div class="flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.2em] text-violet-300">{{ auth()->user()?->school?->name ?? config('app.name') }} Personalised Learning</p>
                <h1 class="mt-2 text-3xl font-black">Every learner is different.</h1>
                <p class="mt-2 max-w-3xl text-sm leading-6 text-slate-300">Every learning journey should be different. Discover structured reinforcement, enrichment and individual learning support within your school community.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('personalised-learning.requests') }}" class="rounded-xl border border-white/20 bg-white/10 px-4 py-3 text-sm font-bold text-white hover:bg-white/15"><i class="fas fa-clipboard-check mr-2"></i>Learning requests</a>
                <a href="{{ route('personalised-learning.plans') }}" class="rounded-xl border border-white/20 bg-white/10 px-4 py-3 text-sm font-bold text-white hover:bg-white/15"><i class="fas fa-list-check mr-2"></i>Learning plans</a>
                <a href="{{ route('personalised-learning.courses') }}" class="rounded-xl border border-white/20 bg-white/10 px-4 py-3 text-sm font-bold text-white hover:bg-white/15"><i class="fas fa-layer-group mr-2"></i>Courses</a>
                <a href="{{ route('personalised-learning.delivery') }}" class="rounded-xl border border-white/20 bg-white/10 px-4 py-3 text-sm font-bold text-white hover:bg-white/15"><i class="fas fa-calendar-check mr-2"></i>Delivery</a>
                <a href="{{ route('personalised-learning.progress') }}" class="rounded-xl border border-white/20 bg-white/10 px-4 py-3 text-sm font-bold text-white hover:bg-white/15"><i class="fas fa-chart-line mr-2"></i>Progress</a>
                <a href="{{ route('personalised-learning.ai') }}" class="rounded-xl border border-white/20 bg-white/10 px-4 py-3 text-sm font-bold text-white hover:bg-white/15"><i class="fas fa-wand-magic-sparkles mr-2"></i>Learning AI</a>
                <a href="{{ route('personalised-learning.operations') }}" class="rounded-xl border border-white/20 bg-white/10 px-4 py-3 text-sm font-bold text-white hover:bg-white/15"><i class="fas fa-award mr-2"></i>Finance & outcomes</a>
                @if($canManage)
                    <button type="button" wire:click="openPathwayForm" class="rounded-xl border border-white/20 bg-white/10 px-4 py-3 text-sm font-bold text-white hover:bg-white/15"><i class="fas fa-route mr-2"></i>New pathway</button>
                    <button type="button" wire:click="openProgrammeForm" class="rounded-xl bg-violet-600 px-4 py-3 text-sm font-bold text-white hover:bg-violet-500"><i class="fas fa-plus mr-2"></i>New programme</button>
                @endif
            </div>
        </div>
    </section>

    <section class="grid gap-4 md:grid-cols-3">
        @foreach($pathways as $pathway)
            @php $tone = ['blue' => 'border-blue-200 bg-blue-50 text-blue-800', 'violet' => 'border-violet-200 bg-violet-50 text-violet-800', 'emerald' => 'border-emerald-200 bg-emerald-50 text-emerald-800', 'amber' => 'border-amber-200 bg-amber-50 text-amber-800', 'rose' => 'border-rose-200 bg-rose-50 text-rose-800', 'slate' => 'border-slate-200 bg-slate-50 text-slate-800'][$pathway->colour] ?? 'border-violet-200 bg-violet-50 text-violet-800'; @endphp
            <article class="rounded-2xl border p-5 {{ $tone }} {{ !$pathway->is_active ? 'opacity-60' : '' }}">
                <div class="flex items-start justify-between gap-3"><span class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/80"><i class="{{ $pathway->icon }}"></i></span>@if($canManage)<button type="button" wire:click="editPathway({{ $pathway->id }})" class="rounded-lg bg-white/70 px-2.5 py-1.5 text-xs font-bold">Edit</button>@endif</div>
                <h2 class="mt-4 font-black">{{ $pathway->name }}</h2>
                <p class="mt-2 text-sm leading-6 opacity-85">{{ $pathway->description }}</p>
                @if(!$pathway->is_active)<span class="mt-3 inline-flex rounded-full bg-white/70 px-2.5 py-1 text-xs font-bold">Inactive</span>@endif
            </article>
        @endforeach
    </section>

    @if($canManage && $showPathwayForm)
        <section class="rounded-2xl border border-violet-200 bg-white p-6 shadow-sm">
            <div class="flex items-start justify-between gap-3"><div><h2 class="text-xl font-black text-slate-900">{{ $editingPathwayId ? 'Edit pathway' : 'Create pathway' }}</h2><p class="mt-1 text-sm text-slate-500">Pathways organise the purpose and type of personalised learning.</p></div><button type="button" wire:click="$set('showPathwayForm', false)" class="text-slate-400"><i class="fas fa-times"></i></button></div>
            <form wire:submit="savePathway" class="mt-5 grid gap-4 md:grid-cols-2">
                <label><span class="mb-1.5 block text-sm font-semibold text-slate-700">Name</span><input wire:model="pathwayName" class="w-full rounded-xl border-slate-300 text-sm">@error('pathwayName')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror</label>
                <label><span class="mb-1.5 block text-sm font-semibold text-slate-700">Colour</span><select wire:model="pathwayColour" class="w-full rounded-xl border-slate-300 text-sm">@foreach(['blue','violet','emerald','amber','rose','slate'] as $colour)<option value="{{ $colour }}">{{ str($colour)->title() }}</option>@endforeach</select></label>
                <label><span class="mb-1.5 block text-sm font-semibold text-slate-700">Font Awesome icon class</span><input wire:model="pathwayIcon" class="w-full rounded-xl border-slate-300 text-sm" placeholder="fas fa-route">@error('pathwayIcon')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror</label>
                <label class="flex items-center gap-3 self-end rounded-xl border border-slate-200 p-3 text-sm font-semibold text-slate-700"><input type="checkbox" wire:model="pathwayActive" class="rounded text-violet-600">Available for programme setup</label>
                <label class="md:col-span-2"><span class="mb-1.5 block text-sm font-semibold text-slate-700">Description</span><textarea rows="3" wire:model="pathwayDescription" class="w-full rounded-xl border-slate-300 text-sm"></textarea>@error('pathwayDescription')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror</label>
                <div class="md:col-span-2 flex justify-end"><button class="rounded-xl bg-violet-700 px-5 py-2.5 text-sm font-bold text-white">{{ $editingPathwayId ? 'Save changes' : 'Create pathway' }}</button></div>
            </form>
        </section>
    @endif

    @if($canManage && $showProgrammeForm)
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="flex items-start justify-between gap-3"><div><h2 class="text-xl font-black text-slate-900">{{ $editingProgrammeId ? 'Edit programme' : 'Create programme' }}</h2><p class="mt-1 text-sm text-slate-500">Programmes remain drafts until an authorised manager activates them.</p></div><button type="button" wire:click="$set('showProgrammeForm', false)" class="text-slate-400"><i class="fas fa-times"></i></button></div>
            <form wire:submit="saveProgramme" class="mt-5 grid gap-5 md:grid-cols-2">
                <label><span class="mb-1.5 block text-sm font-semibold text-slate-700">Programme code</span><input wire:model="code" class="w-full rounded-xl border-slate-300 text-sm" placeholder="WSPL-MATH-01">@error('code')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror</label>
                <label><span class="mb-1.5 block text-sm font-semibold text-slate-700">Programme name</span><input wire:model="name" class="w-full rounded-xl border-slate-300 text-sm">@error('name')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror</label>
                <label class="md:col-span-2"><span class="mb-1.5 block text-sm font-semibold text-slate-700">Short summary</span><input wire:model="summary" class="w-full rounded-xl border-slate-300 text-sm" maxlength="500">@error('summary')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror</label>
                <label class="md:col-span-2"><span class="mb-1.5 block text-sm font-semibold text-slate-700">Description</span><textarea rows="5" wire:model="description" class="w-full rounded-xl border-slate-300 text-sm"></textarea>@error('description')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror</label>

                <fieldset class="rounded-xl border border-slate-200 p-4"><legend class="px-1 text-sm font-bold text-slate-800">Learning pathways</legend><div class="space-y-2">@foreach($pathways->where('is_active', true) as $pathway)<label class="flex items-center gap-2 text-sm text-slate-700"><input type="checkbox" wire:model="pathwayIds" value="{{ $pathway->id }}" class="rounded text-violet-600">{{ $pathway->name }}</label>@endforeach</div>@error('pathwayIds')<span class="mt-2 block text-xs text-red-600">{{ $message }}</span>@enderror</fieldset>
                <fieldset class="rounded-xl border border-slate-200 p-4"><legend class="px-1 text-sm font-bold text-slate-800">Delivery methods</legend><div class="space-y-2">@foreach(\App\Models\PersonalisedLearning\Programme::DELIVERY_METHODS as $value => $label)<label class="flex items-center gap-2 text-sm text-slate-700"><input type="checkbox" wire:model="deliveryMethods" value="{{ $value }}" class="rounded text-violet-600">{{ $label }}</label>@endforeach</div>@error('deliveryMethods')<span class="mt-2 block text-xs text-red-600">{{ $message }}</span>@enderror</fieldset>

                <fieldset class="rounded-xl border border-slate-200 p-4"><legend class="px-1 text-sm font-bold text-slate-800">Target classes</legend><p class="mb-3 text-xs text-slate-500">Leave all unchecked to make the programme available to every year group.</p><div class="grid max-h-44 gap-2 overflow-y-auto sm:grid-cols-2">@foreach($classes as $class)<label class="flex items-center gap-2 text-sm text-slate-700"><input type="checkbox" wire:model="classIds" value="{{ $class->id }}" class="rounded text-violet-600">{{ $class->name }}</label>@endforeach</div>@error('classIds')<span class="mt-2 block text-xs text-red-600">{{ $message }}</span>@enderror</fieldset>
                <fieldset class="rounded-xl border border-slate-200 p-4"><legend class="px-1 text-sm font-bold text-slate-800">Programme coordinators</legend><div class="max-h-52 space-y-2 overflow-y-auto">@forelse($coordinators as $coordinator)<label class="flex items-center gap-2 text-sm text-slate-700"><input type="checkbox" wire:model="coordinatorIds" value="{{ $coordinator->id }}" class="rounded text-violet-600">{{ $coordinator->name }}</label>@empty<p class="text-xs text-slate-500">No eligible staff accounts found.</p>@endforelse</div>@error('coordinatorIds')<span class="mt-2 block text-xs text-red-600">{{ $message }}</span>@enderror</fieldset>

                <label><span class="mb-1.5 block text-sm font-semibold text-slate-700">Pricing</span><select wire:model.live="pricingType" class="w-full rounded-xl border-slate-300 text-sm">@foreach(\App\Models\PersonalisedLearning\Programme::PRICING_TYPES as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select></label>
                @if($pricingType !== 'free')<label><span class="mb-1.5 block text-sm font-semibold text-slate-700">Price (NGN)</span><input type="number" min="0" step="0.01" wire:model="price" class="w-full rounded-xl border-slate-300 text-sm">@error('price')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror</label>@else<div></div>@endif
                <label><span class="mb-1.5 block text-sm font-semibold text-slate-700">Maximum capacity <span class="font-normal text-slate-400">(optional)</span></span><input type="number" min="1" wire:model="capacity" class="w-full rounded-xl border-slate-300 text-sm">@error('capacity')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror</label>
                <div></div>
                <label><span class="mb-1.5 block text-sm font-semibold text-slate-700">Enrolment opens <span class="font-normal text-slate-400">(optional)</span></span><input type="datetime-local" wire:model="enrolmentOpensAt" class="w-full rounded-xl border-slate-300 text-sm"></label>
                <label><span class="mb-1.5 block text-sm font-semibold text-slate-700">Enrolment closes <span class="font-normal text-slate-400">(optional)</span></span><input type="datetime-local" wire:model="enrolmentClosesAt" class="w-full rounded-xl border-slate-300 text-sm">@error('enrolmentClosesAt')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror</label>
                <label class="md:col-span-2"><span class="mb-1.5 block text-sm font-semibold text-slate-700">Requirements</span><textarea rows="3" wire:model="requirements" class="w-full rounded-xl border-slate-300 text-sm"></textarea></label>
                <label class="md:col-span-2"><span class="mb-1.5 block text-sm font-semibold text-slate-700">Expected learning outcomes</span><textarea rows="3" wire:model="expectedOutcomes" class="w-full rounded-xl border-slate-300 text-sm"></textarea></label>

                <fieldset class="md:col-span-2 rounded-xl border border-amber-200 bg-amber-50 p-4"><legend class="px-1 text-sm font-bold text-amber-950">Approval and safeguarding requirements</legend><div class="grid gap-3 sm:grid-cols-2"><label class="flex items-center gap-2 text-sm font-semibold text-amber-900"><input type="checkbox" wire:model="requiresParentConsent" class="rounded text-amber-700">Parent consent required</label><label class="flex items-center gap-2 text-sm font-semibold text-amber-900"><input type="checkbox" wire:model="requiresCoordinatorApproval" class="rounded text-amber-700">Coordinator approval required</label><label class="flex items-center gap-2 text-sm font-semibold text-amber-900"><input type="checkbox" wire:model="requiresAdminApproval" class="rounded text-amber-700">Administrator approval required</label>@if($pricingType !== 'free')<label class="flex items-center gap-2 text-sm font-semibold text-amber-900"><input type="checkbox" wire:model="requiresFinancialClearance" class="rounded text-amber-700">Financial clearance required</label>@endif</div></fieldset>
                <div class="md:col-span-2 flex justify-end gap-2"><button type="button" wire:click="$set('showProgrammeForm', false)" class="rounded-xl border border-slate-300 px-5 py-2.5 text-sm font-bold text-slate-700">Cancel</button><button class="rounded-xl bg-violet-700 px-5 py-2.5 text-sm font-bold text-white" wire:loading.attr="disabled"><span wire:loading.remove wire:target="saveProgramme">{{ $editingProgrammeId ? 'Save programme' : 'Create draft programme' }}</span><span wire:loading wire:target="saveProgramme">Saving…</span></button></div>
            </form>
        </section>
    @endif

    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="flex flex-col gap-3 lg:flex-row">
            <input wire:model.live.debounce.300ms="search" class="min-w-0 flex-1 rounded-xl border-slate-300 text-sm" placeholder="Search programmes">
            <select wire:model.live="pathwayFilter" class="rounded-xl border-slate-300 text-sm"><option value="">All pathways</option>@foreach($pathways->where('is_active', true) as $pathway)<option value="{{ $pathway->id }}">{{ $pathway->name }}</option>@endforeach</select>
            @if($canManage)<select wire:model.live="statusFilter" class="rounded-xl border-slate-300 text-sm"><option value="all">All statuses</option>@foreach(\App\Models\PersonalisedLearning\Programme::STATUSES as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select>@endif
        </div>
        <div class="mt-5 grid gap-4 lg:grid-cols-2 xl:grid-cols-3">
            @forelse($programmes as $programme)
                <article class="flex flex-col rounded-2xl border border-slate-200 p-5">
                    <div class="flex items-start justify-between gap-3"><span class="rounded-full px-2.5 py-1 text-xs font-bold {{ $programme->status === 'active' ? 'bg-emerald-100 text-emerald-700' : ($programme->status === 'archived' ? 'bg-slate-200 text-slate-600' : 'bg-amber-100 text-amber-700') }}">{{ \App\Models\PersonalisedLearning\Programme::STATUSES[$programme->status] ?? str($programme->status)->title() }}</span><span class="text-xs font-black text-slate-400">{{ $programme->code }}</span></div>
                    <h2 class="mt-4 text-lg font-black text-slate-900">{{ $programme->name }}</h2>
                    <p class="mt-2 line-clamp-3 text-sm leading-6 text-slate-600">{{ $programme->summary ?: $programme->description }}</p>
                    <div class="mt-4 flex flex-wrap gap-2">@foreach($programme->pathways as $pathway)<span class="rounded-full bg-violet-50 px-2.5 py-1 text-[11px] font-bold text-violet-700">{{ $pathway->name }}</span>@endforeach</div>
                    <div class="mt-4 space-y-1 text-xs text-slate-500"><p><i class="fas fa-location-dot mr-2 w-3"></i>{{ collect($programme->delivery_methods)->map(fn($method) => \App\Models\PersonalisedLearning\Programme::DELIVERY_METHODS[$method] ?? $method)->join(', ') }}</p><p><i class="fas fa-tag mr-2 w-3"></i>{{ $programme->pricing_type === 'free' ? 'Free' : '₦'.number_format((float) $programme->price, 2).' · '.str($programme->pricing_type)->title() }}</p><p><i class="fas fa-users mr-2 w-3"></i>{{ $programme->targetClasses->isEmpty() ? 'All year groups' : $programme->targetClasses->pluck('name')->join(', ') }}</p></div>
                    @if($canManage)
                        <div class="mt-auto flex flex-wrap gap-2 border-t border-slate-100 pt-4"><button type="button" wire:click="editProgramme({{ $programme->id }})" class="rounded-lg border border-violet-200 px-3 py-2 text-xs font-bold text-violet-700">Edit</button>@if($programme->status !== 'active')<button type="button" wire:click="changeProgrammeStatus({{ $programme->id }}, 'active')" class="rounded-lg bg-emerald-600 px-3 py-2 text-xs font-bold text-white">Activate</button>@else<button type="button" wire:click="changeProgrammeStatus({{ $programme->id }}, 'inactive')" class="rounded-lg border border-amber-200 px-3 py-2 text-xs font-bold text-amber-700">Deactivate</button>@endif @if($programme->status !== 'archived')<button type="button" wire:click="changeProgrammeStatus({{ $programme->id }}, 'archived')" wire:confirm="Archive this programme? Historical records will be preserved." class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-bold text-slate-600">Archive</button>@endif</div>
                    @else
                        <div class="mt-auto pt-5"><a href="{{ route('personalised-learning.requests') }}" class="inline-flex rounded-xl bg-violet-50 px-4 py-2 text-sm font-bold text-violet-700">Request personalised support</a></div>
                    @endif
                </article>
            @empty
                <div class="col-span-full rounded-2xl border border-dashed border-slate-300 px-6 py-12 text-center"><i class="fas fa-route text-4xl text-slate-300"></i><h2 class="mt-3 font-bold text-slate-700">No matching programmes</h2><p class="mt-1 text-sm text-slate-500">{{ $canManage ? 'Create a draft programme to begin.' : 'Available learning opportunities will appear here after school approval.' }}</p></div>
            @endforelse
        </div>
        <div class="mt-5">{{ $programmes->links() }}</div>
    </section>
</div>
