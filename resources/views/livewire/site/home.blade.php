@extends('layouts.app', ['mode' => 'public'])

@section('title', 'Home')

@php
    $settings = $publicSiteSettings ?? [];
    $homeSettings = data_get($settings, 'home', []);
    $contactAddress = data_get($settings, 'contact.address', '');
    $contactPhonePrimary = data_get($settings, 'contact.phone_primary', '');
    $contactEmail = data_get($settings, 'contact.email', '');
    $pageMeta = \App\Support\PublicSeo::pageMeta('home', $settings);
    $homeFaqs = \App\Support\PublicSeo::faqItems('home', $settings);
    $homeStats = [
        ['label' => 'Students', 'value' => (int) ($statistics['students'] ?? 0), 'cardClass' => 'bg-red-500/15', 'valueClass' => 'text-red-200'],
        ['label' => 'Staff Profiles', 'value' => (int) ($statistics['staff'] ?? 0), 'cardClass' => 'bg-orange-500/15', 'valueClass' => 'text-orange-200'],
        ['label' => 'Clubs & Activities', 'value' => (int) ($statistics['clubs'] ?? 0), 'cardClass' => 'bg-amber-500/15', 'valueClass' => 'text-amber-200'],
    ];
    $homePrograms = [
        'junior' => [
            'label' => 'Junior School',
            'title' => 'Junior Secondary (JSS 1-3)',
            'description' => 'A strong foundation in literacy, numeracy, digital skills, and character formation.',
            'highlights' => ['Continuous assessment with mentoring support', 'Creative arts and practical science', 'Structured reading and communication labs', 'Early leadership and team-building programs'],
        ],
        'senior' => [
            'label' => 'Senior School',
            'title' => 'Senior Secondary (SS 1-3)',
            'description' => 'Exam-focused, career-oriented preparation for WAEC, NECO, and university readiness.',
            'highlights' => ['Focused subject pathways by career interest', 'Targeted revision and mock examination drills', 'One-on-one academic advisory system', 'Performance analytics for parents and students'],
        ],
        'stem' => [
            'label' => 'STEM Path',
            'title' => 'STEM and Innovation',
            'description' => 'A practical environment for coding, robotics, engineering concepts, and applied science.',
            'highlights' => ['Weekly coding and problem-solving sessions', 'Project-based experiments and showcases', 'Mathematics enhancement clinics', 'Technology-integrated learning tools'],
        ],
        'arts' => [
            'label' => 'Humanities & Arts',
            'title' => 'Humanities and Creative Arts',
            'description' => 'Balanced learning in communication, social sciences, literature, and creative expression.',
            'highlights' => ['Debate, writing, and public speaking workshops', 'Cultural and civic education programs', 'Music, drama, and visual arts opportunities', 'Research and presentation skill development'],
        ],
    ];
@endphp

