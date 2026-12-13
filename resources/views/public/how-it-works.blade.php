<x-public-layout
    title="How It Works — REMP v2.0 Rural Electrification Platform"
    description="From no power to funded rural electrification project in four transparent, field-verified steps."
>
    <!-- Hero -->
    <section class="bg-white py-16 sm:py-20 lg:py-24 dark:bg-night-950">
        <div class="mx-auto max-w-7xl px-4 text-center sm:px-6 lg:px-8">
            <span class="inline-flex items-center rounded-full bg-power-100 px-3.5 py-1 text-xs font-semibold text-power-800 dark:bg-power-900 dark:text-power-100">
                How REMP Works
            </span>
            <h1 class="mx-auto mt-4 max-w-3xl font-display text-4xl font-bold tracking-tight text-night-900 dark:text-white sm:text-5xl">
                From no power to funded project, in 4 steps.
            </h1>
            <p class="mx-auto mt-4 max-w-2xl text-base text-muted sm:text-lg">
                Every stage connects community voices, LGA field verification, engineering load models, and transparent funding plans.
            </p>
            <div class="mt-8 flex flex-wrap justify-center gap-4">
                <x-button variant="primary" size="lg" :href="route('onboarding.register')">Start Free Trial</x-button>
                <x-button variant="secondary" size="lg" :href="route('public.report')">Try Public Reporting</x-button>
            </div>
        </div>
    </section>

    <!-- 4 Large Step Cards -->
    <section class="bg-white py-16 sm:py-20 dark:bg-night-950">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-4">
                @foreach([
                    [
                        'num' => '01',
                        'title' => 'Report',
                        'who' => 'Community',
                        'desc' => 'Residents or community leaders log electricity outages or unserved settlements in under 3 minutes via mobile web or SMS.',
                        'bullets' => ['Cascading State -> LGA -> Ward selection', 'Optional GPS pin + photo evidence', 'Instant NG- tracking code + 24h dedup'],
                        'cta' => 'Submit a Report',
                        'href' => route('public.report'),
                    ],
                    [
                        'num' => '02',
                        'title' => 'Verify',
                        'who' => 'LGA Officer',
                        'desc' => 'Assigned LGA Officers review incoming reports and dispatch Field Collectors to ground-truth household and institutional data.',
                        'bullets' => ['Strictly scoped to assigned LGAs', 'Offline-first field visit drafts + sync', 'Grid distance, terrain & security checks'],
                        'cta' => 'Officer Sign In',
                        'href' => route('login'),
                    ],
                    [
                        'num' => '03',
                        'title' => 'Assess',
                        'who' => 'Energy Analyst',
                        'desc' => 'Energy Analysts model household appliances, institutional anchor loads, and State solar profiles to compute demand and FRD.',
                        'bullets' => ['Connected, diversified & loss kW math', 'Objective 0–100 FRD Need Score', 'Immutable parameter & cost snapshots'],
                        'cta' => 'Explore Features',
                        'href' => route('features'),
                    ],
                    [
                        'num' => '04',
                        'title' => 'Fund',
                        'who' => 'State Admin',
                        'desc' => 'Decision-makers rank communities transparently, build budget-capped Phase 1–3 plans, and export funder-ready dossiers.',
                        'bullets' => ['5-criteria weights + national equity boost', 'PDF Community Dossiers & Excel plans', 'Anonymised Partner Pipeline & REST API'],
                        'cta' => 'See Pricing',
                        'href' => route('pricing'),
                    ],
                ] as $step)
                    <div class="flex flex-col justify-between rounded-2xl border border-border bg-card p-6 shadow-card transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md dark:border-night-800 dark:bg-night-900">
                        <div class="space-y-4">
                            <div class="flex items-center justify-between">
                                <span class="font-display text-3xl font-bold text-sun-500">{{ $step['num'] }}</span>
                                <span class="rounded-full bg-power-50 px-3 py-1 text-[11px] font-semibold text-power-800 dark:bg-night-800 dark:text-power-100">{{ $step['who'] }}</span>
                            </div>
                            <h2 class="font-display text-xl font-bold text-night-900 dark:text-white">{{ $step['title'] }}</h2>
                            <p class="text-sm leading-relaxed text-muted">{{ $step['desc'] }}</p>
                            <div class="space-y-2 border-t border-border pt-3 dark:border-night-800">
                                <p class="text-[11px] font-semibold uppercase tracking-wider text-muted">What happens</p>
                                <ul class="space-y-1.5 text-xs text-ink dark:text-white/85">
                                    @foreach($step['bullets'] as $b)
                                        <li class="flex items-start gap-2">
                                            <svg class="mt-0.5 h-3.5 w-3.5 shrink-0 text-power-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                            </svg>
                                            <span>{{ $b }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                        <div class="mt-6 pt-3 border-t border-border dark:border-night-800">
                            <a href="{{ $step['href'] }}" class="text-xs font-semibold text-power-800 hover:underline dark:text-power-100">{{ $step['cta'] }} &rarr;</a>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <!-- Timeline Diagram (Pure Tailwind) -->
    <section class="bg-white py-16 sm:py-20 dark:bg-night-950">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-12">
                <span class="text-xs font-semibold uppercase tracking-wider text-power-700">Typical Turnaround</span>
                <h2 class="mt-2 font-display text-3xl font-bold text-night-900 dark:text-white">From submission to investment plan in 14 days</h2>
            </div>

            <div class="relative">
                <div class="hidden lg:block absolute left-0 right-0 top-5 h-0.5 bg-border dark:bg-night-800" aria-hidden="true"></div>
                <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-5">
                    @foreach([
                        ['day' => 'Day 0', 'label' => 'Report', 'note' => 'Citizen submits via web or SMS'],
                        ['day' => 'Day 1–3', 'label' => 'Verify', 'note' => 'LGA Officer & Field Collector confirm'],
                        ['day' => 'Day 3–7', 'label' => 'Assess', 'note' => 'Demand (kW) & FRD score calculated'],
                        ['day' => 'Day 7–14', 'label' => 'Recommend', 'note' => 'Solution sized & CAPEX estimated'],
                        ['day' => 'Day 14+', 'label' => 'Plan', 'note' => 'Ranked in phased Investment Plan'],
                    ] as $t)
                        <div class="relative flex flex-col items-center text-center">
                            <span class="relative z-10 flex h-10 w-10 items-center justify-center rounded-full border-4 border-white bg-power-800 text-xs font-bold text-white shadow-sm dark:border-night-950">
                                <span class="h-2.5 w-2.5 rounded-full bg-sun-500"></span>
                            </span>
                            <p class="mt-3 font-display text-xs font-bold uppercase tracking-wider text-sun-600">{{ $t['day'] }}</p>
                            <h3 class="mt-1 font-display text-base font-bold text-night-900 dark:text-white">{{ $t['label'] }}</h3>
                            <p class="mt-1 text-xs text-muted">{{ $t['note'] }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    <!-- FAQ Accordion -->
    <section class="bg-white py-16 sm:py-20 dark:bg-night-950">
        <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">
            <h2 class="mb-6 font-display text-2xl font-bold text-night-900 dark:text-white">Workflow Questions</h2>
            <div x-data="{ openIdx: 0 }" class="space-y-3">
                @foreach([
                    ['q' => 'Can field collectors work without mobile internet?', 'a' => 'Yes. Field visits save locally in browser storage and sync automatically through the Sanctum offline sync endpoint once coverage returns.'],
                    ['q' => 'What prevents duplicate reports for the same community?', 'a' => 'REMP checks per tenant and community within a 24-hour window and automatically links duplicate submissions to the original tracking code.'],
                    ['q' => 'Do cost updates alter previously approved investment plans?', 'a' => 'Never. Every assessment and cost estimate stores an immutable JSON snapshot of parameters, solar PSH, and unit prices at the time of calculation.'],
                ] as $idx => $faq)
                    <div class="rounded-2xl border border-border bg-card dark:border-night-800 dark:bg-night-900">
                        <button type="button"
                                @click="openIdx = openIdx === {{ $idx }} ? null : {{ $idx }}"
                                :aria-expanded="(openIdx === {{ $idx }}).toString()"
                                class="flex w-full items-center justify-between px-5 py-4 text-left font-display text-sm font-semibold text-night-900 dark:text-white">
                            <span>{{ $faq['q'] }}</span>
                            <span class="text-muted" x-text="openIdx === {{ $idx }} ? '−' : '+'"></span>
                        </button>
                        <div x-show="openIdx === {{ $idx }}" x-transition class="border-t border-border px-5 py-3.5 text-sm text-muted dark:border-night-800">
                            {{ $faq['a'] }}
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <!-- CTA Banner -->
    <section class="bg-white pb-20 dark:bg-night-950">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="rounded-3xl bg-night-900 px-6 py-14 text-center text-white sm:px-12">
                <h2 class="font-display text-2xl font-bold sm:text-4xl">Ready to launch your State workflow?</h2>
                <p class="mx-auto mt-3 max-w-xl text-sm text-white/80">Start with a 14-day Free Trial — no card required.</p>
                <div class="mt-8 flex flex-wrap justify-center gap-4">
                    <x-button variant="accent" size="lg" :href="route('onboarding.register')">Start Free Trial</x-button>
                    <x-button variant="secondary" size="lg" :href="route('contact')">Talk to Us</x-button>
                </div>
            </div>
        </div>
    </section>
</x-public-layout>
