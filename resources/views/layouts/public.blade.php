<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}"
      x-data="{
          dark: localStorage.getItem('remp_theme') === 'dark',
          toggleTheme() {
              this.dark = !this.dark;
              localStorage.setItem('remp_theme', this.dark ? 'dark' : 'light');
              document.documentElement.classList.toggle('dark', this.dark);
          }
      }"
      x-init="document.documentElement.classList.toggle('dark', dark)"
      :class="{ 'dark': dark }">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @php
        $pageTitle = $title ?? 'REMP — National Rural Electrification Planning Platform';
        $pageDescription = $description ?? 'National Rural Electrification Needs Assessment and Planning Platform covering Nigeria\'s 36 States + FCT, 774 LGAs, and 100,000+ rural communities.';
    @endphp
    <title>{{ $pageTitle }}</title>
    <meta name="description" content="{{ $pageDescription }}">
    <meta property="og:title" content="{{ $pageTitle }}">
    <meta property="og:description" content="{{ $pageDescription }}">
    <meta property="og:type" content="website">
    <link rel="icon" href="{{ asset('favicon.ico') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Sora:wght@600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-surface text-ink dark:bg-night-950 dark:text-white flex flex-col">
    <header class="sticky top-0 z-40 border-b border-night-800 bg-night-900/95 backdrop-blur text-white">
        <div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">
            <a href="{{ route('home') }}" class="flex items-center gap-3">
                <span class="flex h-9 w-9 items-center justify-center rounded-button bg-sun-500 text-night-900 font-display font-bold text-sm tracking-tight">
                    RE
                </span>
                <div class="leading-tight">
                    <span class="block font-display text-sm font-bold tracking-wide text-white">REMP</span>
                    <span class="block text-[11px] text-power-100/80">Rural Electrification Platform</span>
                </div>
            </a>

            <nav class="hidden md:flex items-center gap-6 text-sm font-medium text-white/80">
                <a href="{{ route('home') }}" class="hover:text-sun-400 transition-colors">Overview</a>
                <a href="{{ route('pricing') }}" class="hover:text-sun-400 transition-colors">Pricing</a>
                <a href="{{ route('public.report') }}" class="hover:text-sun-400 transition-colors">Report Power Need</a>
                <a href="{{ route('public.track') }}" class="hover:text-sun-400 transition-colors">Track Report</a>
                <a href="{{ route('api-docs') }}" class="hover:text-sun-400 transition-colors">API Docs</a>
            </nav>

            <div class="flex items-center gap-3">
                <button type="button"
                        @click="toggleTheme()"
                        class="inline-flex h-9 w-9 items-center justify-center rounded-button border border-night-700 bg-night-800 text-white/80 hover:text-sun-400 transition-colors"
                        aria-label="Toggle color theme">
                    <svg x-show="!dark" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z" />
                    </svg>
                    <svg x-show="dark" x-cloak class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
                    </svg>
                </button>

                @auth
                    <a href="{{ auth()->user()->isSuperAdmin() ? route('platform.dashboard') : route('dashboard') }}"
                       class="inline-flex items-center justify-center rounded-button bg-sun-500 px-4 py-2 text-sm font-semibold text-night-900 hover:bg-sun-400 transition-colors">
                        Open Portal
                    </a>
                @else
                    <a href="{{ route('login') }}"
                       class="inline-flex items-center justify-center rounded-button bg-sun-500 px-4 py-2 text-sm font-semibold text-night-900 hover:bg-sun-400 transition-colors">
                        Sign In
                    </a>
                @endauth
            </div>
        </div>
    </header>

    <main class="flex-1">
        {{ $slot }}
    </main>

    <footer class="border-t border-border dark:border-night-800 bg-card dark:bg-night-900">
        <div class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-4 px-4 py-6 text-xs text-muted sm:flex-row sm:px-6 lg:px-8">
            <p>&copy; 2026 REMP &middot; Version v2.0 &middot; Federal Republic of Nigeria</p>
            <div class="flex flex-wrap items-center gap-4">
                <a href="{{ route('pricing') }}" class="hover:text-power-700 dark:hover:text-power-100">Pricing</a>
                <a href="{{ route('terms') }}" class="hover:text-power-700 dark:hover:text-power-100">Terms</a>
                <a href="{{ route('privacy') }}" class="hover:text-power-700 dark:hover:text-power-100">Privacy</a>
                <a href="{{ route('cookies') }}" class="hover:text-power-700 dark:hover:text-power-100">Cookies</a>
                <a href="{{ route('api-docs') }}" class="hover:text-power-700 dark:hover:text-power-100">API Docs</a>
                <a href="{{ route('login') }}" class="hover:text-power-700 dark:hover:text-power-100">Login</a>
                <a href="{{ route('onboarding.register') }}" class="hover:text-power-700 dark:hover:text-power-100">Register</a>
            </div>
        </div>
    </footer>

    @livewireScripts
</body>
</html>
