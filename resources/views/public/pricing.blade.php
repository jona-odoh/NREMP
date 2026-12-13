@php
    $contactEmail = config('mail.from.address', 'hello@remp.com.ng');
    $dbPlans = collect($plans ?? [])->keyBy('slug');

    $tierCards = [
        [
            'slug' => 'trial',
            'name' => $dbPlans->get('free-trial')->name ?? 'Free Trial',
            'monthly' => (float) ($dbPlans->get('free-trial')->price_ngn ?? 0),
            'is_trial' => true,
            'is_popular' => false,
            'is_enterprise' => false,
            'description' => 'Evaluate REMP with your own State workspace.',
            'features' => [
                '5 users',
                '100 communities',
                'Public reporting',
                'Verification queue',
                'Assessment and FRD',
                'No card required',
            ],
            'cta_label' => 'Start Free Trial',
            'cta_url' => route('onboarding.register', ['plan' => 'trial']),
        ],
        [
            'slug' => 'state-basic',
            'name' => $dbPlans->get('state-basic')->name ?? 'State Basic',
            'monthly' => (float) ($dbPlans->get('state-basic')->price_ngn ?? 250000),
            'is_trial' => false,
            'is_popular' => false,
            'is_enterprise' => false,
            'description' => 'For one State getting started.',
            'features' => [
                '20 users',
                '5,000 communities',
                'Everything in Trial',
                'GIS map',
                'Recommendations and costing',
                'Email support',
            ],
            'cta_label' => 'Start State Basic Trial',
            'cta_url' => route('onboarding.register', ['plan' => 'state-basic']),
        ],
        [
            'slug' => 'state-pro',
            'name' => $dbPlans->get('state-pro')->name ?? 'State Pro',
            'monthly' => (float) ($dbPlans->get('state-pro')->price_ngn ?? 500000),
            'is_trial' => false,
            'is_popular' => true,
            'is_enterprise' => false,
            'description' => 'For a State ready to fund projects.',
            'features' => [
                '50 users',
                'Unlimited communities',
                'Everything in Basic',
                'Prioritisation and equity',
                'Investment plans',
                'PDF/Excel reports and State comparison',
                'Priority support',
            ],
            'cta_label' => 'Start State Pro Trial',
            'cta_url' => route('onboarding.register', ['plan' => 'state-pro']),
        ],
        [
            'slug' => 'federal-enterprise',
            'name' => $dbPlans->get('federal-enterprise')->name ?? 'Federal Enterprise',
            'monthly' => (float) ($dbPlans->get('federal-enterprise')->price_ngn ?? 2500000),
            'is_trial' => false,
            'is_popular' => false,
            'is_enterprise' => true,
            'description' => 'For national planning across all States.',
            'features' => [
                '200 users',
                'All 37 States and FCT',
                'Unlimited communities',
                'Everything in Pro',
                'National prioritisation',
                'Partner API',
                'Dedicated support and SLA',
            ],
            'cta_label' => 'Contact Sales',
            'cta_url' => 'mailto:' . $contactEmail . '?subject=' . rawurlencode('REMP Federal Enterprise Inquiry'),
        ],
    ];

    $faqs = [
        [
            'q' => 'Do I need a card for the trial?',
            'a' => 'No. You can sign up for the 14-day Free Trial with no payment card required and test public reporting, verification, and FRD assessments immediately.',
        ],
        [
            'q' => 'What happens when my trial ends?',
            'a' => 'We send email reminders 7, 3, and 1 day before expiry. Once the trial ends without an upgrade, your workspace enters read-only/paywall mode until you activate a paid plan in Billing — your data is preserved.',
        ],
        [
            'q' => 'Can I change plans later?',
            'a' => 'Yes. State Admins can upgrade or downgrade at any time from the Billing page, and changes take effect immediately upon Paystack confirmation.',
        ],
        [
            'q' => 'Is my State data isolated?',
            'a' => 'Yes. Every State workspace is isolated at the database query level via TenantScope. No State can view another State records.',
        ],
        [
            'q' => 'Do you share reporter phone numbers with partners?',
            'a' => 'No. All Partner API responses and partner pipeline exports are anonymised — reporter names, phone numbers, and emails are stripped.',
        ],
        [
            'q' => 'How do I cancel or request a refund?',
            'a' => 'State Admins can cancel or submit a refund request directly from Billing. Refunds are eligible within 7 days if no assessments or recommendations were generated. See our Refund Policy for details.',
        ],
    ];
@endphp

<x-public-layout
    title="Pricing — REMP v2.0 National Rural Electrification Platform"
    description="Transparent government pricing for Nigerian States, LGAs, and Federal agencies. Start with a 14-day free trial, no card required."
