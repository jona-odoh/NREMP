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
            <x-stat label="Communities Reported" :value="number_format($landingStats['communities_reported'] ?? ($reportStats['total_reports'] ?? 0))" helper="Submitted across web and SMS" accent="sun" />
            <x-stat label="States Covered" :value="number_format($landingStats['states_covered'] ?? ($reportStats['states_covered'] ?? 0)) . ' / ' . number_format($summary['states'])" helper="36 States + Federal Capital Territory" accent="power" />
            <x-stat label="Total Demand Assessed" :value="number_format($landingStats['total_demand_kw'] ?? 0, 1) . ' kW'" helper="Aggregated across active assessments" accent="sky" />
            <x-stat label="Communities Verified" :value="number_format($landingStats['communities_verified'] ?? 0)" helper="Field-verified electrification needs" accent="success" />
        </div>
    </section>

    <!-- How REMP Works -->
    <section class="mx-auto max-w-7xl px-4 pb-14 sm:px-6 lg:px-8">
        <x-page-header
            title="How REMP Works"
            subtitle="From citizen reporting to funded rural electrification projects in four transparent stages."
        />
        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
            @foreach([
                ['step' => '01', 'title' => 'Report', 'desc' => 'Residents and community leaders submit power needs via mobile web or SMS with GPS coordinates.'],
                ['step' => '02', 'title' => 'Verify', 'desc' => 'LGA Officers and Field Collectors conduct ground-truthing visits and verify institutional needs.'],
                ['step' => '03', 'title' => 'Assess', 'desc' => 'Energy Analysts model household and institutional loads, FRD need scores, and optimal solar/grid solutions.'],
                ['step' => '04', 'title' => 'Prioritise & Fund', 'desc' => 'States and Federal planners rank communities transparently, build phased plans, and share partner pipelines.'],
            ] as $stage)
                <x-card>
                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-button bg-power-800 font-display text-xs font-bold text-white">{{ $stage['step'] }}</span>
                    <h3 class="mt-3 font-display text-base font-semibold text-ink dark:text-white">{{ $stage['title'] }}</h3>
                    <p class="mt-1.5 text-xs leading-relaxed text-muted">{{ $stage['desc'] }}</p>
                </x-card>
            @endforeach
        </div>
    </section>

    <!-- Top Priority States (Public, No Personal Data) -->
    @if(! empty($landingStats['top_5_states']))
        <section class="mx-auto max-w-7xl px-4 pb-14 sm:px-6 lg:px-8">
            <x-page-header
                title="Top Priority States"
                subtitle="Public summary of top 5 states ranked by average Final Rural Demand (FRD) score."
            />
            <x-card class="overflow-hidden p-0">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-border text-sm">
                        <thead class="bg-power-50 text-left text-xs font-semibold uppercase tracking-wider text-power-800 dark:bg-night-800 dark:text-power-100">
                            <tr>
                                <th class="px-4 py-3">Rank</th>
                                <th class="px-4 py-3">State</th>
                                <th class="px-4 py-3 text-right">Communities</th>
                                <th class="px-4 py-3 text-right">Assessed %</th>
                                <th class="px-4 py-3 text-right">Avg FRD</th>
                                <th class="px-4 py-3 text-right">Total Demand</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border bg-card dark:bg-night-900">
                            @foreach($landingStats['top_5_states'] as $idx => $st)
                                <tr>
                                    <td class="px-4 py-3 font-display font-bold">#{{ $idx + 1 }}</td>
                                    <td class="px-4 py-3 font-medium text-ink dark:text-white">{{ $st['name'] }}</td>
                                    <td class="px-4 py-3 text-right font-display">{{ number_format($st['communities']) }}</td>
                                    <td class="px-4 py-3 text-right font-display">{{ number_format($st['assessed_pct'], 1) }}%</td>
                                    <td class="px-4 py-3 text-right font-display font-semibold text-power-800 dark:text-power-100">{{ number_format($st['avg_frd'], 1) }}</td>
                                    <td class="px-4 py-3 text-right font-display">{{ number_format($st['total_demand_kw'], 1) }} kW</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-card>
        </section>
    @endif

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
