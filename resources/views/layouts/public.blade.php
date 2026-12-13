@props([
    'title' => config('app.name', 'REMP') . ' — National Rural Electrification Platform',
    'description' => 'National Rural Electrification Needs Assessment and Planning Platform for Nigeria.',
    'ogImage' => null,
    'showRssLink' => false,
])
<!DOCTYPE html>
<html lang="en" x-data="{ dark: localStorage.getItem('remp_theme') === 'dark' }" :class="{ 'dark': dark }" x-init="$watch('dark', val => localStorage.setItem('remp_theme', val ? 'dark' : 'light'))">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="{{ $description }}">
    <meta property="og:title" content="{{ $title }}">
    <meta property="og:description" content="{{ $description }}">
    @if($ogImage)
        <meta property="og:image" content="{{ $ogImage }}">
    @endif
    @if($showRssLink)
        <link rel="alternate" type="application/rss+xml" title="REMP News and Insights RSS" href="{{ route('blog.feed') }}">
    @endif
    <title>{{ $title }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Sora:wght@600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen flex flex-col bg-white text-ink font-sans antialiased dark:bg-night-950 dark:text-white">
    <a
        href="#main-content"
        class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-button focus:bg-power-800 focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-white focus:outline-none focus:ring-2 focus:ring-power-600"
    >
        Skip to content
    </a>

    @php
        $navLinks = [
            ['label' => 'Home', 'route' => 'home', 'href' => route('home'), 'match' => request()->routeIs('home')],
            ['label' => 'How It Works', 'route' => 'how-it-works', 'href' => route('how-it-works'), 'match' => request()->routeIs('how-it-works')],
            ['label' => 'Features', 'route' => 'features', 'href' => route('features'), 'match' => request()->routeIs('features')],
            ['label' => 'Blog', 'route' => 'blog.index', 'href' => route('blog.index'), 'match' => request()->is('blog*')],
            ['label' => 'Pricing', 'route' => 'pricing', 'href' => route('pricing'), 'match' => request()->routeIs('pricing')],
            ['label' => 'API Docs', 'route' => 'api-docs', 'href' => route('api-docs'), 'match' => request()->routeIs('api-docs')],
            ['label' => 'Contact', 'route' => 'contact', 'href' => route('contact'), 'match' => request()->routeIs('contact')],
        ];
    @endphp

    <header
        x-data="{ mobileOpen: false, scrolled: false }"
        @scroll.window="scrolled = window.scrollY > 10"
        :class="scrolled ? 'shadow-sm' : ''"
        class="sticky top-0 z-40 border-b border-border bg-white transition-shadow dark:border-night-800 dark:bg-night-950"
    >
        <div class="mx-auto flex max-w-7xl items-center justify-between px-4 py-4 sm:px-6 lg:px-8">
            <a href="{{ route('home') }}" class="flex items-center gap-2 focus:outline-none focus:ring-2 focus:ring-power-600 rounded-button">
                <span class="font-display text-xl font-bold text-power-800 dark:text-white">REMP</span>
                <span class="h-2.5 w-2.5 rounded-full bg-sun-500" aria-hidden="true"></span>
            </a>

            <nav aria-label="Primary navigation" class="hidden items-center gap-7 lg:flex">
                @foreach($navLinks as $link)
                    @php $active = $link['match']; @endphp
                    <a
                        href="{{ $link['href'] }}"
                        @if($active) aria-current="page" @endif
                        class="py-1 text-sm transition focus:outline-none focus:ring-2 focus:ring-power-600 {{ $active ? 'border-b-2 border-sun-500 font-semibold text-power-800 dark:text-white' : 'font-medium text-ink hover:text-power-800 dark:text-white dark:hover:text-power-100' }}"
                    >
                        {{ $link['label'] }}
                    </a>
                @endforeach
            </nav>

            <div class="flex items-center gap-3">
                <button
                    type="button"
                    @click="dark = !dark"
                    class="rounded-button border border-border px-2.5 py-1.5 text-xs font-medium text-ink transition hover:bg-surface focus:outline-none focus:ring-2 focus:ring-power-600 dark:border-night-700 dark:text-white dark:hover:bg-night-800"
                    aria-label="Toggle color theme"
                >
                    <span x-show="!dark">Dark</span>
                    <span x-show="dark" x-cloak>Light</span>
                </button>

                @auth
                    <a
                        href="{{ route('dashboard') }}"
                        class="hidden rounded-button bg-power-800 px-4 py-2 text-xs font-semibold text-white transition hover:bg-power-700 focus:outline-none focus:ring-2 focus:ring-power-600 sm:inline-flex"
                    >
                        Open Dashboard
                    </a>
                @else
                    <a
                        href="{{ route('login') }}"
                        class="hidden rounded-button px-3 py-2 text-sm font-medium text-ink transition hover:text-power-800 focus:outline-none focus:ring-2 focus:ring-power-600 dark:text-white dark:hover:text-power-100 sm:inline-flex"
                    >
                        Login
                    </a>
                    <a
                        href="{{ route('onboarding.register') }}"
                        class="hidden rounded-button bg-power-800 px-4 py-2 text-sm font-semibold text-white transition hover:bg-power-700 focus:outline-none focus:ring-2 focus:ring-power-600 sm:inline-flex"
                    >
                        Start Free Trial
                    </a>
                @endauth

                <button
                    type="button"
                    @click="mobileOpen = !mobileOpen"
                    :aria-expanded="mobileOpen.toString()"
                    aria-controls="public-mobile-nav"
                    aria-label="Toggle navigation menu"
                    class="inline-flex items-center justify-center rounded-button border border-border p-2 text-ink transition hover:bg-surface focus:outline-none focus:ring-2 focus:ring-power-600 dark:border-night-700 dark:text-white lg:hidden"
                >
                    <svg x-show="!mobileOpen" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                    <svg x-show="mobileOpen" x-cloak class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>

        <nav
            id="public-mobile-nav"
            aria-label="Mobile navigation"
            x-show="mobileOpen"
            x-cloak
            class="border-t border-border bg-white px-4 py-4 dark:border-night-800 dark:bg-night-950 lg:hidden"
        >
            <div class="flex flex-col space-y-2">
                @foreach($navLinks as $link)
                    @php $active = $link['match']; @endphp
                    <a
                        href="{{ $link['href'] }}"
                        @if($active) aria-current="page" @endif
                        class="rounded-button px-3 py-2 text-sm {{ $active ? 'bg-power-50 font-semibold text-power-800 dark:bg-night-800 dark:text-white' : 'font-medium text-ink hover:bg-surface dark:text-white dark:hover:bg-night-800' }}"
                    >
                        {{ $link['label'] }}
                    </a>
                @endforeach
                <div class="flex flex-col gap-2 pt-3 border-t border-border dark:border-night-800">
                    @auth
                        <a href="{{ route('dashboard') }}" class="rounded-button bg-power-800 px-4 py-2.5 text-center text-sm font-semibold text-white">Open Dashboard</a>
                    @else
                        <a href="{{ route('login') }}" class="rounded-button border border-border px-4 py-2.5 text-center text-sm font-medium text-ink dark:border-night-700 dark:text-white">Login</a>
                        <a href="{{ route('onboarding.register') }}" class="rounded-button bg-power-800 px-4 py-2.5 text-center text-sm font-semibold text-white">Start Free Trial</a>
                    @endauth
                </div>
            </div>
        </nav>
    </header>

    <main id="main-content" class="flex-1 bg-white dark:bg-night-950">
        {{ $slot }}
    </main>

    <footer class="border-t border-border bg-white dark:border-night-800 dark:bg-night-900">
        <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8 space-y-6">
            <div class="flex flex-col items-start justify-between gap-6 md:flex-row md:items-center">
                <div class="space-y-1">
                    <p class="font-display text-base font-bold text-power-800 dark:text-white">{{ config('app.name', 'REMP') }} — REMP</p>
                    <p class="text-xs text-muted">
                        Contact:
                        <a href="mailto:{{ config('mail.from.address', 'hello@remp.com.ng') }}" class="font-medium text-power-800 underline dark:text-power-100">
                            {{ config('mail.from.address', 'hello@remp.com.ng') }}
                        </a>
                    </p>
                </div>

                <nav aria-label="Footer navigation" class="flex flex-wrap items-center gap-x-5 gap-y-2 text-xs text-ink dark:text-white">
                    <a href="{{ route('home') }}" class="hover:text-power-800 transition">Home</a>
                    <a href="{{ route('how-it-works') }}" class="hover:text-power-800 transition">How It Works</a>
                    <a href="{{ route('features') }}" class="hover:text-power-800 transition">Features</a>
                    <a href="{{ route('blog.index') }}" class="hover:text-power-800 transition">Blog</a>
                    <a href="{{ route('blog.feed') }}" class="hover:text-power-800 transition">RSS</a>
                    <a href="{{ route('pricing') }}" class="hover:text-power-800 transition">Pricing</a>
                    <a href="{{ route('api-docs') }}" class="hover:text-power-800 transition">API Docs</a>
                    <a href="{{ route('contact') }}" class="hover:text-power-800 transition">Contact</a>
                    <a href="{{ route('terms') }}" class="hover:text-power-800 transition">Terms</a>
                    <a href="{{ route('privacy') }}" class="hover:text-power-800 transition">Privacy</a>
                    <a href="{{ route('cookies') }}" class="hover:text-power-800 transition">Cookies</a>
                    <a href="{{ route('refund-policy') }}" class="hover:text-power-800 transition">Refund Policy</a>
                    <a href="{{ route('login') }}" class="hover:text-power-800 transition">Login</a>
                    <a href="{{ route('onboarding.register') }}" class="hover:text-power-800 transition">Register</a>
                </nav>
            </div>

            <div class="flex flex-col items-start justify-between gap-2 pt-4 text-xs text-muted sm:flex-row sm:items-center">
                <p>&copy; 2026 REMP. All rights reserved. Version v2.0.</p>
                <p>Photos: Unsplash / Pexels — illustrative, not REMP project photos. All REMP dashboard mockups are original.</p>
            </div>
        </div>
    </footer>

    <x-cookie-banner />

    @livewireScripts
</body>
</html>
