<x-public-layout :title="$tenant->name . ' — REMP State Portal'">
    <section class="relative overflow-hidden bg-night-900 text-white">
        <div class="pointer-events-none absolute inset-0 bg-gradient-to-br from-night-950 via-night-900 to-power-800/40"></div>
        <div class="relative mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8">
            <x-badge variant="sun" class="mb-4">{{ $tenant->state?->name ?? 'State' }} Portal &middot; {{ $tenant->state?->zone ?? 'Nigeria' }}</x-badge>
            <h1 class="font-display text-3xl font-bold tracking-tight text-white sm:text-4xl">
                {{ $tenant->name }}
            </h1>
            <p class="mt-4 max-w-2xl text-base text-white/80">
                Official state rural electrification planning workspace on REMP v2.0.
            </p>
            <div class="mt-8 flex flex-wrap gap-3">
                <x-button variant="accent" :href="route('tenant.path.report', ['tenantSlug' => $tenant->slug])">
                    Report Power Need
                </x-button>
                <x-button variant="primary" :href="route('tenant.path.track', ['tenantSlug' => $tenant->slug])">
                    Track Report
                </x-button>
                @auth
                    <x-button variant="secondary" :href="route('tenant.path.dashboard', ['tenantSlug' => $tenant->slug])">
                        Open State Dashboard
                    </x-button>
                @else
                    <x-button variant="secondary" :href="route('login')">
                        Staff Sign In
                    </x-button>
                @endauth
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
            <x-stat label="Public Reports" :value="number_format($reportStats['total_reports'] ?? 0)" helper="Logged for this state" accent="sun" />
            <x-stat label="Communities Reported" :value="number_format($reportStats['communities_reported'] ?? 0)" helper="Settlements needing power" accent="sky" />
            <x-stat label="LGAs" :value="number_format($metrics['lgas_count'])" helper="Mapped local government areas" accent="power" />
            <x-stat label="Wards" :value="number_format($metrics['wards_count'])" helper="Administrative wards" accent="success" />
        </div>
    </section>
</x-public-layout>
