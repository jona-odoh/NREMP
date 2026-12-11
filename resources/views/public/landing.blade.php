<x-public-layout title="REMP v2.0 — National Rural Electrification Needs Assessment & Planning Platform">
    <!-- Hero -->
    <section class="relative overflow-hidden bg-night-900 text-white">
        <div class="pointer-events-none absolute inset-0 bg-gradient-to-br from-night-950 via-night-900 to-sun-600/25"></div>
        <div class="relative mx-auto max-w-7xl px-4 py-20 sm:px-6 lg:px-8 lg:py-24">
            <div class="max-w-3xl">
                <x-badge variant="sun" class="mb-4">Federal Republic of Nigeria &middot; REMP v2.0</x-badge>
                <h1 class="font-display text-3xl font-bold tracking-tight text-white sm:text-5xl">
                    National Rural Electrification Needs Assessment &amp; Planning Platform
                </h1>
                <p class="mt-5 text-base leading-relaxed text-white/80 sm:text-lg">
                    A unified multi-tenant federal and state planning system covering 36 States and the FCT, 774 Local Government Areas, and over 100,000 rural communities.
                </p>
                <div class="mt-8 flex flex-wrap items-center gap-4">
                    <x-button variant="accent" size="lg" :href="route('public.report')">
                        Report Power Need
                    </x-button>
                    <x-button variant="primary" size="lg" :href="route('public.track')">
                        Track Report
                    </x-button>
                    <x-button variant="secondary" size="lg" href="#portals">
                        Browse State Portals
                    </x-button>
                </div>
            </div>
        </div>
    </section>

    <!-- Live Reporting & Coverage KPIs -->
    <section id="coverage" class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
            <x-stat label="Public Reports" :value="number_format($reportStats['total_reports'] ?? 0)" helper="Submitted across web and SMS" accent="sun" />
            <x-stat label="Communities Reported" :value="number_format($reportStats['communities_reported'] ?? 0)" helper="Unique settlements with needs logged" accent="sky" />
            <x-stat label="States Covered" :value="number_format($reportStats['states_covered'] ?? 0) . ' / ' . number_format($summary['states'])" helper="36 States + Federal Capital Territory" accent="power" />
            <x-stat label="Active State Portals" :value="number_format($tenants->count())" :helper="number_format($summary['lgas']) . ' official LGAs mapped'" accent="success" />
        </div>
    </section>

    <!-- Active State Portals -->
    <section id="portals" class="mx-auto max-w-7xl px-4 pb-20 sm:px-6 lg:px-8">
        <x-page-header
            title="Active State Portals"
            subtitle="Each state operates an isolated tenant workspace accessible by subdomain or path."
        />

        @if($tenants->isEmpty())
            <x-empty-state
                title="No State Portals Onboarded Yet"
                description="Sign in as a Federal Super Administrator to onboard the first state electrification agency."
            />
        @else
            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($tenants as $tenant)
                    <x-card :title="$tenant->name" :subtitle="$tenant->state?->name . ' (' . ($tenant->state?->zone ?? 'Nigeria') . ')'">
                        <x-slot:header>
                            <x-badge :variant="$tenant->status->badgeVariant()">{{ $tenant->status->label() }}</x-badge>
                        </x-slot:header>

                        <div class="space-y-2 text-xs text-muted">
                            <p><span class="font-medium text-ink dark:text-white">Subdomain:</span> {{ $tenant->slug }}.{{ config('app.domain', 'remp.com.ng') }}</p>
                            <p><span class="font-medium text-ink dark:text-white">Path URL:</span> /{{ $tenant->slug }}</p>
                        </div>

                        <div class="mt-5 flex items-center justify-between border-t border-border pt-4 dark:border-night-800">
                            <span class="text-xs text-muted">{{ $tenant->lgas_count }} LGAs</span>
                            <x-button size="sm" :href="route('tenant.path.landing', ['tenantSlug' => $tenant->slug])">
                                Open Portal
                            </x-button>
                        </div>
                    </x-card>
                @endforeach
            </div>
        @endif
    </section>
</x-public-layout>
