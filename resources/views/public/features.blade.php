@php
    $demoUrl = route('contact', ['subject' => 'Pricing Negotiation / Demo Request']);
@endphp

<x-public-layout
    title="Features — Rural Electrification Decision Support System"
    description="Field collection, verification, GIS mapping, FRD assessment, CAPEX costing, prioritisation, investment plans, notifications, and Partner API."
>
    <!-- Hero (Split text + licensed image) -->
    <section
        data-subtle-reveal
        class="bg-white py-16 sm:py-20 lg:py-24 opacity-0 translate-y-2 transition-all duration-500 dark:bg-night-950"
    >
        <div class="mx-auto grid max-w-7xl grid-cols-1 items-center gap-12 px-4 sm:px-6 lg:grid-cols-2 lg:gap-16 lg:px-8">
            <div class="space-y-6">
                <p class="inline-flex items-center rounded-full bg-power-100 px-3.5 py-1 text-xs font-semibold text-power-800 dark:bg-power-900 dark:text-power-100">
                    System features
                </p>
                <h1 class="font-display text-4xl font-bold leading-tight text-night-900 dark:text-white sm:text-5xl">
                    Everything a State needs to plan power
                </h1>
                <p class="text-base leading-relaxed text-muted sm:text-lg">
                    The Rural Electrification Decision Support System unifies field data collection, verification, demand calculation, engineering costing, and budget-capped investment planning in one multi-tenant workspace.
                </p>
                <div class="flex flex-wrap gap-4">
                    <a
                        href="{{ $demoUrl }}"
                        class="inline-flex items-center gap-2 rounded-button bg-power-800 px-5 py-3 text-base font-semibold text-white transition hover:bg-power-700 focus:outline-none focus:ring-2 focus:ring-power-600"
                    >
                        <span>Request a Demo</span>
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                        </svg>
                    </a>
                    <a
                        href="{{ route('contact') }}"
                        class="inline-flex items-center rounded-button border border-border bg-white px-5 py-3 text-base font-semibold text-ink transition hover:bg-surface focus:outline-none focus:ring-2 focus:ring-power-600 dark:border-night-700 dark:bg-night-800 dark:text-white"
                    >
                        Contact Us
                    </a>
                </div>
            </div>

            <figure x-data="{ failed: false }" class="space-y-2">
                <img
                    x-show="!failed"
                    x-on:error="failed = true"
                    src="https://images.unsplash.com/photo-1497440001374-f26997328c1b?auto=format&fit=crop&w=1200&q=80"
                    alt="Clean solar energy infrastructure serving local community facilities"
                    loading="lazy"
                    width="1200"
                    height="900"
                    class="w-full aspect-[4/3] rounded-2xl object-cover"
                >
                <div x-show="failed" x-cloak class="rounded-2xl border border-border bg-card p-6 space-y-2 dark:border-night-800 dark:bg-night-900">
                    <p class="font-display text-base font-bold text-night-900 dark:text-white">Integrated Planning Modules</p>
                    <p class="text-sm text-muted">Field Collection, Verification, GIS, Assessment, Costing, Prioritisation, Investment Plans, Notifications, and Partner API.</p>
                </div>
                <figcaption class="text-xs text-muted">Illustrative photo — not a project site</figcaption>
            </figure>
        </div>
    </section>

    <!-- Alternating Feature Sections -->
    <section class="bg-white py-16 sm:py-20 dark:bg-night-950">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 space-y-20">
            <!-- Block 1: Field Collection, Verification & GIS -->
            <div class="grid grid-cols-1 items-start gap-10 lg:grid-cols-2 lg:gap-16">
                <div class="rounded-2xl border border-border bg-card p-6 space-y-4 dark:border-night-800 dark:bg-night-900">
                    <h3 class="font-display text-base font-bold text-night-900 dark:text-white">Field Operations and GIS</h3>
                    <dl class="space-y-3 text-sm">
                        <div class="flex justify-between gap-4 border-b border-border pb-2 dark:border-night-800">
                            <dt class="text-muted">Field Collection</dt>
                            <dd class="font-semibold text-ink dark:text-white">Offline drafts + Excel bulk import</dd>
                        </div>
                        <div class="flex justify-between gap-4 border-b border-border pb-2 dark:border-night-800">
                            <dt class="text-muted">Verification Queue</dt>
                            <dd class="font-semibold text-ink dark:text-white">Strict LGA assignment scoping</dd>
                        </div>
                        <div class="flex justify-between gap-4">
                            <dt class="text-muted">National GIS Map</dt>
                            <dd class="font-semibold text-ink dark:text-white">Max 500 markers / viewport</dd>
                        </div>
                    </dl>
                </div>

                <div class="space-y-4">
                    <h2 class="font-display text-2xl font-bold text-night-900 dark:text-white">Field Data Collection, Verification, and National GIS</h2>
                    <p class="text-sm leading-relaxed text-muted">
                        Authorised field teams capture community household counts, public facilities, terrain, and grid distance offline or online, then submit visits to assigned LGA officers for verification.
                    </p>
                    <ul class="list-disc pl-5 space-y-2 text-sm text-ink dark:text-white">
                        <li>Nigeria GPS bounds validation with offline browser storage synced over Sanctum.</li>
                        <li>Bulk Excel import for field teams returning from multi-ward deployments.</li>
                        <li>Viewport-capped Leaflet MarkerCluster map scaling across 37 States and 774 LGAs.</li>
                    </ul>
                    <div class="pt-2">
                        <a href="{{ route('how-it-works') }}" class="text-sm font-semibold text-power-800 underline transition hover:text-power-600 dark:text-power-100">See How It Works</a>
                    </div>
                </div>
            </div>

            <!-- Block 2: Engineering & Costing -->
            <div class="grid grid-cols-1 items-start gap-10 lg:grid-cols-2 lg:gap-16">
                <div class="space-y-4">
                    <h2 class="font-display text-2xl font-bold text-night-900 dark:text-white">Energy Assessment, Rule-Based Recommendation, and Costing</h2>
                    <p class="text-sm leading-relaxed text-muted">
                        Calculate household and institutional load using State solar profiles and coincidence factors, then run an eight-rule engineering decision tree to size and cost each project in Naira.
                    </p>
                    <ul class="list-disc pl-5 space-y-2 text-sm text-ink dark:text-white">
                        <li>Auditable 0 to 100 FRD severity scoring with immutable parameter snapshots.</li>
                        <li>Six electrification solutions sized for system kW, battery kWh, and panel counts.</li>
                        <li>Nine CAPEX line items with terrain, distance, security multipliers, inflation index, and 5% contingency.</li>
                    </ul>
                </div>

                <div class="rounded-2xl border border-border bg-card p-6 space-y-4 dark:border-night-800 dark:bg-night-900">
                    <h3 class="font-display text-base font-bold text-night-900 dark:text-white">Engineering Outputs</h3>
                    <dl class="space-y-3 text-sm">
                        <div class="flex justify-between gap-4 border-b border-border pb-2 dark:border-night-800">
                            <dt class="text-muted">Demand Math</dt>
                            <dd class="font-semibold text-ink dark:text-white">Connected, diversified, loss kW</dd>
                        </div>
                        <div class="flex justify-between gap-4 border-b border-border pb-2 dark:border-night-800">
                            <dt class="text-muted">Recommendations</dt>
                            <dd class="font-semibold text-ink dark:text-white">8-rule decision tree</dd>
                        </div>
                        <div class="flex justify-between gap-4">
                            <dt class="text-muted">Cost Templates</dt>
                            <dd class="font-semibold text-ink dark:text-white">Inflation-indexed NGN</dd>
                        </div>
                    </dl>
                </div>
            </div>

            <!-- Block 3: Prioritisation, Plans, API & Alerts -->
            <div class="grid grid-cols-1 items-start gap-10 lg:grid-cols-2 lg:gap-16">
                <div class="rounded-2xl border border-border bg-card p-6 space-y-4 dark:border-night-800 dark:bg-night-900">
                    <h3 class="font-display text-base font-bold text-night-900 dark:text-white">Planning and Integration</h3>
                    <dl class="space-y-3 text-sm">
                        <div class="flex justify-between gap-4 border-b border-border pb-2 dark:border-night-800">
                            <dt class="text-muted">Prioritisation</dt>
                            <dd class="font-semibold text-ink dark:text-white">5 criteria + Equity Modifier</dd>
                        </div>
                        <div class="flex justify-between gap-4 border-b border-border pb-2 dark:border-night-800">
                            <dt class="text-muted">Partner API</dt>
                            <dd class="font-semibold text-ink dark:text-white">Sanctum, anonymised, 60 req/min</dd>
                        </div>
                        <div class="flex justify-between gap-4">
                            <dt class="text-muted">Notifications and Alerts</dt>
                            <dd class="font-semibold text-ink dark:text-white">Queued mail + in-app bell</dd>
                        </div>
                    </dl>
                </div>

                <div class="space-y-4">
                    <h2 class="font-display text-2xl font-bold text-night-900 dark:text-white">Prioritisation, Investment Plans, Notifications, and Partner API</h2>
                    <p class="text-sm leading-relaxed text-muted">
                        Rank communities transparently, allocate funding across Phases 1 to 3 under a budget cap, and share anonymised investment pipelines with development partners.
                    </p>
                    <ul class="list-disc pl-5 space-y-2 text-sm text-ink dark:text-white">
                        <li>Budget-capped selection with Community Dossier PDFs and Excel/CSV exports.</li>
                        <li>Read-only Partner API rounding partner coordinates to 2 decimals with zero personal contact data.</li>
                        <li>Queued email and in-app notifications for field submissions, assessments, and operational updates.</li>
                    </ul>
                    <div class="pt-2">
                        <a href="{{ route('api-docs') }}" class="text-sm font-semibold text-power-800 underline transition hover:text-power-600 dark:text-power-100">Read Partner API Documentation</a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Solid CTA Banner -->
    <section
        data-subtle-reveal
        class="bg-white pb-20 opacity-0 translate-y-2 transition-all duration-500 dark:bg-night-950"
    >
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="rounded-3xl bg-night-900 px-6 py-14 text-center text-white sm:px-12">
                <h2 class="font-display text-2xl font-bold sm:text-4xl">See the System in action for your State</h2>
                <p class="mx-auto mt-3 max-w-xl text-sm text-white">We negotiate per client — request a walkthrough and tailored proposal for your State or organisation.</p>
                <div class="mt-8 flex flex-wrap justify-center gap-4">
                    <a href="{{ $demoUrl }}" class="rounded-button bg-sun-500 px-5 py-3 text-base font-semibold text-night-900 transition hover:bg-sun-400 focus:outline-none focus:ring-2 focus:ring-sun-500">
                        Request a Demo
                    </a>
                    <a href="{{ route('contact') }}" class="rounded-button border border-white bg-night-900 px-5 py-3 text-base font-semibold text-white transition hover:bg-night-800 focus:outline-none focus:ring-2 focus:ring-white">
                        Talk to Us
                    </a>
                </div>
            </div>
        </div>
    </section>
</x-public-layout>
