<div class="space-y-6">
    <section class="rounded-2xl bg-slate-950 p-7 text-white">
        <div class="flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-widest text-red-300">People</p>
                <h1 class="mt-2 text-3xl font-black">Staff directory</h1>
                <p class="mt-2 text-slate-300">Manage leadership, teaching, support and operational staff profiles.</p>
                <p class="mt-3 text-sm font-semibold text-slate-400">
                    {{ $staff->total() }} {{ Str::plural('staff member', $staff->total()) }}
                </p>
            </div>
            <button wire:click="create" class="rounded-xl bg-red-600 px-5 py-3 font-bold">
                Add staff
            </button>
        </div>
    </section>

    @if (session('success'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm font-semibold text-emerald-800">
            {{ session('success') }}
        </div>
    @endif

    @if ($showForm)
        <section class="rounded-2xl border bg-white p-6">
            <div class="flex items-center justify-between gap-4">
                <div>
                    <h2 class="text-xl font-black">
                        {{ $userId ? ($profileId ? 'Edit staff profile' : 'Complete teacher profile') : 'Create staff account' }}
                    </h2>
                    @if ($userId && ! $profileId)
                        <p class="mt-1 text-sm text-slate-500">This teacher already has an account. Saving will add staff details to that account.</p>
                    @endif
                </div>
                <button wire:click="resetForm" aria-label="Close staff form"><i class="fas fa-times"></i></button>
            </div>

            <div class="mt-5 grid gap-4 md:grid-cols-2">
                <div>
                    <label for="staff-name" class="mb-1 block text-sm font-semibold text-slate-700">Full name</label>
                    <input id="staff-name" wire:model="name" @class(['w-full rounded-xl', 'border-slate-300' => ! $errors->has('name'), 'border-red-500 ring-1 ring-red-500' => $errors->has('name')]) placeholder="Full name" aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}">
                    @error('name') <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="staff-username" class="mb-1 block text-sm font-semibold text-slate-700">Username <span class="font-normal text-slate-400">(optional)</span></label>
                    <input id="staff-username" wire:model="username" minlength="3" maxlength="50" @class(['w-full rounded-xl', 'border-slate-300' => ! $errors->has('username'), 'border-red-500 ring-1 ring-red-500' => $errors->has('username')]) placeholder="Username" aria-invalid="{{ $errors->has('username') ? 'true' : 'false' }}">
                    @error('username') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="staff-email" class="mb-1 block text-sm font-semibold text-slate-700">Email address</label>
                    <input id="staff-email" type="email" wire:model="email" @class(['w-full rounded-xl', 'border-slate-300' => ! $errors->has('email'), 'border-red-500 ring-1 ring-red-500' => $errors->has('email')]) placeholder="Email address" aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}">
                    @error('email') <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <x-password-input wire:model="password" input-id="staff-password" label="{{ $userId ? 'New password (optional)' : 'Password' }}" @class(['border-red-500 ring-1 ring-red-500' => $errors->has('password')]) />
                    @error('password') <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="staff-profile-photo" class="mb-1 block text-sm font-semibold text-slate-700">Profile photo</label>
                    <input id="staff-profile-photo" type="file" wire:model="profile_photo" accept="image/jpeg,image/png,image/webp" class="w-full rounded-xl border border-slate-300 p-2.5">
                    <p class="mt-1 text-xs text-slate-500">JPEG, PNG or WebP; maximum 2 MB. Stored in Cloudinary.</p>
                    @error('profile_photo') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    <div wire:loading wire:target="profile_photo" class="mt-2 text-xs font-semibold text-slate-500">Uploading photo…</div>
                    @if ($profile_photo)
                        <img src="{{ $profile_photo->temporaryUrl() }}" alt="New staff profile photo preview" class="mt-3 h-20 w-20 rounded-xl object-cover">
                    @elseif ($currentProfilePhotoUrl)
                        <img src="{{ $currentProfilePhotoUrl }}" alt="{{ $name }} profile photo" class="mt-3 h-20 w-20 rounded-xl object-cover">
                    @endif
                </div>
                <div>
                    <label for="staff-department" class="mb-1 block text-sm font-semibold text-slate-700">Department</label>
                    <select id="staff-department" wire:model="departmentId" @class(['w-full rounded-xl', 'border-slate-300' => ! $errors->has('departmentId'), 'border-red-500 ring-1 ring-red-500' => $errors->has('departmentId')]) aria-invalid="{{ $errors->has('departmentId') ? 'true' : 'false' }}">
                        <option value="">No department selected</option>
                        @foreach ($departments as $department)
                            <option value="{{ $department->id }}">{{ $department->name }}</option>
                        @endforeach
                    </select>
                    @error('departmentId') <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="staff-job-title" class="mb-1 block text-sm font-semibold text-slate-700">Job title</label>
                    <input id="staff-job-title" wire:model="jobTitle" @class(['w-full rounded-xl', 'border-slate-300' => ! $errors->has('jobTitle'), 'border-red-500 ring-1 ring-red-500' => $errors->has('jobTitle')]) placeholder="Job title" aria-invalid="{{ $errors->has('jobTitle') ? 'true' : 'false' }}">
                    @error('jobTitle') <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="staff-joined-on" class="mb-1 block text-sm font-semibold text-slate-700">Date joined</label>
                    <input id="staff-joined-on" type="date" wire:model="joinedOn" @class(['w-full rounded-xl', 'border-slate-300' => ! $errors->has('joinedOn'), 'border-red-500 ring-1 ring-red-500' => $errors->has('joinedOn')]) aria-invalid="{{ $errors->has('joinedOn') ? 'true' : 'false' }}">
                    @error('joinedOn') <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="staff-display-order" class="mb-1 block text-sm font-semibold text-slate-700">Display order</label>
                    <input id="staff-display-order" type="number" min="0" wire:model="displayOrder" @class(['w-full rounded-xl', 'border-slate-300' => ! $errors->has('displayOrder'), 'border-red-500 ring-1 ring-red-500' => $errors->has('displayOrder')]) placeholder="Display order" aria-invalid="{{ $errors->has('displayOrder') ? 'true' : 'false' }}">
                    @error('displayOrder') <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p> @enderror
                </div>
                <div class="md:col-span-2">
                    <label for="staff-bio" class="mb-1 block text-sm font-semibold text-slate-700">Professional biography</label>
                    <textarea id="staff-bio" wire:model="bio" rows="4" @class(['w-full rounded-xl', 'border-slate-300' => ! $errors->has('bio'), 'border-red-500 ring-1 ring-red-500' => $errors->has('bio')]) placeholder="Professional biography" aria-invalid="{{ $errors->has('bio') ? 'true' : 'false' }}"></textarea>
                    @error('bio') <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="staff-qualifications" class="mb-1 block text-sm font-semibold text-slate-700">Qualifications</label>
                    <textarea id="staff-qualifications" wire:model="qualifications" rows="3" @class(['w-full rounded-xl', 'border-slate-300' => ! $errors->has('qualifications'), 'border-red-500 ring-1 ring-red-500' => $errors->has('qualifications')]) placeholder="Qualifications" aria-invalid="{{ $errors->has('qualifications') ? 'true' : 'false' }}"></textarea>
                    @error('qualifications') <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="staff-responsibilities" class="mb-1 block text-sm font-semibold text-slate-700">Responsibilities</label>
                    <textarea id="staff-responsibilities" wire:model="responsibilities" rows="3" @class(['w-full rounded-xl', 'border-slate-300' => ! $errors->has('responsibilities'), 'border-red-500 ring-1 ring-red-500' => $errors->has('responsibilities')]) placeholder="Responsibilities" aria-invalid="{{ $errors->has('responsibilities') ? 'true' : 'false' }}"></textarea>
                    @error('responsibilities') <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p> @enderror
                </div>
                <label class="flex items-center gap-2">
                    <input type="checkbox" wire:model="isPublic">
                    Show on public team page
                </label>
            </div>

            @if ($errors->any())
                <div role="alert" class="mt-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                    <p class="font-bold">Please correct the highlighted staff details:</p>
                    <ul class="mt-1 list-disc space-y-1 pl-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="mt-5 text-right">
                <button wire:click="save" wire:loading.attr="disabled" wire:target="profile_photo" class="rounded-xl bg-red-600 px-6 py-3 font-bold text-white">Save staff profile</button>
            </div>
        </section>
    @endif

    <section class="rounded-2xl border bg-white p-5">
        <input type="search" name="staff_directory_search" autocomplete="off" wire:model.live.debounce.300ms="search" class="w-full rounded-xl border-slate-300" placeholder="Search staff by name, email, job title or department">

        <div class="mt-5 divide-y">
            @forelse ($staff as $staffMember)
                @php($profile = $staffMember->staffProfile)
                <div wire:key="staff-member-{{ $staffMember->id }}" class="flex flex-col gap-4 py-4 sm:flex-row sm:items-center">
                    <img src="{{ $staffMember->profile_photo_url }}" alt="{{ $staffMember->name }}" class="h-14 w-14 rounded-xl object-cover">
                    <div class="min-w-0 flex-1">
                        <p class="font-black">{{ $staffMember->name }}</p>
                        <p class="text-sm text-slate-600">
                            {{ $profile?->job_title ?? 'Teacher' }}
                            @if ($profile?->department)
                                · {{ $profile->department->name }}
                            @endif
                        </p>
                        <p class="mt-1 truncate text-xs text-slate-400">{{ $staffMember->email }}</p>
                    </div>

                    @if (! $profile)
                        <span class="w-fit rounded-full bg-amber-50 px-3 py-1 text-xs font-bold text-amber-700">Profile incomplete</span>
                    @else
                        <span class="w-fit rounded-full px-3 py-1 text-xs font-bold {{ $profile->is_public ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                            {{ $profile->is_public ? 'Public' : 'Private' }}
                        </span>
                    @endif

                    <button wire:click="edit({{ $staffMember->id }})" class="w-fit rounded-lg border px-3 py-2 text-sm font-bold">
                        {{ $profile ? 'Edit' : 'Complete profile' }}
                    </button>
                </div>
            @empty
                <p class="py-10 text-center text-slate-500">No teachers or staff profiles found for this school.</p>
            @endforelse
        </div>

        {{ $staff->links() }}
    </section>
</div>