>
    <div x-data="{ billing: 'monthly' }">
        <!-- Hero -->
        <section
            data-subtle-reveal
            class="bg-white py-16 sm:py-20 lg:py-24 opacity-0 translate-y-2 transition-all duration-500 dark:bg-night-950"
        >
            <div class="mx-auto max-w-7xl px-4 text-center sm:px-6 lg:px-8">
                <p class="inline-flex items-center rounded-full bg-power-100 px-3.5 py-1 text-xs font-semibold text-power-800 dark:bg-power-900 dark:text-power-100">
                    Pricing
                </p>
                <h1 class="mx-auto mt-4 max-w-3xl font-display text-4xl font-bold leading-tight text-night-900 dark:text-white sm:text-5xl">
                    One system for every State, priced for government
                </h1>
                <p class="mx-auto mt-4 max-w-2xl text-base text-muted sm:text-lg">
                    Start with a 14-day free trial with no card required and upgrade when your State is ready to fund projects.
                </p>
                <div class="mt-8 flex flex-wrap justify-center gap-4">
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
                        href="mailto:{{ $contactEmail }}"
                        class="inline-flex items-center rounded-button border border-border bg-white px-5 py-3 text-base font-semibold text-ink transition hover:bg-surface focus:outline-none focus:ring-2 focus:ring-power-600 dark:border-night-700 dark:bg-night-800 dark:text-white"
                    >
                        Talk to Our Team
                    </a>
                </div>

                <!-- Billing Toggle -->
                <div class="mt-10 inline-flex items-center rounded-button border border-border bg-surface p-1 dark:border-night-800 dark:bg-night-900" role="group" aria-label="Billing interval">
                    <button
                        type="button"
                        @click="billing = 'monthly'"
                        :aria-pressed="(billing === 'monthly').toString()"
                        :class="billing === 'monthly' ? 'bg-white text-power-800 shadow-sm dark:bg-night-800 dark:text-white' : 'text-muted hover:text-ink dark:hover:text-white'"
                        class="rounded-button px-4 py-2 text-sm font-semibold transition focus:outline-none focus:ring-2 focus:ring-power-600"
                    >
                        Monthly
                    </button>
                    <button
                        type="button"
                        @click="billing = 'yearly'"
                        :aria-pressed="(billing === 'yearly').toString()"
                        :class="billing === 'yearly' ? 'bg-white text-power-800 shadow-sm dark:bg-night-800 dark:text-white' : 'text-muted hover:text-ink dark:hover:text-white'"
                        class="inline-flex items-center gap-2 rounded-button px-4 py-2 text-sm font-semibold transition focus:outline-none focus:ring-2 focus:ring-power-600"
                    >
                        <span>Yearly</span>
                        <span class="rounded-full bg-sun-500 px-2 py-0.5 text-xs font-bold text-night-900">Save 10%</span>
                    </button>
                </div>
            </div>
        </section>

        <!-- 4 Plan Cards -->
        <section class="bg-white pb-16 sm:pb-20 dark:bg-night-950">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-4 items-stretch">
                    @foreach($tierCards as $card)
                        @php
                            $monthly = $card['monthly'];
                            $yearlyTotal = $monthly * 12 * 0.9;
                            $yearlyPerMonth = $yearlyTotal / 12;
                        @endphp
                        <div class="relative flex flex-col justify-between rounded-2xl bg-card p-6 shadow-card transition hover:shadow-md dark:bg-night-900 {{ $card['is_popular'] ? 'border-2 border-power-600' : 'border border-border dark:border-night-800' }}">
                            @if($card['is_popular'])
                                <div class="absolute -top-3.5 left-1/2 -translate-x-1/2">
                                    <span class="rounded-full bg-sun-500 px-3 py-1 text-xs font-bold text-night-900 shadow-sm">
                                        Most Popular
                                    </span>
                                </div>
                            @endif

                            <div class="space-y-4">
                                <div>
                                    <h2 class="font-display text-xl font-bold text-ink dark:text-white">{{ $card['name'] }}</h2>
                                    <p class="mt-1 text-sm text-muted">{{ $card['description'] }}</p>
                                </div>

                                <div class="pt-1">
                                    @if($card['is_trial'])
                                        <p class="font-display text-3xl font-bold text-power-800 dark:text-power-100">&#8358;0</p>
                                        <p class="text-xs text-muted">for 14 days</p>
                                    @else
                                        <div x-show="billing === 'monthly'">
                                            <p class="font-display text-3xl font-bold text-power-800 dark:text-power-100">
                                                {{ \App\Support\Money::formatNaira($monthly) }}
                                            </p>
                                            <p class="text-xs text-muted">/month</p>
                                        </div>
                                        <div x-show="billing === 'yearly'" x-cloak>
                                            <p class="font-display text-3xl font-bold text-power-800 dark:text-power-100">
                                                {{ \App\Support\Money::formatNaira($yearlyPerMonth) }}
                                            </p>
                                            <p class="text-xs text-muted">
                                                /month billed yearly ({{ \App\Support\Money::formatNaira($yearlyTotal) }}/yr)
                                            </p>
                                        </div>
                                    @endif
                                </div>

                                <ul class="space-y-2.5 pt-2 text-sm text-ink dark:text-white">
                                    @foreach($card['features'] as $feature)
                                        <li class="flex items-start gap-2.5">
                                            <svg class="mt-0.5 h-4 w-4 shrink-0 text-power-600 dark:text-power-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                            </svg>
                                            <span>{{ $feature }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>

                            <div class="mt-6 pt-4 border-t border-border dark:border-night-800">
                                <x-button
                                    :href="$card['cta_url']"
                                    :variant="$card['is_popular'] ? 'accent' : ($card['is_enterprise'] ? 'secondary' : 'primary')"
                                    class="w-full"
                                >
                                    {{ $card['cta_label'] }}
                                </x-button>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        <!-- Comparison Table -->
        <section class="bg-white py-16 sm:py-20 dark:bg-night-950">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 space-y-6">
                <div class="space-y-1">
                    <h2 class="font-display text-2xl font-bold text-night-900 dark:text-white">Compare Plan Features</h2>
                    <p class="text-sm text-muted">Side-by-side breakdown across all REMP tiers.</p>
                </div>
                <x-plan-comparison />
            </div>
        </section>

        <!-- FAQ Accordion -->
        <section class="bg-white py-16 sm:py-20 dark:bg-night-950" x-data="{ openIndex: 0 }">
            <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8 space-y-6">
                <h2 class="font-display text-2xl font-bold text-night-900 dark:text-white">Frequently Asked Questions</h2>
                <div class="divide-y divide-border border-t border-b border-border dark:divide-night-800 dark:border-night-800">
                    @foreach($faqs as $idx => $faq)
                        <div class="py-4">
                            <button
                                type="button"
                                @click="openIndex = openIndex === {{ $idx }} ? -1 : {{ $idx }}"
                                :aria-expanded="(openIndex === {{ $idx }}).toString()"
                                class="flex w-full items-center justify-between text-left font-display text-base font-semibold text-ink focus:outline-none focus:ring-2 focus:ring-power-600 dark:text-white"
                            >
                                <span>{{ $faq['q'] }}</span>
                                <svg
                                    class="h-4 w-4 shrink-0 text-power-800 transition-transform duration-200 dark:text-power-100"
                                    :class="openIndex === {{ $idx }} ? 'rotate-180' : ''"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke="currentColor"
                                    stroke-width="2"
                                    aria-hidden="true"
                                >
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                </svg>
                            </button>
                            <div x-show="openIndex === {{ $idx }}" x-cloak class="pt-3 text-sm leading-relaxed text-muted">
                                {{ $faq['a'] }}
                            </div>
                        </div>
                    @endforeach
                </div>
                <p class="text-xs text-muted">
                    Review our <a href="{{ route('refund-policy') }}" class="font-medium text-power-800 underline dark:text-power-100">Refund Policy</a> and <a href="{{ route('terms') }}" class="font-medium text-power-800 underline dark:text-power-100">Terms and Conditions</a>.
                </p>
            </div>
        </section>

        <!-- Solid CTA Banner -->
        <section
            data-subtle-reveal
            class="bg-white pb-20 opacity-0 translate-y-2 transition-all duration-500 dark:bg-night-950"
        >
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="rounded-3xl bg-night-900 px-6 py-14 text-center text-white sm:px-12">
                    <h2 class="font-display text-2xl font-bold sm:text-4xl">Ready to see your State energy needs</h2>
                    <p class="mx-auto mt-3 max-w-xl text-sm text-white">
                        Launch your 14-day Free Trial workspace now or sign in to explore the seeded Kogi pilot demo.
                    </p>
                    <div class="mt-8 flex flex-wrap justify-center gap-4">
                        <a href="{{ route('onboarding.register') }}" class="rounded-button bg-sun-500 px-5 py-3 text-base font-semibold text-night-900 transition hover:bg-sun-400 focus:outline-none focus:ring-2 focus:ring-sun-500">
                            Start Free Trial
                        </a>
                        <a href="{{ route('login') }}" class="rounded-button border border-white bg-night-900 px-5 py-3 text-base font-semibold text-white transition hover:bg-night-800 focus:outline-none focus:ring-2 focus:ring-white">
                            Sign In to Demo
                        </a>
                    </div>
                </div>
            </div>
        </section>
    </div>
</x-public-layout>
