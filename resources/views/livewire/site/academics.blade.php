@extends('layouts.app', ['mode' => 'public'])

@section('title', 'Academics')

@php
    $settings = $publicSiteSettings ?? [];
    $schoolName = \App\Support\PublicSeo::siteName($settings);
    $pageMeta = \App\Support\PublicSeo::pageMeta('academics', $settings);
@endphp

@section('content')
<div class="bg-slate-50 text-slate-900">
    <section id="top" class="bg-slate-950 py-16 text-white">
        <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
            <p class="text-xs font-bold uppercase tracking-[0.2em] text-amber-300">Secondary education in Awka</p>
            <h1 class="mt-3 max-w-4xl text-3xl font-black leading-tight sm:text-5xl">Academic pathways that build knowledge, confidence, and character</h1>
            <p class="mt-5 max-w-3xl leading-relaxed text-slate-200">{{ $schoolName }} provides structured Junior and Senior Secondary education with continuous assessment, mentoring, practical learning, and preparation for recognised external examinations.</p>
            <div class="mt-7 flex flex-wrap gap-3">
                <a href="#junior-secondary" class="rounded-xl bg-white px-4 py-2 text-sm font-bold text-slate-900">Junior Secondary</a>
                <a href="#senior-secondary" class="rounded-xl bg-amber-300 px-4 py-2 text-sm font-bold text-slate-950">Senior Secondary</a>
                <a href="{{ route('admission') }}" class="rounded-xl border border-white/30 px-4 py-2 text-sm font-bold text-white">Apply for admission</a>
            </div>
        </div>
    </section>

    @include('partials.public-page-summary', ['page' => $pageMeta])

    <section class="py-14">
        <div class="mx-auto grid max-w-6xl gap-6 px-4 sm:px-6 lg:grid-cols-2 lg:px-8">
            <article id="junior-secondary" class="rounded-2xl border border-blue-200 bg-white p-6 shadow-sm">
                <p class="text-xs font-bold uppercase tracking-wider text-blue-700">JSS 1-3</p>
                <h2 class="mt-2 text-2xl font-black">Junior Secondary School</h2>
                <p class="mt-3 leading-relaxed text-slate-600">The junior years strengthen literacy, numeracy, scientific thinking, digital confidence, communication, creativity, and responsible study habits.</p>
                <ul class="mt-5 space-y-3 text-sm text-slate-700">
                    <li>Core subject foundations and continuous assessment</li>
                    <li>Practical science, technology, arts, and communication</li>
                    <li>Mentoring, study skills, teamwork, and leadership exposure</li>
                    <li>Early guidance for future senior-school pathways</li>
                </ul>
            </article>
            <article id="senior-secondary" class="rounded-2xl border border-rose-200 bg-white p-6 shadow-sm">
                <p class="text-xs font-bold uppercase tracking-wider text-rose-700">SSS 1-3</p>
                <h2 class="mt-2 text-2xl font-black">Senior Secondary School</h2>
                <p class="mt-3 leading-relaxed text-slate-600">Senior students deepen subject knowledge, choose an appropriate pathway, and receive structured preparation for WAEC, NECO, JAMB, and further education.</p>
                <ul class="mt-5 space-y-3 text-sm text-slate-700">
                    <li>Science and technology pathway</li>
                    <li>Humanities, arts, and social science pathway</li>
                    <li>Regular assessment, feedback, revision, and exam practice</li>
                    <li>Career awareness, leadership, and university readiness</li>
                </ul>
            </article>
        </div>
    </section>

    <section id="stem" class="bg-white py-14">
        <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
            <p class="text-xs font-bold uppercase tracking-wider text-emerald-700">How learning works</p>
            <h2 class="mt-2 text-3xl font-black">More than classroom notes</h2>
            <div class="mt-7 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ([
                    ['Practical STEM', 'Science, ICT, projects, and problem-solving connect concepts with real application.'],
                    ['Progress tracking', 'Assessments and teacher feedback help identify strengths and areas needing support.'],
                    ['Student mentoring', 'Guidance supports study habits, wellbeing, discipline, confidence, and clear goals.'],
                    ['Whole-child growth', 'Clubs, sports, creativity, communication, service, and leadership complement academics.'],
                ] as [$title, $text])
                    <article class="rounded-2xl border border-slate-200 bg-slate-50 p-5">
                        <h3 class="font-black">{{ $title }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-slate-600">{{ $text }}</p>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <section class="py-14">
        <div class="mx-auto max-w-4xl px-4 text-center sm:px-6">
            <h2 class="text-3xl font-black">Ask about the right pathway for your child</h2>
            <p class="mt-3 text-slate-600">Speak with the admissions team, confirm current subjects and requirements, or schedule a campus visit.</p>
            <div class="mt-6 flex flex-wrap justify-center gap-3">
                <a href="{{ route('contact') }}" class="rounded-xl bg-slate-900 px-5 py-3 text-sm font-bold text-white">Contact the school</a>
                <a href="{{ route('why-elites') }}" class="rounded-xl border border-slate-300 bg-white px-5 py-3 text-sm font-bold">Why choose Elites?</a>
            </div>
        </div>
    </section>
</div>
@endsection
