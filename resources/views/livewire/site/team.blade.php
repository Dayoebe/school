@extends('layouts.app', ['mode' => 'public'])

@section('title', 'Our Team')

@section('content')
    <div class="bg-slate-50 text-slate-900">
        <section class="relative overflow-hidden bg-slate-950 py-16 text-white">
            <div class="absolute inset-0 bg-gradient-to-br from-red-950/70 via-transparent to-orange-950/40"></div>
            <div class="relative mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
                <p class="text-xs font-black uppercase tracking-[0.22em] text-orange-300">People behind the learning</p>
                <h1 class="mt-3 text-4xl font-black sm:text-5xl">Our team</h1>
                <p class="mt-4 max-w-2xl text-base leading-7 text-slate-300">Meet the staff profiles the school has reviewed and chosen to publish.</p>
            </div>
        </section>

        @include('partials.public-page-summary', ['page' => \App\Support\PublicSeo::pageMeta('team', $publicSiteSettings ?? [])])

        <section class="py-14">
            <div class="mx-auto max-w-6xl space-y-12 px-4 sm:px-6 lg:px-8">
                @forelse ($departments as $department)
                    <section aria-labelledby="department-{{ $department->id }}">
                        <div class="max-w-3xl">
                            <p class="text-xs font-black uppercase tracking-wider text-red-700">{{ str_replace('_', ' ', $department->category) }}</p>
                            <h2 id="department-{{ $department->id }}" class="mt-1 text-2xl font-black">{{ $department->name }}</h2>
                            @if ($department->description)<p class="mt-2 text-sm leading-6 text-slate-600">{{ $department->description }}</p>@endif
                        </div>
                        <div class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                            @foreach ($department->staffProfiles as $profile)
                                <a href="{{ route('team.profile', ['staffProfile' => $profile->id, 'school_id' => $profile->school_id]) }}" class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-1 hover:border-red-200 hover:shadow-lg">
                                    <img src="{{ $profile->user->profile_photo_url }}" alt="Portrait of {{ $profile->user->name }}" class="aspect-square w-full rounded-2xl border border-slate-100 object-cover">
                                    <h3 class="mt-4 text-lg font-black group-hover:text-red-700">{{ $profile->user->name }}</h3>
                                    <p class="mt-1 text-sm font-bold text-slate-600">{{ $profile->job_title }}</p>
                                    @if ($profile->bio)<p class="mt-3 text-sm leading-6 text-slate-500">{{ Str::limit($profile->bio, 140) }}</p>@endif
                                    <span class="mt-4 inline-flex items-center gap-2 text-sm font-black text-red-700">View profile <i class="fas fa-arrow-right text-xs"></i></span>
                                </a>
                            @endforeach
                        </div>
                    </section>
                @empty
                    <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center">
                        <h2 class="text-xl font-black">Team profiles are being prepared</h2>
                        <p class="mt-2 text-sm text-slate-600">No staff profiles have been approved for public display yet.</p>
                    </div>
                @endforelse
            </div>
        </section>
    </div>
@endsection
