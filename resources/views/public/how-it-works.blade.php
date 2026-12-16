@php
    $demoUrl = route('contact', ['subject' => 'Pricing Negotiation / Demo Request']);
@endphp

<x-public-layout
    title="How It Works — Rural Electrification Decision Support System"
    description="See how the Rural Electrification Decision Support System connects field data collection, verification, FRD demand assessment, and investment decisions."
>
    <!-- Hero -->
    <section
        data-subtle-reveal
        class="bg-white py-16 sm:py-20 lg:py-24 opacity-0 translate-y-2 transition-all duration-500 dark:bg-night-950"
    >
        <div class="mx-auto grid max-w-7xl grid-cols-1 items-center gap-12 px-4 sm:px-6 lg:grid-cols-2 lg:gap-16 lg:px-8">
            <div class="space-y-6">
                <p class="inline-flex items-center rounded-full bg-power-100 px-3.5 py-1 text-xs font-semibold text-power-800 dark:bg-power-900 dark:text-power-100">
                    How the System works
                </p>
                <h1 class="font-display text-4xl font-bold leading-tight text-night-900 dark:text-white sm:text-5xl">
                    From field survey to funded project in four steps
                </h1>
                <p class="text-base leading-relaxed text-muted sm:text-lg">
                    The Rural Electrification Decision Support System standardises every stage from authorised field collection to budget-capped investment planning so every State and LGA works from auditable figures.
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
                        href="{{ route('features') }}"
                        class="inline-flex items-center rounded-button border border-border bg-white px-5 py-3 text-base font-semibold text-ink transition hover:bg-surface focus:outline-none focus:ring-2 focus:ring-power-600 dark:border-night-700 dark:bg-night-800 dark:text-white"
                    >
                        Explore Features
                    </a>
                </div>
            </div>

            <figure x-data="{ failed: false }" class="space-y-2">
                <img
                    x-show="!failed"
                    x-on:error="failed = true"
                    src="https://images.unsplash.com/photo-1508514177221-188b1cf16e9d?auto=format&fit=crop&w=1200&q=80"
                    alt="Solar array and field engineering inspection site"
                    loading="lazy"
                    width="1200"
                    height="750"
                    class="w-full aspect-[16/10] rounded-2xl object-cover"
                >
                <div x-show="failed" x-cloak class="rounded-2xl border border-border bg-card p-6 space-y-2 dark:border-night-800 dark:bg-night-900">
                    <p class="font-display text-base font-bold text-night-900 dark:text-white">Field Collection Workflow</p>
                    <p class="text-sm text-muted">Offline-capable field data collection synced via Sanctum to State review queues.</p>
                </div>
                <figcaption class="text-xs text-muted">Illustrative photo — not a project site</figcaption>
            </figure>
        </div>
    </section>

    <!-- 4 Steps Vertical List: Collect -> Verify -> Assess -> Decide -->
    <section class="bg-white py-16 sm:py-20 dark:bg-night-950">
        <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8 space-y-12">
            <h2 class="font-display text-3xl font-bold text-night-900 dark:text-white">The four planning stages</h2>

            <ol class="space-y-10">
                <li class="space-y-3">
                    <h3 class="font-display text-xl font-bold text-power-800 dark:text-power-100">Collect — Field Collector</h3>
                    <p class="text-sm leading-relaxed text-muted">
                        Authorised field collectors survey unserved communities on-site using offline-capable mobile forms or structured Excel templates.
                    </p>
                    <ul class="list-disc pl-5 space-y-1 text-sm text-ink dark:text-white">
                        <li>Captures Nigeria-bounded GPS coordinates, household counts, and verified public facilities.</li>
                        <li>Records settlement density, terrain, road access, security status, and distance to the nearest grid line.</li>
                        <li>Saves drafts offline in the browser and synchronises securely when connectivity returns.</li>
                    </ul>
                </li>

                <li class="space-y-3">
                    <h3 class="font-display text-xl font-bold text-power-800 dark:text-power-100">Verify — LGA Officer and State Admin</h3>
                    <p class="text-sm leading-relaxed text-muted">
                        Assigned LGA officers and State administrators review submitted field visits to confirm accuracy before engineering assessment.
                    </p>
                    <ul class="list-disc pl-5 space-y-1 text-sm text-ink dark:text-white">
                        <li>Strict LGA scoping restricts verification to assigned officers.</li>
                        <li>Supports structured approval notes and rejection reasons with full audit logging.</li>
                        <li>Locks verified field records against unapproved edits.</li>
                    </ul>
                </li>

                <li class="space-y-3">
                    <h3 class="font-display text-xl font-bold text-power-800 dark:text-power-100">Assess — Energy Analyst</h3>
                    <p class="text-sm leading-relaxed text-muted">
                        Analysts convert verified field inputs into connected load, diversified demand, daily energy requirements, and an FRD severity score.
                    </p>
                    <ul class="list-disc pl-5 space-y-1 text-sm text-ink dark:text-white">
                        <li>Uses State-specific solar Peak Sun Hours, coincidence factors, and distribution loss margins.</li>
                        <li>Combines household appliance demand with schools, clinics, water pumps, and markets.</li>
                        <li>Stores an immutable parameter snapshot and supersedes prior versions without overwriting history.</li>
                    </ul>
                </li>

                <li class="space-y-3">
                    <h3 class="font-display text-xl font-bold text-power-800 dark:text-power-100">Decide — State Admin and Federal Planner</h3>
                    <p class="text-sm leading-relaxed text-muted">
                        Rule-based recommendations, Naira CAPEX estimates, and weighted rankings turn assessments into bankable project pipelines.
                    </p>
                    <ul class="list-disc pl-5 space-y-1 text-sm text-ink dark:text-white">
                        <li>Matches each community to the appropriate electrification solution and system size.</li>
                        <li>Applies terrain, distance, and security multipliers plus 5% contingency using inflation-indexed templates.</li>
                        <li>Generates budget-capped phased investment plans and PDF/Excel dossiers.</li>
                    </ul>
                </li>
            </ol>
        </div>
    </section>

    <hr class="mx-auto max-w-7xl border-border dark:border-night-800">

    <!-- Simple Timeline -->
    <section class="bg-white py-16 sm:py-20 dark:bg-night-950">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 space-y-8">
            <h2 class="font-display text-2xl font-bold text-night-900 dark:text-white">Typical planning cycle</h2>
            <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-4">
                <div class="space-y-1">
                    <p class="text-xs font-semibold text-power-800 dark:text-power-100">Day 0</p>
                    <p class="font-display text-base font-bold text-night-900 dark:text-white">Collect</p>
                    <p class="text-xs text-muted">Field team records site survey and syncs visit.</p>
                </div>
                <div class="space-y-1">
                    <p class="text-xs font-semibold text-power-800 dark:text-power-100">Day 1 to 3</p>
                    <p class="font-display text-base font-bold text-night-900 dark:text-white">Verify</p>
                    <p class="text-xs text-muted">LGA officer reviews and verifies field data.</p>
                </div>
                <div class="space-y-1">
                    <p class="text-xs font-semibold text-power-800 dark:text-power-100">Day 3 to 7</p>
                    <p class="font-display text-base font-bold text-night-900 dark:text-white">Assess</p>
                    <p class="text-xs text-muted">Demand kW, daily kWh, and FRD score calculated.</p>
                </div>
                <div class="space-y-1">
                    <p class="text-xs font-semibold text-power-800 dark:text-power-100">Day 7+</p>
                    <p class="font-display text-base font-bold text-night-900 dark:text-white">Decide</p>
                    <p class="text-xs text-muted">Solutions costed and ranked into phased plans.</p>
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
                <h2 class="font-display text-2xl font-bold sm:text-4xl">Plan rural electrification with auditable data</h2>
                <p class="mx-auto mt-3 max-w-xl text-sm text-white">Request a walkthrough with our team to discuss deployment for your State or organisation.</p>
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
