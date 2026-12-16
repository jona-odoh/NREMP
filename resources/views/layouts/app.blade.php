<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}"
      x-data="{
          dark: localStorage.getItem('remp_theme') === 'dark',
          sidebarOpen: false,
          isOnline: navigator.onLine,
          justReconnected: false,
          toggleTheme() {
              this.dark = !this.dark;
              localStorage.setItem('remp_theme', this.dark ? 'dark' : 'light');
              document.documentElement.classList.toggle('dark', this.dark);
          }
      }"
      x-init="
          document.documentElement.classList.toggle('dark', dark);
          window.addEventListener('offline', () => { isOnline = false; justReconnected = false; });
          window.addEventListener('online', () => { isOnline = true; justReconnected = true; });
      "
      :class="{ 'dark': dark }">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Rural Electrification Decision Support System' }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Sora:wght@600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-surface text-ink dark:bg-night-950 dark:text-white">
    <div class="flex min-h-screen">
        <!-- Mobile Sidebar Backdrop -->
        <div x-show="sidebarOpen"
             x-transition.opacity
             @click="sidebarOpen = false"
             class="fixed inset-0 z-40 bg-night-950/60 lg:hidden"
             style="display: none;"></div>

        <!-- Sidebar -->
        <x-sidebar :current-tenant="$currentTenant ?? app(\App\Services\TenantContext::class)->get()" />

        <!-- Main Column -->
        <div class="flex min-w-0 flex-1 flex-col lg:pl-64">
            <!-- Topbar -->
            <header class="sticky top-0 z-30 flex h-16 items-center justify-between border-b border-border bg-card/95 px-4 backdrop-blur dark:border-night-800 dark:bg-night-900/95 sm:px-6 lg:px-8">
                <div class="flex items-center gap-3">
                    <button type="button"
                            @click="sidebarOpen = !sidebarOpen"
                            class="inline-flex h-9 w-9 items-center justify-center rounded-button border border-border text-ink hover:bg-surface dark:border-night-700 dark:text-white dark:hover:bg-night-800 lg:hidden"
                            aria-label="Open navigation">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>

                    @php
                        $activeTenant = app(\App\Services\TenantContext::class)->get();
                    @endphp
                    <div class="flex items-center gap-2">
                        <span class="font-display text-sm font-semibold text-ink dark:text-white">
                            {{ $activeTenant ? $activeTenant->name : 'Federal Coordination Portal' }}
                        </span>
                        @if($activeTenant)
                            <x-badge variant="power">{{ strtoupper($activeTenant->state?->code ?? $activeTenant->slug) }}</x-badge>
                        @else
                            <x-badge variant="sun">FEDERAL</x-badge>
                        @endif
                    </div>
                </div>

                <div class="flex items-center gap-3">
                    <span x-show="!isOnline" style="display: none;" class="inline-flex items-center rounded-full bg-sun-100 px-2.5 py-1 text-xs font-semibold text-earth-700">
                        Offline â€” drafts saved locally
                    </span>
                    @auth
                        <livewire:notifications.notification-bell />
                        @if(auth()->user()->isSuperAdmin())
                            @php
                                $allTenants = \App\Models\Tenant::query()->orderBy('name')->get(['id', 'name', 'slug']);
                            @endphp
                            <div class="hidden sm:block">
                                <select aria-label="Switch Tenant"
                                        onchange="if (this.value) { window.location.href = this.value; }"
                                        class="rounded-button border border-border bg-surface px-3 py-1.5 text-xs font-medium text-ink focus:border-power-600 focus:outline-none dark:border-night-700 dark:bg-night-800 dark:text-white">
                                    <option value="{{ route('platform.dashboard') }}" @selected(!$activeTenant)>Federal Platform</option>
                                    @foreach($allTenants as $t)
                                        <option value="{{ route('tenant.path.dashboard', ['tenantSlug' => $t->slug]) }}" @selected($activeTenant?->id === $t->id)>
                                            {{ $t->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        @endif
                    @endauth

                    <button type="button"
                            @click="toggleTheme()"
                            class="inline-flex h-9 w-9 items-center justify-center rounded-button border border-border bg-surface text-ink hover:bg-power-50 dark:border-night-700 dark:bg-night-800 dark:text-white dark:hover:bg-night-700 transition-colors"
                            aria-label="Toggle color theme">
                        <svg x-show="!dark" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z" />
                        </svg>
                        <svg x-show="dark" style="display: none;" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
                        </svg>
                    </button>

                    @auth
                        <div class="flex items-center gap-2 border-l border-border pl-3 dark:border-night-700">
                            <div class="hidden text-right sm:block">
                                <p class="text-xs font-semibold text-ink dark:text-white">{{ auth()->user()->name }}</p>
                                <p class="text-[11px] text-muted">{{ auth()->user()->email }}</p>
                            </div>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit"
                                        class="rounded-button border border-border px-3 py-1.5 text-xs font-medium text-muted hover:border-danger hover:text-danger dark:border-night-700 transition-colors">
                                    Sign Out
                                </button>
                            </form>
                        </div>
                    @endauth
                </div>
            </header>

            <!-- Page Content -->
            <main class="flex-1 p-4 sm:p-6 lg:p-8">
                <div x-show="justReconnected" style="display: none;" class="mb-4 flex items-center justify-between rounded-card border border-power-500/40 bg-power-50 px-4 py-2.5 text-xs font-semibold text-power-800 dark:bg-power-900/40 dark:text-power-100">
                    <span>Back online â€” Sync now from Field Visits &amp; Drafts.</span>
                    <button type="button" @click="justReconnected = false" class="underline">Dismiss</button>
                </div>

                @if (session('status'))
                    <div class="mb-6 rounded-card border border-power-500/30 bg-power-50 px-4 py-3 text-sm font-medium text-power-800 dark:bg-power-900/40 dark:text-power-100">
                        {{ session('status') }}
                    </div>
                @endif

                {{ $slot }}
            </main>
        </div>
    </div>

    @livewireScripts
</body>
</html>
