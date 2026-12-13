@php
    $stats = $landingStats ?? [
        'communities_reported' => 0,
        'communities_assessed' => 0,
        'total_demand_kw' => 0.0,
        'states_covered' => 0,
    ];
    $plansMap = $plans ?? [];
    $basicPrice = (float) ($plansMap['state-basic']['price_ngn'] ?? 250000);
    $proPrice = (float) ($plansMap['state-pro']['price_ngn'] ?? 500000);
    $fedPrice = (float) ($plansMap['federal-enterprise']['price_ngn'] ?? 2500000);
@endphp

<x-public-layout
    title="REMP v2.0 — National Rural Electrification Needs Assessment and Planning Platform"
    description="REMP turns community electricity reports into verified assessments, costed recommendations, and funded investment plans across Nigeria."
>
    <!-- Hero (Split text + licensed image with HTML fallback) -->
    <section
        data-subtle-reveal
        class="bg-white py-16 sm:py-20 lg:py-24 opacity-0 translate-y-2 transition-all duration-500 dark:bg-night-950"
    >
        <div class="mx-auto grid max-w-7xl grid-cols-1 items-center gap-12 px-4 sm:px-6 lg:grid-cols-2 lg:gap-16 lg:px-8">
            <div class="space-y-6">
                <p class="inline-flex items-center rounded-full bg-power-100 px-3.5 py-1 text-xs font-semibold text-power-800 dark:bg-power-900 dark:text-power-100">
                    National Rural Electrification Platform for Nigeria
                </p>

                <h1 class="font-display text-4xl font-bold leading-tight text-night-900 dark:text-white sm:text-5xl">
                    Every community, every State, one plan for power
                </h1>

                <p class="max-w-xl text-base leading-relaxed text-muted sm:text-lg">
                    REMP turns community electricity reports into verified assessments, rule-based recommendations, and costed investment plans across all 36 States, the FCT, and 774 LGAs.
                </p>

                <div class="flex flex-wrap items-center gap-4 pt-1">
                    <a
                        href="{{ route('onboarding.register') }}"
                        class="inline-flex items-center rounded-button bg-power-800 px-5 py-3 text-base font-semibold text-white transition hover:bg-power-700 focus:outline-none focus:ring-2 focus:ring-power-600"
                    >
                        Start Free Trial
                    </a>
                    <a
                        href="{{ route('pricing') }}"
                        class="inline-flex items-center rounded-button border border-border bg-white px-5 py-3 text-base font-semibold text-ink transition hover:bg-surface focus:outline-none focus:ring-2 focus:ring-power-600 dark:border-night-700 dark:bg-night-800 dark:text-white"
                    >
                        View Pricing
                    </a>
                </div>

                <p class="text-xs text-muted">
                    Piloted in Kogi (Okene, Idah, Kabba/Bunu). Built for the Federal Ministry of Power and State rural electrification agencies. 14-day trial with no card required.
                </p>
            </div>

            <figure x-data="{ failed: false }" class="space-y-2">
                <img
                    x-show="!failed"
                    x-on:error="failed = true"
                    src="https://images.unsplash.com/photo-1509391366360-2e959784a276?auto=format&fit=crop&w=1200&q=80"
                    alt="Solar photovoltaic panels installed in a rural electrification field"
                    loading="eager"
                    fetchpriority="high"
                    width="1200"
                    height="900"
                    class="w-full aspect-[4/3] rounded-2xl object-cover"
                >
                <div x-show="failed" x-cloak class="rounded-2xl border border-border bg-card p-6 space-y-4 dark:border-night-800 dark:bg-night-900">
                    <p class="text-xs font-semibold text-power-800 dark:text-power-100">Example planning summary</p>
                    <div class="grid grid-cols-3 gap-4">
                        <div>
                            <p class="text-xs text-muted">Assessed</p>
                            <p class="font-display text-xl font-bold text-night-900 dark:text-white">312</p>
                        </div>
                        <div>
                            <p class="text-xs text-muted">Demand</p>
                            <p class="font-display text-xl font-bold text-power-800 dark:text-power-100">4,820 kW</p>
                        </div>
                        <div>
                            <p class="text-xs text-muted">CAPEX</p>
                            <p class="font-display text-xl font-bold text-night-900 dark:text-white">&#8358;6.4B</p>
                        </div>
                    </div>
                    <div class="space-y-2 text-xs">
                        <div class="flex items-center justify-between">
                            <span>Critical need</span>
                            <span class="font-semibold text-danger">42%</span>
                        </div>
                        <div class="h-2 w-full rounded-full bg-surface"><div class="h-2 w-5/12 rounded-full bg-danger"></div></div>
                    </div>
                </div>
                <figcaption class="text-xs text-muted">Illustrative photo — not a REMP project site</figcaption>
            </figure>
        </div>
    </section>

    <!-- Live Stats Row (Plain numbers, no cards) -->
    <section class="bg-white py-12 dark:bg-night-950">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-2 gap-8 lg:grid-cols-4">
                <div>
                    <p class="font-display text-3xl font-bold text-night-900 dark:text-white sm:text-4xl">{{ number_format((int) $stats['communities_reported']) }}</p>
                    <p class="mt-1 text-sm text-muted">Communities reported</p>
                </div>
                <div>
                    <p class="font-display text-3xl font-bold text-power-800 dark:text-power-100 sm:text-4xl">{{ number_format((int) $stats['communities_assessed']) }}</p>
                    <p class="mt-1 text-sm text-muted">Communities assessed</p>
                </div>
                <div>
                    <p class="font-display text-3xl font-bold text-night-900 dark:text-white sm:text-4xl">{{ number_format((float) $stats['total_demand_kw'], 1) }} kW</p>
                    <p class="mt-1 text-sm text-muted">Calculated demand</p>
                </div>
                <div>
                    <p class="font-display text-3xl font-bold text-power-800 dark:text-power-100 sm:text-4xl">{{ number_format((int) $stats['states_covered']) }}</p>
                    <p class="mt-1 text-sm text-muted">States covered</p>
                </div>
            </div>
        </div>
    </section>

    <hr class="mx-auto max-w-7xl border-border dark:border-night-800">

    <!-- How It Works (Plain list with titles and 1 line each — no cards, no big numbers) -->
    <section class="bg-white py-16 sm:py-20 dark:bg-night-950">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 space-y-10">
            <div class="max-w-2xl space-y-3">
                <h2 class="font-display text-3xl font-bold text-night-900 dark:text-white">How REMP works from report to funding</h2>
                <p class="text-base text-muted">
                    Four structured stages keep citizen submissions, field engineering visits, demand math, and investment budgets connected in one auditable workflow.
                </p>
            </div>

            <ol class="grid grid-cols-1 gap-8 sm:grid-cols-2 lg:grid-cols-4">
                <li class="space-y-2">
                    <h3 class="font-display text-lg font-bold text-power-800 dark:text-power-100">Report</h3>
                    <p class="text-sm leading-relaxed text-muted">Residents or community leaders submit an electricity need online or by SMS and receive a tracking code.</p>
                </li>
                <li class="space-y-2">
                    <h3 class="font-display text-lg font-bold text-power-800 dark:text-power-100">Verify</h3>
                    <p class="text-sm leading-relaxed text-muted">LGA officers verify the report and field collectors record GPS, household count, institutions, and grid distance.</p>
                </li>
                <li class="space-y-2">
                    <h3 class="font-display text-lg font-bold text-power-800 dark:text-power-100">Assess</h3>
                    <p class="text-sm leading-relaxed text-muted">Energy analysts calculate household and institutional demand, daily kWh, and an auditable 0 to 100 FRD score.</p>
                </li>
                <li class="space-y-2">
                    <h3 class="font-display text-lg font-bold text-power-800 dark:text-power-100">Fund</h3>
                    <p class="text-sm leading-relaxed text-muted">State planners rank communities, build budget-capped investment plans, and export PDF dossiers for funders.</p>
                </li>
            </ol>

            <div>
                <a href="{{ route('how-it-works') }}" class="text-sm font-semibold text-power-800 underline transition hover:text-power-600 dark:text-power-100">
                    Read the full four-stage workflow
                </a>
            </div>
        </div>
    </section>

    <!-- Features Split (Left text + bullets, right licensed image) -->
    <section class="bg-white py-16 sm:py-20 dark:bg-night-950">
        <div class="mx-auto grid max-w-7xl grid-cols-1 items-center gap-12 px-4 sm:px-6 lg:grid-cols-2 lg:gap-16 lg:px-8">
            <div class="space-y-6">
                <h2 class="font-display text-3xl font-bold text-night-900 dark:text-white">Built for State isolation and national visibility</h2>
                <p class="text-base text-muted">
                    Each State workspace isolates its operational records while providing standardised metrics for Federal planning and anonymised Partner API feeds.
                </p>

                <ul class="space-y-3 text-sm text-ink dark:text-white">
                    <li>Public reporting with 24-hour per-community deduplication and Nigeria GPS bounds validation.</li>
                    <li>Viewport-capped GIS map built for 100,000+ communities with FRD severity clustering.</li>
                    <li>Rule-based engineering recommendations with terrain and security logistics multipliers in Naira.</li>
                    <li>Weighted five-criteria prioritisation with an optional National Equity Modifier.</li>
                </ul>

                <div class="flex flex-wrap gap-4 pt-2">
                    <a href="{{ route('features') }}" class="rounded-button bg-power-800 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-power-700 focus:outline-none focus:ring-2 focus:ring-power-600">
                        Explore All Features
                    </a>
                    <a href="{{ route('public.report') }}" class="rounded-button border border-border bg-white px-5 py-2.5 text-sm font-semibold text-ink transition hover:bg-surface focus:outline-none focus:ring-2 focus:ring-power-600 dark:border-night-700 dark:bg-night-800 dark:text-white">
                        Submit Community Report
                    </a>
                </div>
            </div>

            <figure x-data="{ failed: false }" class="space-y-2">
                <img
                    x-show="!failed"
                    x-on:error="failed = true"
                    src="https://images.unsplash.com/photo-1473341304170-971dccb5ac1e?auto=format&fit=crop&w=1200&q=80"
                    alt="Electricity distribution lines crossing rural countryside"
                    loading="lazy"
                    width="1200"
                    height="750"
                    class="w-full aspect-[16/10] rounded-2xl object-cover"
                >
                <div x-show="failed" x-cloak class="rounded-2xl border border-border bg-card p-6 space-y-3 dark:border-night-800 dark:bg-night-900">
                    <p class="font-display text-base font-bold text-night-900 dark:text-white">National GIS Coverage</p>
                    <p class="text-sm text-muted">36 States and FCT, 774 LGAs, viewport-capped marker clustering.</p>
                </div>
                <figcaption class="text-xs text-muted">Illustrative photo — not a REMP project site</figcaption>
            </figure>
        </div>
    </section>

    <!-- Pricing Teaser (Table, not cards) -->
    <section class="bg-white py-16 sm:py-20 dark:bg-night-950">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 space-y-6">
            <div class="max-w-2xl space-y-2">
                <h2 class="font-display text-3xl font-bold text-night-900 dark:text-white">Transparent pricing for government planning</h2>
                <p class="text-base text-muted">Start with a 14-day free trial and upgrade when your State is ready to publish investment plans.</p>
            </div>

            <div class="overflow-x-auto rounded-2xl border border-border dark:border-night-800">
                <table class="min-w-full divide-y divide-border text-sm dark:divide-night-800">
                    <thead class="bg-power-50 text-left text-xs font-semibold text-power-800 dark:bg-night-800 dark:text-power-100">
                        <tr>
                            <th class="px-5 py-3.5">Plan</th>
                            <th class="px-5 py-3.5">Monthly Price</th>
                            <th class="px-5 py-3.5">Scope</th>
                            <th class="px-5 py-3.5 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border bg-white dark:divide-night-800 dark:bg-night-900">
                        <tr>
                            <td class="px-5 py-4 font-display font-semibold text-ink dark:text-white">Free Trial</td>
                            <td class="px-5 py-4 font-display font-bold text-power-800 dark:text-power-100">&#8358;0 for 14 days</td>
                            <td class="px-5 py-4 text-muted">5 users, 100 communities, reporting and FRD assessment</td>
                            <td class="px-5 py-4 text-right">
                                <a href="{{ route('onboarding.register', ['plan' => 'trial']) }}" class="font-semibold text-power-800 underline hover:text-power-600 dark:text-power-100">Start Free Trial</a>
                            </td>
                        </tr>
                        <tr>
                            <td class="px-5 py-4 font-display font-semibold text-ink dark:text-white">State Basic</td>
                            <td class="px-5 py-4 font-display font-bold text-power-800 dark:text-power-100">{{ \App\Support\Money::formatNaira($basicPrice) }} / month</td>
                            <td class="px-5 py-4 text-muted">20 users, 5,000 communities, GIS map, costing</td>
                            <td class="px-5 py-4 text-right">
                                <a href="{{ route('onboarding.register', ['plan' => 'state-basic']) }}" class="font-semibold text-power-800 underline hover:text-power-600 dark:text-power-100">Choose State Basic</a>
                            </td>
                        </tr>
                        <tr>
                            <td class="px-5 py-4 font-display font-semibold text-ink dark:text-white">State Pro</td>
                            <td class="px-5 py-4 font-display font-bold text-power-800 dark:text-power-100">{{ \App\Support\Money::formatNaira($proPrice) }} / month</td>
                            <td class="px-5 py-4 text-muted">50 users, unlimited communities, prioritisation, investment plans, PDF/Excel reports</td>
                            <td class="px-5 py-4 text-right">
                                <a href="{{ route('onboarding.register', ['plan' => 'state-pro']) }}" class="font-semibold text-power-800 underline hover:text-power-600 dark:text-power-100">Choose State Pro</a>
                            </td>
                        </tr>
                        <tr>
                            <td class="px-5 py-4 font-display font-semibold text-ink dark:text-white">Federal Enterprise</td>
                            <td class="px-5 py-4 font-display font-bold text-power-800 dark:text-power-100">{{ \App\Support\Money::formatNaira($fedPrice) }} / month</td>
                            <td class="px-5 py-4 text-muted">200 users, all 37 States and FCT, national prioritisation, Partner API</td>
                            <td class="px-5 py-4 text-right">
                                <a href="{{ route('contact') }}" class="font-semibold text-power-800 underline hover:text-power-600 dark:text-power-100">Contact Team</a>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <!-- FAQ (Plain accordion) -->
    <section class="bg-white py-16 sm:py-20 dark:bg-night-950" x-data="{ open: 0 }">
        <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8 space-y-6">
            <h2 class="font-display text-3xl font-bold text-night-900 dark:text-white">Frequently asked questions</h2>
            @php
                $faqs = [
                    ['q' => 'Do I need a card for the trial?', 'a' => 'No. You can register a workspace and evaluate REMP for 14 days without entering payment card details.'],
                    ['q' => 'Is each State workspace isolated?', 'a' => 'Yes. Row-level tenant scoping ensures a State can only view and manage its own reports, field visits, assessments, and investment plans.'],
                    ['q' => 'Are reporter phone numbers shared with external partners?', 'a' => 'No. Partner API responses and partner pipeline exports strip all reporter names, phone numbers, and emails.'],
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
                            <svg
                                class="h-4 w-4 shrink-0 text-power-800 transition-transform duration-200 dark:text-power-100"
                                :class="open === {{ $i }} ? 'rotate-180' : ''"
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke="currentColor"
                                stroke-width="2"
                                aria-hidden="true"
                            >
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

    <!-- Latest News (Only shown if published posts exist — plain list, not cards) -->
    @if(!empty($latestPosts))
        <section class="bg-white py-16 sm:py-20 dark:bg-night-950">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 space-y-8">
                <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
                    <div class="space-y-2">
                        <h2 class="font-display text-3xl font-bold text-night-900 dark:text-white">Latest News</h2>
                        <p class="text-base text-muted">Updates, field lessons, and methodology notes from REMP.</p>
                    </div>
                    <a
                        href="{{ route('blog.index') }}"
                        class="inline-flex items-center gap-2 text-sm font-semibold text-power-800 underline transition hover:text-power-600 dark:text-power-100"
                    >
                        <span>View all news</span>
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                        </svg>
                    </a>
                </div>

                <ul class="divide-y divide-border border-t border-b border-border dark:divide-night-800 dark:border-night-800">
                    @foreach($latestPosts as $newsItem)
                        <li class="py-5">
                            <div class="flex flex-col justify-between gap-2 sm:flex-row sm:items-baseline">
                                <a href="{{ route('blog.show', ['slug' => $newsItem['slug']]) }}" class="font-display text-lg font-bold text-night-900 transition hover:text-power-800 dark:text-white dark:hover:text-power-100">
                                    {{ $newsItem['title'] }}
                                </a>
                                <span class="text-xs text-muted shrink-0">{{ $newsItem['published_at'] }}</span>
                            </div>
                            <p class="mt-1 text-sm text-muted">{{ $newsItem['excerpt'] }}</p>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    <!-- Solid CTA Banner (Once-only subtle reveal) -->
    <section
        data-subtle-reveal
        class="bg-white pb-20 opacity-0 translate-y-2 transition-all duration-500 dark:bg-night-950"
    >
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="rounded-3xl bg-night-900 px-6 py-14 text-center text-white sm:px-12">
                <h2 class="font-display text-2xl font-bold sm:text-4xl">Ready to map your State energy needs</h2>
                <p class="mx-auto mt-3 max-w-xl text-sm text-white">Provision a State workspace in minutes with a 14-day free trial.</p>
                <div class="mt-8 flex flex-wrap justify-center gap-4">
                    <a href="{{ route('onboarding.register') }}" class="rounded-button bg-sun-500 px-5 py-3 text-base font-semibold text-night-900 transition hover:bg-sun-400 focus:outline-none focus:ring-2 focus:ring-sun-500">
                        Start Free Trial
                    </a>
                    <a href="{{ route('contact') }}" class="rounded-button border border-white bg-night-900 px-5 py-3 text-base font-semibold text-white transition hover:bg-night-800 focus:outline-none focus:ring-2 focus:ring-white">
                        Talk to Our Team
                    </a>
                </div>
            </div>
        </div>
    </section>
</x-public-layout>
