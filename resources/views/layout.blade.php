<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#ffffff">
    <title>@yield('title') - {{ config('app.name') }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="preload" href="{{ asset('fonts/inter.woff2') }}" as="font" type="font/woff2" crossorigin>
    {{-- The version makes browsers load new styles after an update. --}}
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    <script src="{{ asset('js/app.js') }}?v={{ filemtime(public_path('js/app.js')) }}" defer></script>
    @auth
        {{-- Runs before the first paint, so a collapsed sidebar does not flash open. --}}
        <script>
            try {
                document.documentElement.classList.toggle('nav-closed', localStorage.getItem('nav') === 'closed');
            } catch {}
        </script>
    @endauth
</head>
<body class="@auth app @endauth">
    @auth
        <header class="sidebar" id="sidebar">
            <button class="nav-toggle" type="button" aria-controls="sidebar" aria-expanded="true" aria-label="Navigation" data-nav-toggle hidden><x-icon name="menu"/></button>
            <a class="brand" href="{{ route('dashboard') }}">
                <img src="{{ asset('favicon.svg') }}" alt="" width="32" height="32">
                <span>{{ config('app.name') }}</span>
            </a>
            <nav class="nav" aria-label="Main">
                <a href="{{ route('dashboard') }}" @if (request()->routeIs('dashboard')) aria-current="page" @endif><x-icon name="dashboard"/> <span>Dashboard</span></a>
                <a href="{{ route('assets.index') }}" @if (request()->routeIs('assets.index', 'assets.edit')) aria-current="page" @endif><x-icon name="list"/> <span>Assets</span></a>
                <a href="{{ route('assets.create') }}" @if (request()->routeIs('assets.create')) aria-current="page" @endif><x-icon name="plus"/> <span>Add asset</span></a>
            </nav>
            <p class="schedule">
                <span>Daily check and reminders</span>
                <strong>{{ config('reminder.daily_at') }}</strong>
                <span>{{ str_replace('_', ' ', config('app.timezone')) }}</span>
            </p>
            <form class="logout" method="post" action="{{ route('logout') }}">
                @csrf
                <button type="submit"><x-icon name="logout"/> <span>Log out</span></button>
            </form>
        </header>
    @endauth

    <main class="@yield('main-class', 'page')">
        @if (session('success'))
            <p class="flash flash-success" role="status"><x-icon name="check"/> <span>{{ session('success') }}</span></p>
        @endif
        @if (session('error'))
            <p class="flash flash-error" role="alert"><x-icon name="alert"/> <span>{{ session('error') }}</span></p>
        @endif

        @yield('content')
    </main>
</body>
</html>
