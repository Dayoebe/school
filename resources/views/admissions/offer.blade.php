@extends('layouts.app', ['mode' => 'public'])

@section('title', 'Admission Offer')

@section('content')
    <main class="min-h-screen bg-slate-100 px-4 py-12 sm:py-20">
        <div class="mx-auto max-w-2xl rounded-3xl border border-slate-200 bg-white p-6 shadow-xl sm:p-10">
            <p class="text-xs font-black uppercase tracking-[.22em] text-red-600">Elite International College</p>
            <h1 class="mt-3 text-3xl font-black text-slate-950">Admission offer</h1>
            <p class="mt-3 text-slate-600">Reference {{ $admission->reference_no }} · {{ $admission->student_name }} · {{ $admission->myClass?->name }}</p>

            @if(session('success'))
                <div class="mt-6 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-emerald-800">{{ session('success') }}</div>
            @endif

            @if($admission->status === 'accepted' || $admission->status === 'enrolled')
                <div class="mt-6 rounded-2xl bg-emerald-50 p-5 text-emerald-900">
                    <h2 class="font-black">Offer accepted</h2>
                    <p class="mt-2 text-sm">Accepted by {{ $admission->accepted_by_name }} on {{ $admission->accepted_at?->format('d M Y, g:i A') }}. The admissions team will confirm the remaining steps.</p>
                </div>
            @elseif($valid)
                <div class="mt-6 rounded-2xl bg-slate-50 p-5 text-sm leading-6 text-slate-700">This offer expires {{ $admission->offer_expires_at?->format('d M Y, g:i A') }}. Confirm the responsible guardian or applicant name below to accept it.</div>
                <form method="POST" action="{{ route('admission.offer.accept', [$admission->reference_no, $token]) }}" class="mt-6 space-y-4">
                    @csrf
                    <label class="block"><span class="text-sm font-bold text-slate-700">Accepted by</span><input name="accepted_by_name" value="{{ old('accepted_by_name') }}" maxlength="255" required class="mt-2 w-full rounded-xl border-slate-300"></label>
                    @error('accepted_by_name')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                    @error('offer')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                    <button class="w-full rounded-xl bg-red-700 px-5 py-3 font-black text-white">Accept admission offer</button>
                </form>
            @else
                <div class="mt-6 rounded-2xl border border-amber-200 bg-amber-50 p-5 text-amber-900">This offer link is invalid, expired, or no longer available. Contact the school using the details on the admission page.</div>
            @endif

            <a href="{{ route('admission') }}" class="mt-6 inline-block text-sm font-bold text-red-700">Return to admissions</a>
        </div>
    </main>
@endsection
