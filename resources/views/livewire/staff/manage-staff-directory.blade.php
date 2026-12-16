<div class="space-y-6">
    @if (session('success'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-bold text-emerald-800">{{ session('success') }}</div>
    @endif

    <section class="rounded-2xl bg-slate-950 p-6 text-white shadow-sm sm:p-8">
        <div class="flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-black uppercase tracking-[0.2em] text-orange-300">People and public trust</p>
                <h1 class="mt-2 text-3xl font-black">Staff directory</h1>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-300">Link directory profiles to existing staff accounts. Contact details remain private, and every public profile must be enabled explicitly.</p>
            </div>
            <button type="button" wire:click="openProfileForm" class="rounded-xl bg-red-600 px-5 py-3 text-sm font-black text-white transition hover:bg-red-500">Add staff profile</button>
        </div>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <div class="flex flex-col gap-5 xl:grid xl:grid-cols-[minmax(0,1fr)_minmax(0,1.4fr)]">
            <div>
                <h2 class="text-lg font-black text-slate-900">{{ $departmentEditId ? 'Edit department' : 'Add department' }}</h2>
                <div class="mt-4 grid gap-3 sm:grid-cols-2">
                    <label class="sm:col-span-2"><span class="text-sm font-bold text-slate-700">Name</span><input wire:model="departmentName" class="mt-1 w-full rounded-xl border-slate-300" placeholder="Teaching Staff"></label>
                    <label><span class="text-sm font-bold text-slate-700">Category</span><select wire:model="departmentCategory" class="mt-1 w-full rounded-xl border-slate-300"><option value="management">Management</option><option value="teachers">Teachers</option><option value="student_support">Student Support</option><option value="non_teaching">Non-Teaching</option><option value="maintenance">Maintenance</option><option value="health_safety">Health & Safety</option><option value="security">Security</option><option value="transport">Transport</option><option value="catering">Catering</option><option value="other">Other</option></select></label>
                    <label><span class="text-sm font-bold text-slate-700">Display order</span><input type="number" min="0" wire:model="departmentDisplayOrder" class="mt-1 w-full rounded-xl border-slate-300"></label>
                    <label class="sm:col-span-2"><span class="text-sm font-bold text-slate-700">Description</span><textarea wire:model="departmentDescription" rows="2" class="mt-1 w-full rounded-xl border-slate-300"></textarea></label>
                    <label class="flex items-center gap-2 text-sm font-bold text-slate-700"><input type="checkbox" wire:model="departmentIsActive" class="rounded border-slate-300 text-red-600">Active and eligible for public display</label>
                </div>
                @error('departmentName')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
                @error('departmentCategory')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
                <div class="mt-4 flex gap-2">
                    <button type="button" wire:click="saveDepartment" class="rounded-xl bg-slate-900 px-4 py-2 text-sm font-black text-white">Save department</button>
                    @if ($departmentEditId)<button type="button" wire:click="resetDepartmentForm" class="rounded-xl border border-slate-300 px-4 py-2 text-sm font-bold">Cancel</button>@endif
                </div>
            </div>

            <div>
                <h2 class="text-lg font-black text-slate-900">Departments</h2>
                <div class="mt-4 grid gap-3 sm:grid-cols-2">
                    @forelse ($departments as $department)
                        <button type="button" wire:click="editDepartment({{ $department->id }})" class="rounded-xl border border-slate-200 p-4 text-left transition hover:border-slate-400 hover:bg-slate-50">
                            <span class="flex items-center justify-between gap-3"><span class="font-black text-slate-900">{{ $department->name }}</span><span class="rounded-full px-2 py-1 text-[11px] font-bold {{ $department->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">{{ $department->is_active ? 'Active' : 'Inactive' }}</span></span>
                            <span class="mt-2 block text-xs text-slate-500">{{ $department->staff_profiles_count }} {{ Str::plural('profile', $department->staff_profiles_count) }} · {{ str_replace('_', ' ', ucfirst($department->category)) }}</span>
                        </button>
                    @empty
                        <p class="rounded-xl border border-dashed border-slate-300 p-6 text-center text-sm text-slate-500 sm:col-span-2">Create a department before adding staff profiles.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </section>

    @if ($showProfileForm)
        <section class="rounded-2xl border border-red-200 bg-white p-5 shadow-sm sm:p-6">
            <div class="flex items-start justify-between gap-4"><div><h2 class="text-xl font-black text-slate-900">{{ $profileId ? 'Edit staff profile' : 'Add staff profile' }}</h2><p class="mt-1 text-sm text-slate-500">Only existing staff-role accounts from this school are available.</p></div><button type="button" wire:click="resetProfileForm" aria-label="Close staff profile form" class="rounded-lg border border-slate-300 px-3 py-2"><i class="fas fa-times"></i></button></div>
            <div class="mt-5 grid gap-4 md:grid-cols-2">
                <label><span class="text-sm font-bold text-slate-700">Staff account</span><select wire:model="userId" class="mt-1 w-full rounded-xl border-slate-300" @disabled($profileId)><option value="">Select existing staff</option>@foreach($eligibleUsers as $staffUser)<option value="{{ $staffUser->id }}">{{ $staffUser->name }} ({{ $staffUser->email }})</option>@endforeach</select></label>
                <label><span class="text-sm font-bold text-slate-700">Department</span><select wire:model="departmentId" class="mt-1 w-full rounded-xl border-slate-300"><option value="">Select department</option>@foreach($departments as $department)<option value="{{ $department->id }}">{{ $department->name }}{{ $department->is_active ? '' : ' (inactive)' }}</option>@endforeach</select></label>
                <label><span class="text-sm font-bold text-slate-700">Job title</span><input wire:model="jobTitle" class="mt-1 w-full rounded-xl border-slate-300" placeholder="Mathematics Teacher"></label>
                <label><span class="text-sm font-bold text-slate-700">Joined on</span><input type="date" wire:model="joinedOn" class="mt-1 w-full rounded-xl border-slate-300"></label>
                <label class="md:col-span-2"><span class="text-sm font-bold text-slate-700">Professional biography</span><textarea wire:model="bio" rows="4" class="mt-1 w-full rounded-xl border-slate-300"></textarea></label>
                <label><span class="text-sm font-bold text-slate-700">Qualifications</span><textarea wire:model="qualifications" rows="3" class="mt-1 w-full rounded-xl border-slate-300"></textarea></label>
                <label><span class="text-sm font-bold text-slate-700">Responsibilities</span><textarea wire:model="responsibilities" rows="3" class="mt-1 w-full rounded-xl border-slate-300"></textarea></label>
                <label><span class="text-sm font-bold text-slate-700">Display order</span><input type="number" min="0" wire:model="displayOrder" class="mt-1 w-full rounded-xl border-slate-300"></label>
                <label class="flex items-center gap-2 self-end rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm font-bold text-amber-900"><input type="checkbox" wire:model="isPublic" class="rounded border-amber-400 text-red-600">Publish this profile on the public team page</label>
            </div>
            @foreach (['userId', 'departmentId', 'jobTitle', 'bio', 'qualifications', 'responsibilities', 'joinedOn', 'displayOrder'] as $field) @error($field)<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror @endforeach
            <div class="mt-5 flex justify-end gap-2"><button type="button" wire:click="resetProfileForm" class="rounded-xl border border-slate-300 px-5 py-3 text-sm font-bold">Cancel</button><button type="button" wire:click="saveProfile" wire:loading.attr="disabled" class="rounded-xl bg-red-600 px-5 py-3 text-sm font-black text-white"><span wire:loading.remove wire:target="saveProfile">Save profile</span><span wire:loading wire:target="saveProfile">Saving…</span></button></div>
        </section>
    @endif

    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <label class="block"><span class="sr-only">Search staff profiles</span><input wire:model.live.debounce.300ms="search" class="w-full rounded-xl border-slate-300" placeholder="Search by name, job title, or department"></label>
        <div class="mt-5 divide-y divide-slate-100">
            @forelse ($profiles as $profile)
                <div class="flex flex-col gap-4 py-4 sm:flex-row sm:items-center">
                    <img src="{{ $profile->user->profile_photo_url }}" alt="" class="h-14 w-14 rounded-xl border border-slate-200 object-cover">
                    <div class="min-w-0 flex-1"><p class="truncate font-black text-slate-900">{{ $profile->user->name }}</p><p class="text-sm text-slate-600">{{ $profile->job_title }} · {{ $profile->department?->name ?? 'No department' }}</p><p class="mt-1 text-xs text-slate-500">Account roles: {{ $profile->user->roles->pluck('name')->join(', ') }}</p></div>
                    <span class="w-fit rounded-full px-3 py-1 text-xs font-black {{ $profile->is_public ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">{{ $profile->is_public ? 'Public' : 'Private' }}</span>
                    <button type="button" wire:click="editProfile({{ $profile->id }})" class="w-fit rounded-xl border border-slate-300 px-4 py-2 text-sm font-bold">Edit</button>
                </div>
            @empty
                <p class="py-10 text-center text-sm text-slate-500">No staff directory profiles match this view.</p>
            @endforelse
        </div>
        <div class="mt-5">{{ $profiles->links() }}</div>
    </section>
</div>
