<x-public-layout
    title="REMP v2.0 — National Rural Electrification Needs Assessment & Planning Platform"
    description="Multi-tenant rural electrification planning platform covering Nigeria's 36 States + FCT, 774 LGAs, and 100,000+ rural communities."
>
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
                    A unified multi-tenant federal and state planning system for collecting community reports, verifying field data, modelling energy demand, and prioritising rural electrification investments.
                </p>
                <p class="mt-4 font-display text-xs font-semibold uppercase tracking-widest text-sun-400">
                    37 States &bull; 774 LGAs &bull; 100,000+ Communities
                </p>
                <div class="mt-8 flex flex-wrap items-center gap-4">
                    <x-button variant="accent" size="lg" :href="route('public.report')">Report Power Need</x-button>
                    <x-button variant="primary" size="lg" :href="route('onboarding.register', ['plan' => 'trial'])">Start Free Trial</x-button>
                    <x-button variant="secondary" size="lg" :href="route('pricing')">View Pricing</x-button>
                </div>
            </div>
        </div>
    </section>

    <!-- Live Reporting & Coverage KPIs (Cached via DashboardService) -->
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
                ['step' => '01', 'title' => 'Report', 'desc' => 'Residents and community leaders submit power needs via mobile web or SMS with GPS coordinates.', 'cta' => 'Submit Report', 'href' => route('public.report')],
                ['step' => '02', 'title' => 'Verify', 'desc' => 'LGA Officers and Field Collectors conduct ground-truthing visits and verify institutional needs.', 'cta' => 'Officer Sign In', 'href' => route('login')],
                ['step' => '03', 'title' => 'Assess', 'desc' => 'Energy Analysts model household and institutional loads, FRD need scores, and optimal solar/grid solutions.', 'cta' => 'Analyst Sign In', 'href' => route('login')],
                ['step' => '04', 'title' => 'Prioritise & Fund', 'desc' => 'States and Federal planners rank communities transparently, build phased plans, and share partner pipelines.', 'cta' => 'View Plans', 'href' => route('pricing')],
            ] as $stage)
                <x-card class="flex flex-col justify-between">
                    <div>
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-button bg-power-800 font-display text-xs font-bold text-white">{{ $stage['step'] }}</span>
                        <h3 class="mt-3 font-display text-base font-semibold text-ink dark:text-white">{{ $stage['title'] }}</h3>
                        <p class="mt-1.5 text-xs leading-relaxed text-muted">{{ $stage['desc'] }}</p>
                    </div>
                    <div class="mt-4 pt-3 border-t border-border dark:border-night-800">
                        <a href="{{ $stage['href'] }}" class="text-xs font-semibold text-power-700 hover:underline dark:text-power-100">{{ $stage['cta'] }} &rarr;</a>
                    </div>
                </x-card>
            @endforeach
        </div>
    </section>

    <!-- Pilot & National Governance Callout -->
    <section class="mx-auto max-w-7xl px-4 pb-14 sm:px-6 lg:px-8">
        <div class="grid gap-5 md:grid-cols-2">
            <x-card class="border-power-600/30 bg-power-50/50 dark:bg-night-900">
                <p class="text-xs font-semibold uppercase tracking-wider text-power-700">Field-Tested Pilot</p>
                <h3 class="mt-1 font-display text-lg font-bold text-ink dark:text-white">Piloted in Kogi State — Okene, Idah, Kabba/Bunu</h3>
                <p class="mt-2 text-xs leading-relaxed text-muted">Seeded with verified Nigerian gazette geography, real pilot wards, appliance profiles, and end-to-end CAPEX investment planning.</p>
            </x-card>
            <x-card class="border-sun-500/30 bg-sun-50/50 dark:bg-night-900">
                <p class="text-xs font-semibold uppercase tracking-wider text-sun-600">National Architecture</p>
                <h3 class="mt-1 font-display text-lg font-bold text-ink dark:text-white">Built for the Federal Ministry of Power / REA</h3>
                <p class="mt-2 text-xs leading-relaxed text-muted">Multi-tenant isolation for all 36 States + FCT, national equity prioritisation, and an anonymised Partner API for donors and mini-grid developers.</p>
            </x-card>
        </div>
    </section>

    <!-- Pricing Teaser -->
    <section class="mx-auto max-w-7xl px-4 pb-14 sm:px-6 lg:px-8">
        <x-page-header
            title="Simple, Transparent Government Pricing"
            subtitle="Start with a 14-day free trial — no card required."
        >
            <x-slot:actions>
                <a href="{{ route('pricing') }}" class="text-sm font-semibold text-power-700 hover:underline dark:text-power-100">See all pricing &rarr;</a>
            </x-slot:actions>
        </x-page-header>
        <div class="grid gap-5 md:grid-cols-3">
            <x-card class="space-y-2">
                <h3 class="font-display text-base font-bold">Free Trial</h3>
                <p class="font-display text-2xl font-bold text-power-800 dark:text-power-100">&#8358;0 <span class="text-xs font-normal text-muted">/ 14 days</span></p>
                <p class="text-xs text-muted">5 users, 100 communities, public reporting, verification, and FRD assessment.</p>
                <div class="pt-2"><x-button size="sm" :href="route('onboarding.register', ['plan' => 'trial'])">Start Free Trial</x-button></div>
            </x-card>
            <x-card class="border-2 border-power-600 space-y-2">
                <div class="flex items-center justify-between">
                    <h3 class="font-display text-base font-bold">State Pro</h3>
                    <span class="rounded-full bg-sun-500 px-2 py-0.5 text-[10px] font-bold text-night-900">Most Popular</span>
                </div>
                <p class="font-display text-2xl font-bold text-power-800 dark:text-power-100">&#8358;500,000 <span class="text-xs font-normal text-muted">/ month</span></p>
                <p class="text-xs text-muted">50 users, unlimited communities, prioritisation, investment plans, PDF/Excel reports, and comparison.</p>
                <div class="pt-2"><x-button size="sm" variant="accent" :href="route('onboarding.register', ['plan' => 'state-pro'])">Start with Trial</x-button></div>
            </x-card>
            <x-card class="space-y-2">
                <h3 class="font-display text-base font-bold">Federal Enterprise</h3>
                <p class="font-display text-2xl font-bold text-power-800 dark:text-power-100">&#8358;2,500,000 <span class="text-xs font-normal text-muted">/ month</span></p>
                <p class="text-xs text-muted">200 users, all 37 States + FCT, national prioritisation, Partner API, and dedicated SLA support.</p>
                <div class="pt-2"><x-button size="sm" :href="route('pricing')">Compare Plans</x-button></div>
            </x-card>
        </div>
    </section>

    <!-- FAQ Teaser -->
    <section class="mx-auto max-w-7xl px-4 pb-14 sm:px-6 lg:px-8">
        <div class="rounded-card border border-border bg-card p-6 dark:border-night-800 dark:bg-night-900">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="space-y-1">
                    <h3 class="font-display text-base font-bold text-ink dark:text-white">Common Questions</h3>
                    <p class="text-xs text-muted"><strong>Is my State's data isolated?</strong> Yes — row-level TenantScope isolates every State. &middot; <strong>Are reporter phone numbers shared with partners?</strong> Never — Partner exports and APIs are strictly anonymised.</p>
                </div>
                <a href="{{ route('pricing') }}#faq" class="shrink-0 text-xs font-semibold text-power-700 hover:underline dark:text-power-100">Read all FAQs &rarr;</a>
            </div>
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
                description="Sign in as a Super Administrator or register your agency to launch the first state portal."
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
