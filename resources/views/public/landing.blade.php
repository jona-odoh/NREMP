@php
    $contactEmail = config('mail.from.address', 'hello@remp.com.ng');
    $trialPrice = (float) ($plans['free-trial']['price_ngn'] ?? 0);
    $proPrice = (float) ($plans['state-pro']['price_ngn'] ?? 500000);
    $fedPrice = (float) ($plans['federal-enterprise']['price_ngn'] ?? 2500000);
@endphp

<x-public-layout
    title="REMP — National Rural Electrification Needs Assessment and Planning Platform"
    description="REMP turns community reports into verified assessments, costed recommendations, and funded investment plans — from Kogi pilot to all 774 LGAs."
>
    <!-- 2. HERO (Split Layout, White Background, Pure HTML/Tailwind Dashboard Mock) -->
    <section class="border-b border-border bg-white dark:border-night-800 dark:bg-night-950">
        <div class="mx-auto grid max-w-7xl grid-cols-1 items-center gap-12 px-4 py-16 sm:px-6 lg:grid-cols-2 lg:gap-16 lg:px-8 lg:py-24">
            <!-- Hero Left -->
            <div class="space-y-6">
                <span class="inline-flex items-center rounded-full bg-power-100 px-3.5 py-1 text-xs font-semibold text-power-800 dark:bg-power-900 dark:text-power-100">
                    National Rural Electrification Platform &bull; Nigeria
                </span>

                <h1 class="font-display text-4xl font-bold leading-tight tracking-tight text-night-900 dark:text-white sm:text-5xl lg:text-[52px]">
                    Every community. Every State. One plan for power.
                </h1>

                <p class="max-w-xl text-base leading-relaxed text-muted sm:text-lg">
                    REMP turns community reports into verified assessments, costed recommendations, and funded investment plans — from Kogi pilot to all 774 LGAs.
                </p>

                <div class="flex flex-wrap items-center gap-3 pt-1">
                    <x-button variant="primary" size="lg" :href="route('onboarding.register')">Start Free Trial</x-button>
                    <x-button variant="secondary" size="lg" :href="route('pricing')">See Pricing</x-button>
                </div>

                <div class="flex flex-wrap items-center gap-x-6 gap-y-2 pt-2 text-xs text-muted">
                    <span>Piloted in Kogi &bull; Okene, Idah, Kabba/Bunu</span>
                    <span>14-day trial &bull; No card required</span>
                </div>
            </div>

            <!-- Hero Right: Original HTML/Tailwind REMP Dashboard Mock -->
            <div>
                <div class="rounded-2xl border border-border bg-card p-5 shadow-card transition-all duration-200 hover:shadow-md dark:border-night-800 dark:bg-night-900 space-y-5" role="region" aria-label="Example REMP dashboard preview">
                    <div class="flex items-center justify-between border-b border-border pb-3 dark:border-night-800">
                        <div>
                            <p class="font-display text-sm font-bold text-night-900 dark:text-white">Kogi State Planning Overview</p>
                            <p class="text-[11px] text-muted">Example dashboard &middot; Illustrative planning model</p>
                        </div>
                        <span class="rounded-full bg-power-100 px-2.5 py-0.5 text-[11px] font-semibold text-power-800">v2.0</span>
                    </div>

                    <!-- Mini Stat Row -->
                    <div class="grid grid-cols-3 gap-3">
                        <div class="rounded-button border border-border bg-surface p-3 dark:border-night-700 dark:bg-night-800">
                            <p class="text-[10px] font-medium uppercase text-muted">Assessed</p>
                            <p class="mt-1 font-display text-lg font-bold text-night-900 dark:text-white">48</p>
                        </div>
                        <div class="rounded-button border border-border bg-surface p-3 dark:border-night-700 dark:bg-night-800">
                            <p class="text-[10px] font-medium uppercase text-muted">Demand</p>
                            <p class="mt-1 font-display text-lg font-bold text-power-800 dark:text-power-100">2.4 MW</p>
                        </div>
                        <div class="rounded-button border border-border bg-surface p-3 dark:border-night-700 dark:bg-night-800">
                            <p class="text-[10px] font-medium uppercase text-muted">CAPEX</p>
                            <p class="mt-1 font-display text-lg font-bold text-night-900 dark:text-white">&#8358;1.6B</p>
                        </div>
                    </div>

                    <!-- Mini FRD Bar Chart -->
                    <div class="space-y-2">
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-muted">FRD Need Distribution</p>
                        <div class="space-y-2 text-xs">
                            <div class="flex items-center gap-3">
                                <span class="w-16 text-muted">Critical</span>
                                <div class="h-2.5 flex-1 rounded-full bg-surface dark:bg-night-800">
                                    <div class="h-2.5 w-4/5 rounded-full bg-danger"></div>
                                </div>
                                <span class="w-8 text-right font-display font-semibold">19</span>
                            </div>
                            <div class="flex items-center gap-3">
                                <span class="w-16 text-muted">High</span>
                                <div class="h-2.5 flex-1 rounded-full bg-surface dark:bg-night-800">
                                    <div class="h-2.5 w-3/5 rounded-full bg-sun-500"></div>
                                </div>
                                <span class="w-8 text-right font-display font-semibold">14</span>
                            </div>
                            <div class="flex items-center gap-3">
                                <span class="w-16 text-muted">Moderate</span>
                                <div class="h-2.5 flex-1 rounded-full bg-surface dark:bg-night-800">
                                    <div class="h-2.5 w-2/5 rounded-full bg-sun-400"></div>
                                </div>
                                <span class="w-8 text-right font-display font-semibold">10</span>
                            </div>
                            <div class="flex items-center gap-3">
                                <span class="w-16 text-muted">Low</span>
                                <div class="h-2.5 flex-1 rounded-full bg-surface dark:bg-night-800">
                                    <div class="h-2.5 w-1/5 rounded-full bg-success"></div>
                                </div>
                                <span class="w-8 text-right font-display font-semibold">5</span>
                            </div>
                        </div>
                    </div>

                    <!-- Mini Ranked List -->
                    <div class="space-y-2 border-t border-border pt-3 dark:border-night-800">
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-muted">Top Priority Queue</p>
                        <div class="divide-y divide-border text-xs dark:divide-night-800">
                            <div class="flex items-center justify-between py-2">
                                <span class="font-medium text-night-900 dark:text-white">1. Obehira (Okene)</span>
                                <div class="flex items-center gap-2">
                                    <span class="rounded bg-danger/15 px-2 py-0.5 text-[10px] font-bold text-danger">CRITICAL</span>
                                    <span class="font-display font-semibold">&#8358;45.5M</span>
                                </div>
                            </div>
                            <div class="flex items-center justify-between py-2">
                                <span class="font-medium text-night-900 dark:text-white">2. Ugwoda (Idah)</span>
                                <div class="flex items-center gap-2">
                                    <span class="rounded bg-sun-100 px-2 py-0.5 text-[10px] font-bold text-sun-600">HIGH</span>
                                    <span class="font-display font-semibold">&#8358;38.2M</span>
                                </div>
                            </div>
                            <div class="flex items-center justify-between py-2">
                                <span class="font-medium text-night-900 dark:text-white">3. Ayetoro (Kabba/Bunu)</span>
                                <div class="flex items-center gap-2">
                                    <span class="rounded bg-sun-100 px-2 py-0.5 text-[10px] font-bold text-sun-600">HIGH</span>
                                    <span class="font-display font-semibold">&#8358;31.0M</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 3. STATS BAR (Live Cached Numbers from DashboardService) -->
    <section class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
        <div class="mb-4 flex items-center justify-between">
            <span class="text-xs font-semibold uppercase tracking-wider text-muted">Live from REMP</span>
            <a href="{{ route('public.report') }}" class="text-xs font-semibold text-power-800 hover:underline dark:text-power-100">Submit a community report &rarr;</a>
        </div>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <x-stat label="Communities Reported" :value="number_format($landingStats['communities_reported'] ?? 0)" />
            <x-stat label="Communities Assessed" :value="number_format($landingStats['communities_assessed'] ?? 0)" />
            <x-stat label="Total Demand (kW)" :value="number_format((float) ($landingStats['total_demand_kw'] ?? 0), 1) . ' kW'" />
            <x-stat label="States Covered" :value="number_format($landingStats['states_covered'] ?? 0) . ' / 37'" />
        </div>
    </section>

    <!-- 4. TRUST / PILOT BAR -->
    <section class="border-y border-border bg-card dark:border-night-800 dark:bg-night-900">
        <div class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-4 px-4 py-5 text-xs sm:flex-row sm:px-6 lg:px-8">
            <div class="flex flex-wrap items-center justify-center gap-2">
                <span class="font-display font-semibold text-night-900 dark:text-white">Piloted in Kogi State</span>
                <span class="rounded-full bg-power-50 px-3 py-1 font-medium text-power-800 dark:bg-night-800 dark:text-power-100">Okene</span>
                <span class="rounded-full bg-power-50 px-3 py-1 font-medium text-power-800 dark:bg-night-800 dark:text-power-100">Idah</span>
                <span class="rounded-full bg-power-50 px-3 py-1 font-medium text-power-800 dark:bg-night-800 dark:text-power-100">Kabba/Bunu</span>
            </div>
            <p class="font-medium text-muted">Built for Federal Ministry of Power / REA</p>
        </div>
    </section>

    <!-- 5. FEATURES (3-Col Cards, 6 Cards, Original Inline SVGs) -->
    <section id="features" class="scroll-mt-20 mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-2xl text-center">
            <span class="text-xs font-semibold uppercase tracking-wider text-power-700">Platform Capabilities</span>
            <h2 class="mt-2 font-display text-3xl font-bold text-night-900 dark:text-white">Built for the full rural electrification lifecycle</h2>
            <p class="mt-3 text-sm text-muted">Six integrated modules that connect citizens, field engineers, state planners, and funders.</p>
        </div>

        <div class="mt-12 grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
            <!-- Card 1: Public Reporting -->
            <x-card class="flex flex-col justify-between space-y-4">
                <div class="space-y-3">
                    <div class="flex h-11 w-11 items-center justify-center rounded-button bg-power-100 text-power-800 dark:bg-power-900 dark:text-power-100">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 21s-6-5.686-6-10a6 6 0 1112 0c0 4.314-6 10-6 10z" />
                            <circle cx="12" cy="11" r="2" />
                        </svg>
                    </div>
                    <h3 class="font-display text-lg font-bold text-night-900 dark:text-white">Public Reporting</h3>
                    <p class="text-sm text-muted">Anyone can report no power in 3 minutes, with GPS + tracking code.</p>
                </div>
                <a href="{{ route('public.report') }}" class="text-xs font-semibold text-power-800 hover:underline dark:text-power-100">Learn more &rarr;</a>
            </x-card>

            <!-- Card 2: Field Verification -->
            <x-card class="flex flex-col justify-between space-y-4">
                <div class="space-y-3">
                    <div class="flex h-11 w-11 items-center justify-center rounded-button bg-power-100 text-power-800 dark:bg-power-900 dark:text-power-100">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 14l2 2 4-4" />
                        </svg>
                    </div>
                    <h3 class="font-display text-lg font-bold text-night-900 dark:text-white">Field Verification</h3>
                    <p class="text-sm text-muted">LGA Officers verify reports, collect GPS, photos, and grid distance.</p>
                </div>
                <a href="{{ route('login') }}" class="text-xs font-semibold text-power-800 hover:underline dark:text-power-100">Learn more &rarr;</a>
            </x-card>

            <!-- Card 3: Energy Assessment -->
            <x-card class="flex flex-col justify-between space-y-4">
                <div class="space-y-3">
                    <div class="flex h-11 w-11 items-center justify-center rounded-button bg-power-100 text-power-800 dark:bg-power-900 dark:text-power-100">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <rect x="4" y="3" width="16" height="18" rx="2" />
                            <path stroke-linecap="round" d="M8 7h8M8 11h2M12 11h4M8 15h2M12 15h4" />
                        </svg>
                    </div>
                    <h3 class="font-display text-lg font-bold text-night-900 dark:text-white">Energy Assessment</h3>
                    <p class="text-sm text-muted">Real demand + FRD score (0-100) from appliances, solar, and institutions.</p>
                </div>
                <a href="{{ route('login') }}" class="text-xs font-semibold text-power-800 hover:underline dark:text-power-100">Learn more &rarr;</a>
            </x-card>

            <!-- Card 4: Recommendation + Costing -->
            <x-card class="flex flex-col justify-between space-y-4">
                <div class="space-y-3">
                    <div class="flex h-11 w-11 items-center justify-center rounded-button bg-power-100 text-power-800 dark:bg-power-900 dark:text-power-100">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9.663 17h4.673M12 3a6 6 0 00-3 11.197V16a1 1 0 001 1h4a1 1 0 001-1v-1.803A6 6 0 0012 3zM10 21h4" />
                        </svg>
                    </div>
                    <h3 class="font-display text-lg font-bold text-night-900 dark:text-white">Recommendation + Costing</h3>
                    <p class="text-sm text-muted">Right solution + full CAPEX in &#8358;, with sizing and feasibility.</p>
                </div>
                <a href="{{ route('login') }}" class="text-xs font-semibold text-power-800 hover:underline dark:text-power-100">Learn more &rarr;</a>
            </x-card>

            <!-- Card 5: Prioritisation -->
            <x-card class="flex flex-col justify-between space-y-4">
                <div class="space-y-3">
                    <div class="flex h-11 w-11 items-center justify-center rounded-button bg-power-100 text-power-800 dark:bg-power-900 dark:text-power-100">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 20h16M7 16v-5M12 16V8M17 16v-9" />
                        </svg>
                    </div>
                    <h3 class="font-display text-lg font-bold text-night-900 dark:text-white">Prioritisation</h3>
                    <p class="text-sm text-muted">Rank every community by need, population, cost, and equity.</p>
                </div>
                <a href="{{ route('pricing') }}" class="text-xs font-semibold text-power-800 hover:underline dark:text-power-100">Learn more &rarr;</a>
            </x-card>

            <!-- Card 6: Investment Plans -->
            <x-card class="flex flex-col justify-between space-y-4">
                <div class="space-y-3">
                    <div class="flex h-11 w-11 items-center justify-center rounded-button bg-power-100 text-power-800 dark:bg-power-900 dark:text-power-100">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M7 3h7l5 5v13a1 1 0 01-1 1H7a1 1 0 01-1-1V4a1 1 0 011-1zM14 3v5h5M9 13h6M9 17h4" />
                        </svg>
                    </div>
                    <h3 class="font-display text-lg font-bold text-night-900 dark:text-white">Investment Plans</h3>
                    <p class="text-sm text-muted">Budget-capped, phased plans funders can actually approve.</p>
                </div>
                <a href="{{ route('pricing') }}" class="text-xs font-semibold text-power-800 hover:underline dark:text-power-100">Learn more &rarr;</a>
            </x-card>
        </div>
    </section>

    <!-- 6. HOW IT WORKS (4 Numbered Steps, Horizontal Desktop / Stacked Mobile) -->
    <section id="how-it-works" class="scroll-mt-20 border-y border-border bg-card py-16 dark:border-night-800 dark:bg-night-900">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="mx-auto max-w-2xl text-center">
                <span class="text-xs font-semibold uppercase tracking-wider text-power-700">How It Works</span>
                <h2 class="mt-2 font-display text-3xl font-bold text-night-900 dark:text-white">Four steps from report to funded power</h2>
            </div>

            <div class="mt-12 grid grid-cols-1 gap-8 md:grid-cols-4">
                @foreach([
                    ['num' => '01', 'title' => 'Report', 'desc' => 'Community reports no power.'],
                    ['num' => '02', 'title' => 'Verify', 'desc' => 'Field team verifies on site.'],
                    ['num' => '03', 'title' => 'Assess', 'desc' => 'Demand + FRD calculated.'],
                    ['num' => '04', 'title' => 'Fund', 'desc' => 'Ranked plan + costed proposal.'],
                ] as $idx => $step)
                    <div class="relative flex flex-col items-center text-center">
                        <div class="flex h-12 w-12 items-center justify-center rounded-full bg-sun-500 font-display text-sm font-bold text-night-900">
                            {{ $step['num'] }}
                        </div>
                        @if($idx < 3)
                            <svg class="pointer-events-none absolute -right-4 top-5 hidden h-4 w-4 text-muted md:block" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                            </svg>
                        @endif
                        <h3 class="mt-4 font-display text-base font-bold text-night-900 dark:text-white">{{ $step['title'] }}</h3>
                        <p class="mt-1 text-sm text-muted">{{ $step['desc'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <!-- 7. MAP / GIS TEASER (Reversed Split — Visual Left, Text Right, Zero Leaflet JS on Landing) -->
    <section class="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 items-center gap-10 lg:grid-cols-12">
            <!-- Visual Left -->
            <div class="lg:col-span-6">
                <x-card class="space-y-4">
                    <div class="flex items-center justify-between border-b border-border pb-3 dark:border-night-800">
                        <div>
                            <p class="font-display text-base font-bold text-night-900 dark:text-white">Nigeria &bull; 37 States</p>
                            <p class="text-xs text-muted">State-level FRD overview &middot; Drill down to 774 LGAs</p>
                        </div>
                        <x-badge variant="power">GIS Ready</x-badge>
                    </div>
                    <div class="divide-y divide-border text-sm dark:divide-night-800">
                        @foreach([
                            ['name' => 'Kogi', 'lgas' => '21 LGAs', 'frd' => 'CRITICAL', 'cls' => 'bg-danger/15 text-danger'],
                            ['name' => 'Niger', 'lgas' => '25 LGAs', 'frd' => 'HIGH', 'cls' => 'bg-sun-100 text-sun-600'],
                            ['name' => 'Kwara', 'lgas' => '16 LGAs', 'frd' => 'HIGH', 'cls' => 'bg-sun-100 text-sun-600'],
                            ['name' => 'Nasarawa', 'lgas' => '13 LGAs', 'frd' => 'MODERATE', 'cls' => 'bg-sun-50 text-earth-700'],
                            ['name' => 'Kaduna', 'lgas' => '23 LGAs', 'frd' => 'HIGH', 'cls' => 'bg-sun-100 text-sun-600'],
                        ] as $st)
                            <div class="flex items-center justify-between py-2.5">
                                <div>
                                    <span class="font-medium text-night-900 dark:text-white">{{ $st['name'] }}</span>
                                    <span class="ml-2 text-xs text-muted">{{ $st['lgas'] }}</span>
                                </div>
                                <span class="rounded px-2 py-0.5 text-[10px] font-bold {{ $st['cls'] }}">{{ $st['frd'] }}</span>
                            </div>
                        @endforeach
                    </div>
                    <div class="pt-2">
                        <x-button variant="secondary" size="sm" class="w-full" :href="route('login')">View Map</x-button>
                    </div>
                </x-card>
            </div>

            <!-- Text Right -->
            <div class="lg:col-span-6 space-y-5">
                <span class="text-xs font-semibold uppercase tracking-wider text-power-700">National GIS Map</span>
                <h2 class="font-display text-3xl font-bold text-night-900 dark:text-white">See every community on one map.</h2>
                <p class="text-sm leading-relaxed text-muted">
                    Built for national scale across 100,000+ communities without slowing down field phones or state planning offices.
                </p>
                <ul class="space-y-2.5 text-sm text-night-900 dark:text-white/90">
                    @foreach([
                        'Viewport-capped queries (max 500 markers per view for fast loads)',
                        'MarkerCluster grouping coloured by highest FRD severity',
                        'Fixed FRD colours (Critical, High, Moderate, Low) + Verified rings',
                        'Instant drill-down from Nigeria -> State -> LGA -> Ward -> Community',
                    ] as $bullet)
                        <li class="flex items-start gap-2.5">
                            <svg class="mt-0.5 h-4 w-4 shrink-0 text-power-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                            <span>{{ $bullet }}</span>
                        </li>
                    @endforeach
                </ul>
                <div class="pt-2">
                    <x-button variant="primary" :href="route('login')">Explore Map</x-button>
                </div>
            </div>
        </div>
    </section>

    <!-- 8. PRICING TEASER (3 Cards from subscription_plans) -->
    <section class="border-t border-border bg-white py-16 sm:py-20 dark:border-night-800 dark:bg-night-950">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <span class="text-xs font-semibold uppercase tracking-wider text-power-700">Pricing</span>
                    <h2 class="mt-1 font-display text-3xl font-bold text-night-900 dark:text-white">Priced for Nigerian States &amp; Federal Agencies</h2>
                </div>
                <a href="{{ route('pricing') }}" class="text-sm font-semibold text-power-800 hover:underline dark:text-power-100">See all pricing &rarr;</a>
            </div>

            <div class="mt-10 grid grid-cols-1 gap-6 md:grid-cols-3">
                <x-card class="flex flex-col justify-between space-y-5">
                    <div class="space-y-2">
                        <h3 class="font-display text-lg font-bold text-night-900 dark:text-white">Free Trial</h3>
                        <p class="font-display text-3xl font-bold text-night-900 dark:text-white">&#8358;{{ number_format($trialPrice, 0) }} <span class="text-xs font-normal text-muted">/ 14 days</span></p>
                        <ul class="space-y-1.5 pt-2 text-xs text-muted">
                            <li>5 users &amp; 100 communities</li>
                            <li>Public reporting &amp; verification queue</li>
                            <li>Energy assessment &amp; FRD scoring</li>
                        </ul>
                    </div>
                    <x-button variant="primary" class="w-full" :href="route('onboarding.register', ['plan' => 'trial'])">Start Free Trial</x-button>
                </x-card>

                <x-card class="flex flex-col justify-between space-y-5 border-2 border-power-600">
                    <div class="space-y-2">
                        <div class="flex items-center justify-between">
                            <h3 class="font-display text-lg font-bold text-night-900 dark:text-white">State Pro</h3>
                            <span class="rounded-full bg-sun-500 px-2.5 py-0.5 text-[11px] font-bold text-night-900">Most Popular</span>
                        </div>
                        <p class="font-display text-3xl font-bold text-night-900 dark:text-white">&#8358;{{ number_format($proPrice, 0) }} <span class="text-xs font-normal text-muted">/ month</span></p>
                        <ul class="space-y-1.5 pt-2 text-xs text-muted">
                            <li>50 users &amp; unlimited communities</li>
                            <li>Prioritisation, equity &amp; investment plans</li>
                            <li>PDF dossiers, Excel exports &amp; comparison</li>
                        </ul>
                    </div>
                    <x-button variant="accent" class="w-full" :href="route('onboarding.register', ['plan' => 'state-pro'])">Start with Trial</x-button>
                </x-card>

                <x-card class="flex flex-col justify-between space-y-5">
                    <div class="space-y-2">
                        <h3 class="font-display text-lg font-bold text-night-900 dark:text-white">Federal Enterprise</h3>
                        <p class="font-display text-3xl font-bold text-night-900 dark:text-white">&#8358;{{ number_format($fedPrice, 0) }} <span class="text-xs font-normal text-muted">/ month</span></p>
                        <ul class="space-y-1.5 pt-2 text-xs text-muted">
                            <li>200 users across all 37 States + FCT</li>
                            <li>National prioritisation &amp; Partner API</li>
                            <li>Dedicated support &amp; uptime SLA</li>
                        </ul>
                    </div>
                    <x-button variant="primary" class="w-full" :href="'mailto:' . $contactEmail . '?subject=REMP%20Federal%20Enterprise'">Contact Sales</x-button>
                </x-card>
            </div>
        </div>
    </section>

    <!-- 9. FAQ TEASER (2 Questions, Alpine Accordion) -->
    <section class="mx-auto max-w-4xl px-4 py-14 sm:px-6 lg:px-8">
        <div class="mb-6 flex items-center justify-between">
            <h2 class="font-display text-2xl font-bold text-night-900 dark:text-white">Quick Answers</h2>
            <a href="{{ route('pricing') }}#faq" class="text-xs font-semibold text-power-800 hover:underline dark:text-power-100">All FAQs &rarr;</a>
        </div>
        <div x-data="{ openIdx: 0 }" class="space-y-3">
            <div class="rounded-card border border-border bg-card dark:border-night-800 dark:bg-night-900">
                <button type="button"
                        @click="openIdx = openIdx === 0 ? null : 0"
                        :aria-expanded="(openIdx === 0).toString()"
                        aria-label="Toggle trial card FAQ"
                        class="flex w-full items-center justify-between px-5 py-4 text-left font-display text-sm font-semibold text-night-900 dark:text-white">
                    <span>Do I need a card for the trial?</span>
                    <span class="text-muted" x-text="openIdx === 0 ? '−' : '+'"></span>
                </button>
                <div x-show="openIdx === 0" x-transition class="border-t border-border px-5 py-3.5 text-sm text-muted dark:border-night-800">
                    No. Every new workspace starts with a 14-day Free Trial with no card required.
                </div>
            </div>

            <div class="rounded-card border border-border bg-card dark:border-night-800 dark:bg-night-900">
                <button type="button"
                        @click="openIdx = openIdx === 1 ? null : 1"
                        :aria-expanded="(openIdx === 1).toString()"
                        aria-label="Toggle data isolation FAQ"
                        class="flex w-full items-center justify-between px-5 py-4 text-left font-display text-sm font-semibold text-night-900 dark:text-white">
                    <span>Is my State's data isolated?</span>
                    <span class="text-muted" x-text="openIdx === 1 ? '−' : '+'"></span>
                </button>
                <div x-show="openIdx === 1" x-transition style="display: none;" class="border-t border-border px-5 py-3.5 text-sm text-muted dark:border-night-800">
                    Yes. Every tenant is strictly row-level isolated using Laravel TenantScope and Spatie Permission Teams.
                </div>
            </div>
        </div>
    </section>

    <!-- 10. CTA BANNER -->
    <section class="mx-auto max-w-7xl px-4 pb-20 sm:px-6 lg:px-8">
        <div class="rounded-3xl bg-night-900 px-6 py-14 text-center text-white sm:px-12">
            <h2 class="font-display text-2xl font-bold sm:text-4xl">Ready to see your State's energy needs?</h2>
            <p class="mx-auto mt-3 max-w-xl text-sm text-white/80">
                Launch your isolated workspace in minutes with a 14-day free trial, or speak directly with our deployment team.
            </p>
            <div class="mt-8 flex flex-wrap items-center justify-center gap-4">
                <x-button variant="accent" size="lg" :href="route('onboarding.register')">Start Free Trial</x-button>
                <x-button variant="secondary" size="lg" :href="'mailto:' . $contactEmail">Talk to us</x-button>
            </div>
        </div>
    </section>
</x-public-layout>
