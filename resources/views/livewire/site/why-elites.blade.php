@extends('layouts.app', ['mode' => 'public'])

@section('title', 'Why Elites')

@php
    $settings = $publicSiteSettings ?? [];
    $schoolName = \App\Support\PublicSeo::siteName($settings);
    $location = (string) data_get($settings, 'school_location', 'Awka, Anambra');
    $pageMeta = \App\Support\PublicSeo::pageMeta('why-elites', $settings);
    $faqs = \App\Support\PublicSeo::faqItems('why-elites', $settings);
@endphp

@section('content')
<div class="bg-slate-50 text-slate-900">
    <section id="top" class="relative overflow-hidden bg-gradient-to-br from-red-950 via-slate-950 to-indigo-950 py-16 text-white">
        <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
            <p class="text-xs font-bold uppercase tracking-[0.2em] text-orange-300">A guide for parents and guardians</p>
            <h1 class="mt-3 max-w-4xl text-3xl font-black leading-tight sm:text-5xl">Why families choose {{ $schoolName }}</h1>
            <p class="mt-5 max-w-3xl leading-relaxed text-slate-200">For families comparing secondary schools in {{ $location }}, the strongest choice is built on evidence: teaching, student support, discipline, communication, opportunity, and consistent progress.</p>
        </div>
    </section>

    @include('partials.public-page-summary', ['page' => $pageMeta])

    <section class="py-14">
        <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
            <h2 class="text-3xl font-black">What sets the Elites experience apart</h2>
            <p class="mt-3 max-w-3xl text-slate-600">These are the standards families should inspect during a campus visit—not empty superlatives or an unverifiable “best school” label.</p>
            <div class="mt-8 grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                @foreach ([
                    ['Structured academics', 'Clear learning pathways, regular assessment, feedback, intervention, and guided examination preparation.'],
                    ['Character and discipline', 'Daily expectations develop responsibility, integrity, respect, focus, and confidence.'],
                    ['Mentoring and welfare', 'Students receive guidance for academic habits, personal growth, wellbeing, and decision-making.'],
                    ['Technology in learning', 'Digital tools support teaching, performance visibility, communication, and modern skills.'],
                    ['Leadership and activities', 'Clubs, sports, teamwork, creativity, speaking, and service help students grow beyond grades.'],
                    ['Parent partnership', 'Families receive communication and progress visibility so support continues beyond the classroom.'],
                ] as [$title, $text])
                    <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <h3 class="text-lg font-black">{{ $title }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-slate-600">{{ $text }}</p>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <section class="bg-white py-14">
        <div class="mx-auto grid max-w-6xl gap-8 px-4 sm:px-6 lg:grid-cols-2 lg:px-8">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-red-700">Make an informed decision</p>
                <h2 class="mt-2 text-3xl font-black">What to verify during your visit</h2>
                <ol class="mt-6 space-y-3 text-sm text-slate-700">
                    <li><strong>1. Teaching:</strong> ask how lessons, assessments, feedback, and learning support work.</li>
                    <li><strong>2. Student care:</strong> ask about mentoring, safety, discipline, welfare, and communication.</li>
                    <li><strong>3. Opportunities:</strong> inspect practical learning, technology, clubs, sports, and leadership activities.</li>
                    <li><strong>4. Outcomes:</strong> request current, verifiable academic records and progression information from the school.</li>
                    <li><strong>5. Fit:</strong> discuss your child’s needs, interests, goals, and the most suitable pathway.</li>
                </ol>
            </div>
            <aside class="rounded-3xl bg-slate-950 p-7 text-white">
                <p class="text-sm font-bold text-amber-300">The honest standard</p>
                <h2 class="mt-2 text-2xl font-black">A great school proves its value</h2>
                <p class="mt-4 leading-relaxed text-slate-300">{{ $schoolName }} invites families to evaluate the learning environment, ask direct questions, review current information, and decide with confidence.</p>
                <div class="mt-6 flex flex-wrap gap-3">
                    <a href="{{ route('contact') }}" class="rounded-xl bg-white px-5 py-3 text-sm font-bold text-slate-950">Book a visit</a>
                    <a href="{{ route('admission') }}" class="rounded-xl bg-red-600 px-5 py-3 text-sm font-bold text-white">Apply now</a>
                </div>
            </aside>
        </div>
    </section>

    <section id="faq" class="py-14">
        <div class="mx-auto max-w-4xl px-4 sm:px-6">
            <h2 class="text-3xl font-black">Questions families ask</h2>
            <div class="mt-6 space-y-3">
                @foreach ($faqs as $faq)
                    <details class="rounded-2xl border border-slate-200 bg-white p-5">
                        <summary class="cursor-pointer font-bold">{{ $faq['q'] }}</summary>
                        <p class="mt-3 text-sm leading-relaxed text-slate-600">{{ $faq['a'] }}</p>
                    </details>
                @endforeach
            </div>
        </div>
    </section>
</div>
@endsection
