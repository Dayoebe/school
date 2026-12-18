<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">

    <meta name="description"
        content="{{ config('app.name', 'Elites International College') }} - private results management portal.">
    <meta name="keywords"
        content="Elites International School, Results, Academic Records, School Report, Result Management">
    <meta name="author" content="{{ config('app.name', 'Elites International College') }}">
    <meta name="robots" content="noindex, nofollow, noarchive">
    <meta name="googlebot" content="noindex, nofollow, noarchive">

    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="canonical" href="{{ url()->current() }}">
    <link rel="icon" href="{{ asset(config('app.favicon', 'logo.png')) }}" type="image/png">
    <link rel="shortcut icon" href="{{ asset(config('app.favicon', 'logo.png')) }}" type="image/png">
    @include('partials.pwa-head', [
        'pwaThemeColor' => '#087eae',
        'pwaTitle' => $title ?? config('app.name', 'School Portal'),
        'pwaIcon' => asset(config('app.logo', 'logo.png')),
    ])

    <meta property="og:title" content="{{ $title ?? config('app.name', 'Elites International College') }}">
    <meta property="og:description" content="Results dashboard for uploads, analytics, and class/student performance tracking.">
    <meta property="og:image" content="{{ asset(config('app.logo', 'logo.png')) }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ config('app.name', 'Elites International College') }}">

    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $title ?? config('app.name', 'Elites International College') }}">
    <meta name="twitter:description" content="Results dashboard for uploads, analytics, and class/student performance tracking.">
    <meta name="twitter:image" content="{{ asset(config('app.logo', 'logo.png')) }}">

    <title>{{ $title ?? config('app.name', 'Elites International College') }}</title>

    @vite('resources/css/app.css')
    <livewire:styles />
    @include('partials.pwa-register', ['pwaThemeColor' => '#087eae'])
</head>

<body class="dashboard-ui font-sans">
    @include('partials.dashboard-shell', [
        'dashboardTitle' => $title ?? 'Results',
        'dashboardDescription' => $description ?? null,
        'dashboardIcon' => $icon ?? 'fas fa-chart-bar',
        'dashboardSlot' => $slot,
    ])

    @include('partials.livewire-scripts')
    @stack('scripts')
</body>

</html>
