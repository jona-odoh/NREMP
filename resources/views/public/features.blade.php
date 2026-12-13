<x-public-layout
    title="Features — REMP v2.0 Rural Electrification Platform"
    description="Nine integrated modules covering public reporting, field verification, GIS mapping, FRD assessment, CAPEX costing, prioritisation, investment plans, notifications, and Partner API."
>
    <!-- Hero -->
    <section class="bg-white py-16 sm:py-20 lg:py-24 dark:bg-night-950">
        <div class="mx-auto max-w-7xl px-4 text-center sm:px-6 lg:px-8">
            <span class="inline-flex items-center rounded-full bg-power-100 px-3.5 py-1 text-xs font-semibold text-power-800 dark:bg-power-900 dark:text-power-100">
                Features
            </span>
            <h1 class="mx-auto mt-4 max-w-3xl font-display text-4xl font-bold tracking-tight text-night-900 dark:text-white sm:text-5xl">
                Everything a State needs to plan power.
            </h1>
            <p class="mx-auto mt-4 max-w-2xl text-base text-muted sm:text-lg">
                Purpose-built for Nigerian rural electrification agencies, LGA desks, energy analysts, and development partners.
            </p>
            <div class="mt-8 flex flex-wrap justify-center gap-4">
                <x-button variant="primary" size="lg" :href="route('onboarding.register')">Start Free Trial</x-button>
                <x-button variant="secondary" size="lg" :href="route('pricing')">Compare Plans</x-button>
            </div>
        </div>
    </section>

    <!-- 9 Feature Cards -->
    <section class="bg-white pb-16 sm:pb-20 dark:bg-night-950">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3 lg:gap-8">
                @foreach([
                    ['title' => 'Public Reporting', 'desc' => 'Mobile-first 3-step citizen reporting and SMS webhook intake with instant tracking codes.', 'checks' => ['NG-STATE-YEAR-NNNNNN tracking', '24-hour per-community deduplication', 'Nigeria GPS bounds validation'], 'href' => route('public.report'), 'cta' => 'Open Report Form'],
                    ['title' => 'Field Verification', 'desc' => 'LGA-scoped verification queue, offline field drafts, evidence photos, and bulk Excel import.', 'checks' => ['Strict assigned LGA scoping', 'Offline localStorage + Sanctum sync', 'Full verification audit log'], 'href' => route('login'), 'cta' => 'Officer Sign In'],
                    ['title' => 'Energy Assessment', 'desc' => 'Configurable appliance libraries, solar PSH profiles, coincidence factors, and 0–100 FRD scoring.', 'checks' => ['Household + institutional load math', 'Immutable parameter snapshots', 'Supersede history on recalculation'], 'href' => route('login'), 'cta' => 'Analyst Sign In'],
                    ['title' => 'Recommendation + Costing', 'desc' => '8-rule engineering decision tree with system sizing, logistics multipliers, and Naira CAPEX.', 'checks' => ['6 electrification solution types', 'Terrain, distance & security multipliers', 'Inflation-indexed cost templates'], 'href' => route('login'), 'cta' => 'Explore Costing'],
                    ['title' => 'Prioritisation', 'desc' => 'Transparent 5-criteria weighted ranking with optional National Equity Modifier.', 'checks' => ['Custom weights summing to 100%', 'Lowest-electrification quartile boost', 'Deterministic tie-breaker ranking'], 'href' => route('pricing'), 'cta' => 'See State Pro'],
                    ['title' => 'Investment Plans', 'desc' => 'Budget-capped Phase 1–3 investment plans and official PDF/Excel report exports.', 'checks' => ['Automatic budget-cap selection', 'Community Dossier A4 PDFs', 'Anonymised Partner Pipeline Excel/CSV'], 'href' => route('pricing'), 'cta' => 'See Plans'],
                    ['title' => 'National GIS Map', 'desc' => 'Viewport-capped Leaflet + MarkerCluster map engineered for 100,000+ communities.', 'checks' => ['Max 500 markers per viewport (<10 queries)', 'FRD severity cluster colouring', 'Nigeria -> State -> LGA drill-down'], 'href' => route('login'), 'cta' => 'Explore Map'],
                    ['title' => 'Partner API', 'desc' => 'Read-only, Sanctum-scoped REST API with strict anonymisation and 60 req/min rate limits.', 'checks' => ['5 granular read-only scopes', '2-decimal coordinate rounding for partners', 'Published-only prioritisation access'], 'href' => route('api-docs'), 'cta' => 'Read API Docs'],
                    ['title' => 'Notifications & Alerts', 'desc' => 'Queued email and in-app topbar bell notifications with per-event user email preferences.', 'checks' => ['Report, assessment & billing alerts', '7/3/1-day subscription reminders', 'Cached unread badge in topbar'], 'href' => route('how-it-works'), 'cta' => 'See Workflow'],
                ] as $feat)
                    <div class="flex flex-col justify-between rounded-2xl border border-border bg-card p-6 shadow-card transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md dark:border-night-800 dark:bg-night-900">
                        <div class="space-y-3">
                            <div class="flex h-10 w-10 items-center justify-center rounded-button bg-power-100 text-power-800 dark:bg-power-900 dark:text-power-100">
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" />
                                </svg>
                            </div>
                            <h2 class="font-display text-lg font-bold text-night-900 dark:text-white">{{ $feat['title'] }}</h2>
                            <p class="text-sm text-muted">{{ $feat['desc'] }}</p>
                            <ul class="space-y-1.5 pt-2 text-xs text-ink dark:text-white/85">
                                @foreach($feat['checks'] as $chk)
                                    <li class="flex items-start gap-2">
                                        <svg class="mt-0.5 h-3.5 w-3.5 shrink-0 text-power-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                        </svg>
                                        <span>{{ $chk }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                        <div class="mt-5 pt-3 border-t border-border dark:border-night-800">
                            <a href="{{ $feat['href'] }}" class="text-xs font-semibold text-power-800 hover:underline dark:text-power-100">{{ $feat['cta'] }} &rarr;</a>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <!-- Shared Comparison Table -->
    <section class="bg-white py-16 sm:py-20 dark:bg-night-950">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 space-y-6">
            <x-page-header title="Feature Availability by Plan" subtitle="Every tier starts with a 14-day Free Trial." />
            <x-plan-comparison />
        </div>
    </section>

    <!-- CTA Banner -->
    <section class="bg-white pb-20 dark:bg-night-950">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="rounded-3xl bg-night-900 px-6 py-14 text-center text-white sm:px-12">
                <h2 class="font-display text-2xl font-bold sm:text-4xl">See REMP in action for your State</h2>
                <p class="mx-auto mt-3 max-w-xl text-sm text-white/80">Provision a workspace in minutes or request a guided walkthrough with our team.</p>
                <div class="mt-8 flex flex-wrap justify-center gap-4">
                    <x-button variant="accent" size="lg" :href="route('onboarding.register')">Start Free Trial</x-button>
                    <x-button variant="secondary" size="lg" :href="route('contact')">Contact Team</x-button>
                </div>
            </div>
        </div>
    </section>
</x-public-layout>
