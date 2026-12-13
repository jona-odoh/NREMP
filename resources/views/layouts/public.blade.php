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
        $navLinks = [
            ['label' => 'Home', 'route' => 'home'],
            ['label' => 'How It Works', 'route' => 'how-it-works'],
            ['label' => 'Features', 'route' => 'features'],
            ['label' => 'Pricing', 'route' => 'pricing'],
            ['label' => 'API Docs', 'route' => 'api-docs'],
            ['label' => 'Contact', 'route' => 'contact'],
        ];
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
<body class="min-h-screen bg-white text-ink dark:bg-night-950 dark:text-white flex flex-col">
    <header x-data="{ mobileMenuOpen: false, scrolled: false }"
            @scroll.window="scrolled = window.scrollY > 8"
            :class="scrolled ? 'shadow-sm' : ''"
            class="sticky top-0 z-40 border-b border-border bg-white/95 backdrop-blur text-ink transition-shadow duration-200 dark:border-night-800 dark:bg-night-900/95 dark:text-white">
        <div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5">
                <span class="flex h-9 w-9 items-center justify-center rounded-button bg-power-800 text-white font-display font-bold text-sm tracking-tight">
                    RE
                </span>
                <span class="flex items-center gap-1 font-display text-lg font-bold tracking-tight text-power-800 dark:text-white">
                    REMP
                    <span class="inline-block h-2 w-2 rounded-full bg-sun-500" aria-hidden="true"></span>
                </span>
            </a>

            <nav class="hidden lg:flex items-center gap-7 text-sm" aria-label="Main navigation">
                @foreach($navLinks as $item)
                    @php $active = request()->routeIs($item['route']); @endphp
                    <a href="{{ route($item['route']) }}"
                       class="py-1 transition-colors {{ $active ? 'border-b-2 border-sun-500 font-semibold text-power-800 dark:text-white' : 'font-medium text-night-900/70 hover:text-power-800 dark:text-white/75 dark:hover:text-sun-400' }}">
                        {{ $item['label'] }}
                    </a>
                @endforeach
            </nav>

            <div class="flex items-center gap-2.5">
                <button type="button"
                        @click="toggleTheme()"
                        class="inline-flex h-9 w-9 items-center justify-center rounded-button border border-border bg-surface text-ink hover:border-power-600 dark:border-night-700 dark:bg-night-800 dark:text-white/80 transition-colors"
                        aria-label="Toggle color theme">
                    <svg x-show="!dark" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z" />
                    </svg>
                    <svg x-show="dark" x-cloak class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
                    </svg>
                </button>

                @auth
                    <a href="{{ auth()->user()->isSuperAdmin() ? route('super-admin.dashboard') : route('dashboard') }}"
                       class="hidden sm:inline-flex items-center justify-center rounded-button bg-power-800 px-4 py-2 text-sm font-semibold text-white hover:bg-power-700 transition-colors">
                        Open Portal
                    </a>
                @else
                    <a href="{{ route('login') }}"
                       class="hidden sm:inline-flex items-center justify-center rounded-button px-3.5 py-2 text-sm font-medium text-night-900 hover:bg-surface dark:text-white dark:hover:bg-night-800 transition-colors">
                        Login
                    </a>
                    <a href="{{ route('onboarding.register') }}"
                       class="hidden sm:inline-flex items-center justify-center rounded-button bg-power-800 px-4 py-2 text-sm font-semibold text-white hover:bg-power-700 transition-colors">
                        Start Free Trial
                    </a>
                @endauth

                <button type="button"
                        @click="mobileMenuOpen = !mobileMenuOpen"
                        :aria-expanded="mobileMenuOpen.toString()"
                        aria-label="Toggle mobile menu"
                        class="inline-flex h-9 w-9 items-center justify-center rounded-button border border-border text-ink hover:bg-surface dark:border-night-700 dark:text-white lg:hidden">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </button>
            </div>
        </div>

        <!-- Mobile Slide-Down Panel -->
        <div x-show="mobileMenuOpen" x-transition style="display: none;" class="border-t border-border bg-white px-4 py-4 space-y-1.5 text-sm dark:border-night-800 dark:bg-night-900 lg:hidden">
            @foreach($navLinks as $item)
                @php $active = request()->routeIs($item['route']); @endphp
                <a href="{{ route($item['route']) }}"
                   @click="mobileMenuOpen = false"
                   class="block rounded-button px-3 py-2 {{ $active ? 'bg-power-50 font-semibold text-power-800 dark:bg-night-800 dark:text-white' : 'font-medium text-night-900/80 hover:bg-surface dark:text-white/80 dark:hover:bg-night-800' }}">
                    {{ $item['label'] }}
                </a>
            @endforeach
            <div class="flex flex-col gap-2 pt-3 border-t border-border dark:border-night-800">
                <a href="{{ route('login') }}" class="block rounded-button border border-border px-3 py-2 text-center font-medium text-ink dark:border-night-700 dark:text-white">Login</a>
                <a href="{{ route('onboarding.register') }}" class="block rounded-button bg-power-800 px-3 py-2 text-center font-semibold text-white">Start Free Trial</a>
            </div>
        </div>
    </header>

    <main class="flex-1 bg-white dark:bg-night-950">
        {{ $slot }}
    </main>

    <footer class="border-t border-border bg-white dark:border-night-800 dark:bg-night-900">
        <div class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-4 px-4 py-8 text-xs text-muted sm:flex-row sm:px-6 lg:px-8">
            <p>&copy; 2026 REMP &middot; Version v2.0 &middot; Federal Republic of Nigeria</p>
            <div class="flex flex-wrap items-center justify-center gap-4">
                <a href="{{ route('home') }}" class="hover:text-power-800 dark:hover:text-power-100">Home</a>
                <a href="{{ route('how-it-works') }}" class="hover:text-power-800 dark:hover:text-power-100">How It Works</a>
                <a href="{{ route('features') }}" class="hover:text-power-800 dark:hover:text-power-100">Features</a>
                <a href="{{ route('pricing') }}" class="hover:text-power-800 dark:hover:text-power-100">Pricing</a>
                <a href="{{ route('api-docs') }}" class="hover:text-power-800 dark:hover:text-power-100">API Docs</a>
                <a href="{{ route('contact') }}" class="hover:text-power-800 dark:hover:text-power-100">Contact</a>
                <a href="{{ route('terms') }}" class="hover:text-power-800 dark:hover:text-power-100">Terms</a>
                <a href="{{ route('privacy') }}" class="hover:text-power-800 dark:hover:text-power-100">Privacy</a>
                <a href="{{ route('cookies') }}" class="hover:text-power-800 dark:hover:text-power-100">Cookies</a>
                <a href="{{ route('login') }}" class="hover:text-power-800 dark:hover:text-power-100">Login</a>
                <a href="{{ route('onboarding.register') }}" class="hover:text-power-800 dark:hover:text-power-100">Register</a>
            </div>
        </div>
    </footer>

    @livewireScripts
</body>
</html>
