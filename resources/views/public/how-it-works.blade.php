<x-public-layout
    title="How It Works — REMP v2.0 Rural Electrification Workflow"
    description="See how REMP connects community power reports, field verification, FRD demand assessment, and funded investment plans."
>
    <!-- Hero -->
    <section
        data-subtle-reveal
        class="bg-white py-16 sm:py-20 lg:py-24 opacity-0 translate-y-2 transition-all duration-500 dark:bg-night-950"
    >
        <div class="mx-auto grid max-w-7xl grid-cols-1 items-center gap-12 px-4 sm:px-6 lg:grid-cols-2 lg:gap-16 lg:px-8">
            <div class="space-y-6">
                <p class="inline-flex items-center rounded-full bg-power-100 px-3.5 py-1 text-xs font-semibold text-power-800 dark:bg-power-900 dark:text-power-100">
                    How REMP works
                </p>
                <h1 class="font-display text-4xl font-bold leading-tight text-night-900 dark:text-white sm:text-5xl">
                    From no power to funded project in four steps
                </h1>
                <p class="text-base leading-relaxed text-muted sm:text-lg">
                    REMP standardises every stage from citizen submission to budget-capped investment planning so every State and LGA works from auditable figures.
                </p>
                <div class="flex flex-wrap gap-4">
                    <a
                        href="{{ route('onboarding.register') }}"
                        class="inline-flex items-center gap-2 rounded-button bg-power-800 px-5 py-3 text-base font-semibold text-white transition hover:bg-power-700 focus:outline-none focus:ring-2 focus:ring-power-600"
                    >
                        <span>Start Free Trial</span>
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                        </svg>
                    </a>
                    <a
                        href="{{ route('public.report') }}"
                        class="inline-flex items-center rounded-button border border-border bg-white px-5 py-3 text-base font-semibold text-ink transition hover:bg-surface focus:outline-none focus:ring-2 focus:ring-power-600 dark:border-night-700 dark:bg-night-800 dark:text-white"
                    >
                        Try Public Reporting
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
                    <p class="font-display text-base font-bold text-night-900 dark:text-white">Field Verification Workflow</p>
                    <p class="text-sm text-muted">Offline-capable field data collection synced via Sanctum to State review queues.</p>
                </div>
                <figcaption class="text-xs text-muted">Illustrative photo — not a REMP project site</figcaption>
            </figure>
        </div>
    </section>

    <!-- 4 Steps Vertical List (No cards, no big numbers) -->
    <section class="bg-white py-16 sm:py-20 dark:bg-night-950">
        <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8 space-y-12">
            <h2 class="font-display text-3xl font-bold text-night-900 dark:text-white">The four planning stages</h2>

            <ol class="space-y-10">
                <li class="space-y-3">
                    <h3 class="font-display text-xl font-bold text-power-800 dark:text-power-100">Report — Community</h3>
                    <p class="text-sm leading-relaxed text-muted">
                        Any resident, community leader, or local representative reports an unserved community in under three minutes from a mobile phone.
                    </p>
                    <ul class="list-disc pl-5 space-y-1 text-sm text-ink dark:text-white">
                        <li>Captures State, LGA, Ward, community name, and optional Nigeria-bounded GPS coordinates.</li>
                        <li>Deduplicates matching reports within 24 hours per tenant and community.</li>
                        <li>Issues a unique tracking code (NG-STATE-YEAR-NNNNNN) for public status checks.</li>
                    </ul>
                    <p class="pt-1">
                        <a href="{{ route('public.report') }}" class="text-sm font-semibold text-power-800 underline transition hover:text-power-600 dark:text-power-100">Open Public Report Form</a>
                    </p>
                </li>

                <li class="space-y-3">
                    <h3 class="font-display text-xl font-bold text-power-800 dark:text-power-100">Verify — LGA Officer and Field Collector</h3>
                    <p class="text-sm leading-relaxed text-muted">
                        Assigned LGA officers review incoming reports and dispatch field collectors to confirm on-the-ground conditions.
                    </p>
                    <ul class="list-disc pl-5 space-y-1 text-sm text-ink dark:text-white">
                        <li>Strict LGA scoping restricts verification to assigned officers.</li>
                        <li>Offline-capable field forms record household counts, public institutions, terrain, security, and grid distance.</li>
                        <li>Every status transition is recorded in the verification audit trail.</li>
                    </ul>
                    <p class="pt-1">
                        <a href="{{ route('login') }}" class="text-sm font-semibold text-power-800 underline transition hover:text-power-600 dark:text-power-100">Sign In to Field Queue</a>
                    </p>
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
                    <p class="pt-1">
                        <a href="{{ route('features') }}" class="text-sm font-semibold text-power-800 underline transition hover:text-power-600 dark:text-power-100">Explore Assessment Engine</a>
                    </p>
                </li>

                <li class="space-y-3">
                    <h3 class="font-display text-xl font-bold text-power-800 dark:text-power-100">Fund — State Admin and Federal Planner</h3>
                    <p class="text-sm leading-relaxed text-muted">
                        Rule-based recommendations, Naira CAPEX estimates, and weighted rankings turn assessments into bankable project pipelines.
                    </p>
                    <ul class="list-disc pl-5 space-y-1 text-sm text-ink dark:text-white">
                        <li>Matches each community to the appropriate electrification solution and system size.</li>
                        <li>Applies terrain, distance, and security multipliers plus 5% contingency using inflation-indexed templates.</li>
                        <li>Generates budget-capped phased investment plans and PDF/Excel dossiers.</li>
                    </ul>
                    <p class="pt-1">
                        <a href="{{ route('pricing') }}" class="text-sm font-semibold text-power-800 underline transition hover:text-power-600 dark:text-power-100">Compare State Plans</a>
                    </p>
                </li>
            </ol>
        </div>
    </section>

    <hr class="mx-auto max-w-7xl border-border dark:border-night-800">

    <!-- Simple Timeline -->
    <section class="bg-white py-16 sm:py-20 dark:bg-night-950">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 space-y-8">
            <h2 class="font-display text-2xl font-bold text-night-900 dark:text-white">Typical planning cycle</h2>
            <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-5">
                <div class="space-y-1">
                    <p class="text-xs font-semibold text-power-800 dark:text-power-100">Day 0</p>
                    <p class="font-display text-base font-bold text-night-900 dark:text-white">Report</p>
                    <p class="text-xs text-muted">Community submits need and receives tracking code.</p>
                </div>
                <div class="space-y-1">
                    <p class="text-xs font-semibold text-power-800 dark:text-power-100">Day 1 to 3</p>
                    <p class="font-display text-base font-bold text-night-900 dark:text-white">Verify</p>
                    <p class="text-xs text-muted">LGA officer reviews and schedules field visit.</p>
                </div>
                <div class="space-y-1">
                    <p class="text-xs font-semibold text-power-800 dark:text-power-100">Day 3 to 7</p>
                    <p class="font-display text-base font-bold text-night-900 dark:text-white">Assess</p>
                    <p class="text-xs text-muted">Demand kW, daily kWh, and FRD score calculated.</p>
                </div>
                <div class="space-y-1">
                    <p class="text-xs font-semibold text-power-800 dark:text-power-100">Day 7 to 14</p>
                    <p class="font-display text-base font-bold text-night-900 dark:text-white">Recommend</p>
                    <p class="text-xs text-muted">Solution sized and Naira CAPEX estimated.</p>
                </div>
                <div class="space-y-1">
                    <p class="text-xs font-semibold text-power-800 dark:text-power-100">Day 14+</p>
                    <p class="font-display text-base font-bold text-night-900 dark:text-white">Plan</p>
                    <p class="text-xs text-muted">Ranked into phased, budget-capped investment plans.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- FAQ -->
    <section class="bg-white py-16 sm:py-20 dark:bg-night-950" x-data="{ open: 0 }">
        <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8 space-y-6">
            <h2 class="font-display text-2xl font-bold text-night-900 dark:text-white">Workflow questions</h2>
            @php
                $faqs = [
                    ['q' => 'Can field collectors work without internet access?', 'a' => 'Yes. Field visit forms save drafts locally in the browser and synchronise over Sanctum when connectivity returns.'],
                    ['q' => 'What happens if parameters or prices change later?', 'a' => 'Completed assessments and cost estimates keep immutable snapshots so historical figures never shift retroactively.'],
                    ['q' => 'How does the National Equity Modifier work?', 'a' => 'When enabled by a Federal planner, communities in the lowest-electrification quartile of States receive a capped equity bonus in national rankings.'],
                ];
            @endphp
            <div class="divide-y divide-border border-t border-b border-border dark:divide-night-800 dark:border-night-800">
                @foreach($faqs as $i => $faq)
                    <div class="py-4">
                        <button
                            type="button"
                            @click="open = open === {{ $i }} ? -1 : {{ $i }}"
                            :aria-expanded="(open === {{ $i }}).toString()"
                            class="flex w-full items-center justify-between text-left font-display text-base font-semibold text-night-900 focus:outline-none focus:ring-2 focus:ring-power-600 dark:text-white"
                        >
                            <span>{{ $faq['q'] }}</span>
                            <svg class="h-4 w-4 shrink-0 text-power-800 transition-transform duration-200 dark:text-power-100" :class="open === {{ $i }} ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>
                        <div x-show="open === {{ $i }}" x-cloak class="pt-3 text-sm leading-relaxed text-muted">
                            {{ $faq['a'] }}
                        </div>
                    </div>
                @endforeach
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
                <h2 class="font-display text-2xl font-bold sm:text-4xl">Start planning for your State today</h2>
                <p class="mx-auto mt-3 max-w-xl text-sm text-white">Launch a 14-day free trial workspace with no payment card required.</p>
                <div class="mt-8 flex flex-wrap justify-center gap-4">
                    <a href="{{ route('onboarding.register') }}" class="rounded-button bg-sun-500 px-5 py-3 text-base font-semibold text-night-900 transition hover:bg-sun-400 focus:outline-none focus:ring-2 focus:ring-sun-500">
                        Start Free Trial
                    </a>
                    <a href="{{ route('pricing') }}" class="rounded-button border border-white bg-night-900 px-5 py-3 text-base font-semibold text-white transition hover:bg-night-800 focus:outline-none focus:ring-2 focus:ring-white">
                        View Pricing
                    </a>
                </div>
            </div>
        </div>
    </section>
</x-public-layout>
