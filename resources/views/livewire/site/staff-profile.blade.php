@extends('layouts.app', ['mode' => 'public'])

@section('title', $staffProfile->user->name.' | Our Team')

@section('content')
    <main class="bg-slate-50 py-14 text-slate-900">
        <article class="mx-auto grid max-w-5xl gap-10 px-4 sm:px-6 md:grid-cols-[280px_minmax(0,1fr)] lg:px-8">
            <div>
                <img src="{{ $staffProfile->user->profile_photo_url }}" alt="Portrait of {{ $staffProfile->user->name }}"
                    width="800" height="800" loading="eager" fetchpriority="high" decoding="async"
                    class="aspect-square w-full rounded-3xl border border-slate-200 object-cover shadow-lg">
                <a href="{{ route('team', ['school_id' => $staffProfile->school_id]) }}" class="mt-5 inline-flex items-center gap-2 text-sm font-black text-red-700 hover:underline"><i class="fas fa-arrow-left text-xs"></i>Back to our team</a>
            </div>
            <div class="self-center">
                <p class="text-xs font-black uppercase tracking-[0.18em] text-red-700">{{ $staffProfile->department?->name }}</p>
                <h1 class="mt-3 text-4xl font-black">{{ $staffProfile->user->name }}</h1>
                <p class="mt-2 text-xl font-bold text-slate-600">{{ $staffProfile->job_title }}</p>
                @if ($staffProfile->bio)<p class="mt-7 whitespace-pre-line text-base leading-8 text-slate-600">{{ $staffProfile->bio }}</p>@endif
                @if ($staffProfile->qualifications)
                    <section class="mt-8 rounded-2xl border border-slate-200 bg-white p-6"><h2 class="font-black">Qualifications</h2><p class="mt-3 whitespace-pre-line text-sm leading-7 text-slate-600">{{ $staffProfile->qualifications }}</p></section>
                @endif
                @if ($staffProfile->responsibilities)
                    <section class="mt-5 rounded-2xl border border-slate-200 bg-white p-6"><h2 class="font-black">Responsibilities</h2><p class="mt-3 whitespace-pre-line text-sm leading-7 text-slate-600">{{ $staffProfile->responsibilities }}</p></section>
                @endif
            </div>
        </article>
    </main>
@endsection