@section('content')
    <div x-data="homePage()" class="bg-slate-50 text-slate-900">
        <section id="top" class="relative overflow-hidden bg-slate-900">
            <div class="absolute inset-0 pointer-events-none">
                <div class="absolute -top-24 -left-24 h-64 w-64 rounded-full bg-red-500/20 blur-3xl"></div>
                <div class="absolute bottom-0 right-0 h-72 w-72 rounded-full bg-orange-500/20 blur-3xl"></div>
            </div>

            <div class="relative mx-auto max-w-6xl px-4 pb-10 pt-12 sm:px-6 sm:pt-16 lg:px-8">
                <div class="animate__animated animate__fadeInDown inline-flex items-center gap-2 rounded-full border border-red-200/30 bg-red-500/10 px-3 py-1 text-xs font-semibold text-orange-200">
                    <i class="fas fa-school"></i>
                    <span>{{ data_get($homeSettings, 'hero_badge') }}</span>
                </div>

                <h1 class="animate__animated animate__fadeInUp mt-5 text-3xl font-black leading-tight text-white sm:text-4xl lg:text-5xl">
                    {{ data_get($homeSettings, 'hero_title') }}
                    <span class="block text-red-300">{{ data_get($homeSettings, 'hero_highlight') }}</span>
                </h1>

                <p class="animate__animated animate__fadeInUp animate__delay-1s mt-4 max-w-2xl text-sm leading-relaxed text-slate-200 sm:text-base">
                    {{ data_get($homeSettings, 'hero_description') }}
                </p>

                <div class="mt-6 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:flex lg:flex-wrap lg:items-center">
                    <a href="{{ route('admission') }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-red-600 px-5 py-3 text-sm font-bold text-white transition hover:bg-red-700">
                        <i class="fas fa-user-plus"></i>
                        <span>Start Admission</span>
                    </a>
                    <a href="{{ route('about') }}" class="inline-flex items-center justify-center gap-2 rounded-xl border border-orange-200/40 bg-orange-500/10 px-5 py-3 text-sm font-bold text-orange-100 transition hover:bg-orange-500/20">
                        <i class="fas fa-compass"></i>
                        <span>Explore School Life</span>
                    </a>
                    @auth
                        <a href="{{ route('dashboard') }}" class="inline-flex items-center justify-center gap-2 rounded-xl border border-sky-200/40 bg-sky-500/10 px-5 py-3 text-sm font-bold text-sky-100 transition hover:bg-sky-500/20">
                            <i class="fas fa-chart-line"></i>
                            <span>Go to Dashboard</span>
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="inline-flex items-center justify-center gap-2 rounded-xl border border-indigo-200/40 bg-indigo-500/10 px-5 py-3 text-sm font-bold text-indigo-100 transition hover:bg-indigo-500/20">
                            <i class="fas fa-right-to-bracket"></i>
                            <span>Portal Login</span>
                        </a>
                    @endauth
                </div>

                <div class="mt-8 grid grid-cols-2 gap-3 sm:grid-cols-3">
                    @foreach ($homeStats as $stat)
                        <div class="animate__animated animate__fadeInUp rounded-xl border border-white/20 p-3 text-white backdrop-blur-sm {{ $stat['cardClass'] }}">
                            <p class="text-xl font-black sm:text-2xl {{ $stat['valueClass'] }}">
                                +{{ number_format($stat['value']) }}
                            </p>
                            <p class="mt-1 text-xs text-slate-200">{{ $stat['label'] }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        @include('partials.public-page-summary', ['page' => $pageMeta])

        <section class="border-b border-slate-200 bg-white/95 py-3">
            <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
                <div class="flex gap-2 overflow-x-auto pb-1 text-xs font-semibold text-slate-700">
                    <a href="#programs" class="whitespace-nowrap rounded-full bg-red-100 px-4 py-2 text-red-700 transition hover:bg-red-200">Programs</a>
                    <a href="#experience" class="whitespace-nowrap rounded-full bg-orange-100 px-4 py-2 text-orange-700 transition hover:bg-orange-200">Experience</a>
                    <a href="#events" class="whitespace-nowrap rounded-full bg-purple-100 px-4 py-2 text-purple-700 transition hover:bg-purple-200">Events</a>
                    <a href="#faq" class="whitespace-nowrap rounded-full bg-teal-100 px-4 py-2 text-teal-700 transition hover:bg-teal-200">FAQ</a>
                    <a href="#contact-quick" class="whitespace-nowrap rounded-full bg-rose-100 px-4 py-2 text-rose-700 transition hover:bg-rose-200">Contact</a>
                </div>
            </div>
        </section>



        <section id="programs" class="py-14">
            <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
                <div class="animate__animated animate__fadeInUp mb-6">
                    <p class="text-xs font-bold uppercase tracking-wider text-red-700">Academic Pathways</p>
                    <h2 class="mt-2 text-2xl font-black text-slate-900 sm:text-3xl">Choose the right track for every learner</h2>
                    <p class="mt-3 text-sm text-slate-600 sm:text-base">
                        Structured curriculum from foundational learning to advanced exam preparation.
                    </p>
                </div>

                <div class="mb-4 flex flex-wrap gap-2">
                    @foreach ($homePrograms as $programKey => $program)
                        <button type="button" @click="activeProgram = @js($programKey)"
                            class="rounded-xl px-4 py-2 text-sm font-bold transition"
                            :class="activeProgram === @js($programKey) ? 'bg-red-600 text-white' : 'bg-stone-200 text-stone-700 hover:bg-stone-300'">
                            <span>{{ $program['label'] }}</span>
                        </button>
                    @endforeach
                </div>

                @foreach ($homePrograms as $programKey => $program)
                    <div x-show="activeProgram === @js($programKey)" @if ($programKey !== 'junior') x-cloak @endif
                        class="animate__animated animate__fadeIn rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                        <h3 class="text-xl font-black text-slate-900">{{ $program['title'] }}</h3>
                        <p class="mt-2 text-sm text-slate-600 sm:text-base">{{ $program['description'] }}</p>
                        <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                            @foreach ($program['highlights'] as $highlight)
                                <div class="rounded-xl border border-stone-200 bg-stone-50 px-4 py-3 text-sm font-medium text-stone-700">
                                    <i class="fas fa-check-circle mr-2 text-lime-600"></i>
                                    <span>{{ $highlight }}</span>
                                </div>
                            @endforeach
                        </div>
                        <div class="mt-6 flex flex-wrap gap-3">
                            <a href="{{ route('academics') }}" class="rounded-xl bg-slate-900 px-4 py-2 text-sm font-bold text-white">Explore all academics</a>
                            <a href="{{ route('why-elites') }}" class="rounded-xl border border-slate-300 px-4 py-2 text-sm font-bold text-slate-800">Why families choose Elites</a>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        <section id="experience" class="bg-white py-14">
            <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
                <div class="animate__animated animate__fadeInUp mb-6">
                    <p class="text-xs font-bold uppercase tracking-wider text-orange-700">School Experience</p>
                    <h2 class="mt-2 text-2xl font-black text-slate-900 sm:text-3xl">Learning beyond the classroom</h2>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <div class="animate__animated animate__fadeInUp rounded-2xl border border-cyan-200 bg-cyan-50 p-5">
                        <i class="fas fa-microscope text-2xl text-cyan-700"></i>
                        <h3 class="mt-3 text-lg font-bold text-slate-900">Modern Labs</h3>
                        <p class="mt-2 text-sm text-slate-600">Hands-on science and ICT lessons to build confidence and skill.</p>
                    </div>
                    <div class="animate__animated animate__fadeInUp rounded-2xl border border-amber-200 bg-amber-50 p-5">
                        <i class="fas fa-basketball-ball text-2xl text-amber-700"></i>
                        <h3 class="mt-3 text-lg font-bold text-slate-900">Sports & Fitness</h3>
                        <p class="mt-2 text-sm text-slate-600">Football, basketball, athletics, and inter-house competitions.</p>
                    </div>
                    <div class="animate__animated animate__fadeInUp rounded-2xl border border-green-200 bg-green-50 p-5">
                        <i class="fas fa-users text-2xl text-green-700"></i>
                        <h3 class="mt-3 text-lg font-bold text-slate-900">Clubs & Leadership</h3>
                        <p class="mt-2 text-sm text-slate-600">Debate, coding, literary, press, and social impact clubs.</p>
                    </div>
                </div>

            </div>
        </section>

        <section id="events" class="bg-white py-14">
            <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
                <div class="animate__animated animate__fadeInUp mb-6 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-purple-700">Updates</p>
                        <h2 class="mt-2 text-2xl font-black text-slate-900 sm:text-3xl">Upcoming events and school calendar</h2>
                    </div>
                    <a href="{{ route('gallery') }}" class="inline-flex items-center gap-2 text-sm font-bold text-purple-700 hover:text-purple-800">
                        <span>View Gallery</span>
                        <i class="fas fa-arrow-right"></i>
                    </a>
                </div>

                <div class="space-y-3">
                    @forelse ($upcomingEvents as $event)
                        <article class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                            <p class="text-xs font-semibold uppercase tracking-wider text-purple-700">{{ $event->starts_at?->format('M j, Y') }}</p>
                            <h3 class="mt-1 text-base font-bold text-slate-900">{{ $event->title }}</h3>
                            @if ($event->description)<p class="mt-1 text-sm text-slate-600">{{ $event->description }}</p>@endif
                        </article>
                    @empty
                        <p class="rounded-xl border border-dashed border-slate-300 bg-slate-50 p-5 text-sm text-slate-600">No upcoming public events have been published.</p>
                    @endforelse
                </div>
            </div>
        </section>

        <section id="faq" class="py-14">
            <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
                <div class="animate__animated animate__fadeInUp mb-6">
                    <p class="text-xs font-bold uppercase tracking-wider text-teal-700">Need Help?</p>
                    <h2 class="mt-2 text-2xl font-black text-slate-900 sm:text-3xl">Frequently asked questions</h2>
                </div>

                <div class="space-y-3">
                    @foreach ($homeFaqs as $index => $faq)
                        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
                            <button type="button" @click="activeFaq = activeFaq === {{ $index }} ? null : {{ $index }}"
                                :aria-expanded="activeFaq === {{ $index }} ? 'true' : 'false'"
                                class="flex w-full items-center justify-between px-4 py-4 text-left text-sm font-bold text-slate-900 sm:text-base">
                                <span>{{ $faq['q'] }}</span>
                                <i class="fas" :class="activeFaq === {{ $index }} ? 'fa-minus text-teal-600' : 'fa-plus text-zinc-500'" aria-hidden="true"></i>
                            </button>
                            <div x-show="activeFaq === {{ $index }}" x-transition class="border-t border-slate-200 px-4 py-3 text-sm text-slate-600">
                                <p>{{ $faq['a'] }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        <section id="contact-quick" class="bg-slate-900 py-14 text-white">
            <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
                <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                    <div class="lg:col-span-2">
                        <p class="text-xs font-bold uppercase tracking-wider text-fuchsia-300">Ready to Join?</p>
                        <h2 class="mt-2 text-2xl font-black sm:text-3xl">{{ data_get($homeSettings, 'contact_title') }}</h2>
                        <p class="mt-3 max-w-2xl text-sm text-slate-300 sm:text-base">
                            {{ data_get($homeSettings, 'contact_description') }}
                        </p>
                        <div class="mt-5 flex flex-col gap-3 sm:flex-row">
                            <a href="{{ route('admission') }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-red-600 px-5 py-3 text-sm font-bold text-white hover:bg-red-700">
                                <i class="fas fa-file-signature"></i>
                                <span>Apply for Admission</span>
                            </a>
                            <a href="{{ route('contact') }}" class="inline-flex items-center justify-center gap-2 rounded-xl border border-violet-200/40 bg-violet-500/10 px-5 py-3 text-sm font-bold text-violet-100 hover:bg-violet-500/20">
                                <i class="fas fa-phone-alt"></i>
                                <span>Contact School</span>
                            </a>
                        </div>
                    </div>
                    <div class="rounded-2xl border border-white/10 bg-white/10 p-5">
                        <p class="text-sm font-bold text-pink-200">Quick Contact</p>
                        <p class="mt-3 text-sm text-slate-200"><i class="fas fa-location-dot mr-2"></i>{{ $contactAddress }}</p>
                        <p class="mt-2 text-sm text-slate-200"><i class="fas fa-phone mr-2"></i>{{ $contactPhonePrimary }}</p>
                        <p class="mt-2 text-sm text-slate-200"><i class="fas fa-envelope mr-2"></i>{{ $contactEmail }}</p>
                    </div>
                </div>
            </div>
        </section>

        <div class="fixed bottom-3 left-1/2 z-40 w-[95%] -translate-x-1/2 rounded-2xl border border-slate-200 bg-white/95 p-2 shadow-xl backdrop-blur md:hidden">
            <div class="grid grid-cols-4 gap-1 text-center text-[11px] font-semibold text-slate-700">
                <a href="#top" class="rounded-lg px-2 py-2 hover:bg-slate-100"><i class="fas fa-house block"></i><span>Home</span></a>
                <a href="#programs" class="rounded-lg px-2 py-2 hover:bg-slate-100"><i class="fas fa-book-open block"></i><span>Programs</span></a>
                <a href="#events" class="rounded-lg px-2 py-2 hover:bg-slate-100"><i class="fas fa-calendar block"></i><span>Events</span></a>
                <a href="#contact-quick" class="rounded-lg px-2 py-2 hover:bg-slate-100"><i class="fas fa-paper-plane block"></i><span>Contact</span></a>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        function homePage() {
            return {
                activeProgram: 'junior',
                activeFaq: null,
                faqs: @js($homeFaqs)
            }
        }
    </script>
@endpush
