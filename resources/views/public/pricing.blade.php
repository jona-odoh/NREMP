@php
    $contactEmail = config('mail.from.address', 'hello@remp.com.ng');
    $dbPlans = $plans->keyBy('slug');

    $planCards = [
        [
            'slug' => 'free-trial',
            'query' => 'trial',
            'name' => $dbPlans->get('free-trial')->name ?? 'Free Trial',
            'monthly' => (float) ($dbPlans->get('free-trial')->price_ngn ?? 0),
            'is_trial' => true,
            'popular' => false,
            'desc' => 'Try REMP with your own State.',
            'cta_label' => 'Start Free Trial',
            'cta_href' => route('onboarding.register', ['plan' => 'trial']),
            'features' => ['5 users', '100 communities', 'Public reporting', 'Verification queue', 'Assessment + FRD', 'No card required'],
        ],
        [
            'slug' => 'state-basic',
            'query' => 'state-basic',
            'name' => $dbPlans->get('state-basic')->name ?? 'State Basic',
            'monthly' => (float) ($dbPlans->get('state-basic')->price_ngn ?? 250000),
            'is_trial' => false,
            'popular' => false,
            'desc' => 'For one State getting started.',
            'cta_label' => 'Start with Trial',
            'cta_href' => route('onboarding.register', ['plan' => 'state-basic']),
            'features' => ['20 users', '5,000 communities', 'Everything in Trial', 'GIS map', 'Recommendations + costing', 'Email support'],
        ],
        [
            'slug' => 'state-pro',
            'query' => 'state-pro',
            'name' => $dbPlans->get('state-pro')->name ?? 'State Pro',
            'monthly' => (float) ($dbPlans->get('state-pro')->price_ngn ?? 500000),
            'is_trial' => false,
            'popular' => true,
            'desc' => 'For a State ready to fund projects.',
            'cta_label' => 'Start with Trial',
            'cta_href' => route('onboarding.register', ['plan' => 'state-pro']),
            'features' => ['50 users', 'Unlimited communities', 'Everything in Basic', 'Prioritisation + equity', 'Investment plans', 'PDF/Excel reports', 'State comparison', 'Priority support'],
        ],
        [
            'slug' => 'federal-enterprise',
            'query' => 'federal-enterprise',
            'name' => $dbPlans->get('federal-enterprise')->name ?? 'Federal Enterprise',
            'monthly' => (float) ($dbPlans->get('federal-enterprise')->price_ngn ?? 2500000),
            'is_trial' => false,
            'popular' => false,
            'desc' => 'For national planning.',
            'cta_label' => 'Contact Sales',
            'cta_href' => 'mailto:'.$contactEmail.'?subject=REMP%20Federal%20Enterprise%20Inquiry',
            'features' => ['200 users', 'All 37 States + FCT', 'Unlimited communities', 'Everything in Pro', 'National prioritisation', 'Partner API', 'Dedicated support & SLA'],
        ],
    ];

    $comparisonRows = [
        ['Users', '5', '20', '50', '200'],
        ['Communities', '100', '5,000', 'Unlimited', 'Unlimited'],
        ['States', '1', '1', '1', '37 (All + FCT)'],
        ['Public Reporting', 'Yes', 'Yes', 'Yes', 'Yes'],
        ['Verification Queue', 'Yes', 'Yes', 'Yes', 'Yes'],
        ['GIS Map', 'No', 'Yes', 'Yes', 'Yes'],
        ['Assessment & FRD', 'Yes', 'Yes', 'Yes', 'Yes'],
        ['Recommendations & Costing', 'No', 'Yes', 'Yes', 'Yes'],
        ['Prioritisation & Equity', 'No', 'No', 'Yes', 'Yes'],
        ['Investment Plans', 'No', 'No', 'Yes', 'Yes'],
        ['PDF & Excel Reports', 'No', 'No', 'Yes', 'Yes'],
        ['State Comparison', 'No', 'No', 'Yes', 'Yes'],
        ['Partner API', 'No', 'No', 'No', 'Yes'],
        ['Support', 'Self-serve', 'Email', 'Priority', 'Dedicated + SLA'],
    ];

    $faqs = [
        ['q' => 'Do I need a card for the trial?', 'a' => 'No. Every new workspace starts with a 14-day Free Trial with no credit or debit card required.'],
        ['q' => 'What happens when my trial ends?', 'a' => 'We send email reminders at 7, 3, and 1 day before expiry. After expiry, the workspace switches to the billing paywall until you upgrade via Paystack.'],
        ['q' => 'Can I change plans later?', 'a' => 'Yes. State and Federal Admins can upgrade or downgrade plans at any time from the Billing page.'],
        ['q' => 'Is my State\'s data isolated?', 'a' => 'Yes. Every tenant query is strictly isolated at the database row level using Laravel TenantScope and Spatie Permission Teams.'],
        ['q' => 'Do you share reporter phone numbers with partners?', 'a' => 'Never. Partner Pipeline exports and Partner API endpoints are strictly anonymised — reporter names, phones, and emails are excluded and coordinates are rounded.'],
        ['q' => 'How do I cancel?', 'a' => 'You can cancel your subscription directly from the Billing page or request cancellation through the Super Admin team.'],
    ];
@endphp

<x-public-layout
    title="Pricing — REMP v2.0 Rural Electrification Planning Platform"
    description="Transparent government-ready pricing for Nigeria's rural electrification planning platform. Start with a 14-day free trial."
>
    <div x-data="{ billing: 'monthly' }">
        <!-- 1. Hero -->
        <section class="relative overflow-hidden bg-night-900 text-white">
            <div class="pointer-events-none absolute inset-0 bg-gradient-to-br from-night-950 via-night-900 to-sun-600/20"></div>
            <div class="relative mx-auto max-w-5xl px-4 py-16 text-center sm:px-6 lg:px-8 lg:py-20">
                <x-badge variant="sun" class="mb-4">Pricing</x-badge>
                <h1 class="font-display text-3xl font-bold tracking-tight text-white sm:text-5xl">
                    One system. Every State. Priced for government.
                </h1>
                <p class="mx-auto mt-4 max-w-2xl text-base text-white/80 sm:text-lg">
                    Start with a 14-day free trial. No card required. Upgrade when you're ready to fund projects.
                </p>
                <div class="mt-8 flex flex-wrap items-center justify-center gap-4">
                    <x-button variant="accent" size="lg" :href="route('onboarding.register', ['plan' => 'trial'])">Start Free Trial</x-button>
                    <x-button variant="secondary" size="lg" :href="'mailto:' . $contactEmail">Talk to us</x-button>
                </div>

                <!-- 2. Billing Toggle -->
                <div class="mt-10 inline-flex items-center gap-2 rounded-card border border-night-700 bg-night-800/80 p-1.5 text-xs font-semibold">
                    <button type="button"
                            @click="billing = 'monthly'"
                            :class="billing === 'monthly' ? 'bg-sun-500 text-night-900' : 'text-white/80 hover:text-white'"
                            class="rounded-button px-4 py-2 transition-colors">
                        Monthly
                    </button>
                    <button type="button"
                            @click="billing = 'yearly'"
                            :class="billing === 'yearly' ? 'bg-sun-500 text-night-900' : 'text-white/80 hover:text-white'"
                            class="inline-flex items-center gap-2 rounded-button px-4 py-2 transition-colors">
                        <span>Yearly</span>
                        <span class="rounded bg-power-800 px-1.5 py-0.5 text-[10px] text-white">Save 10%</span>
                    </button>
                </div>
            </div>
        </section>

        <!-- 3. 4 Plan Cards -->
        <section class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-4 items-stretch">
                @foreach($planCards as $card)
                    @php
                        $monthlyVal = $card['monthly'];
                        $yearlyTotal = round($monthlyVal * 12 * 0.9);
                        $yearlyMonthlyEq = round($yearlyTotal / 12);
                    @endphp
                    <div class="flex flex-col justify-between rounded-card bg-card p-6 shadow-card dark:bg-night-900 {{ $card['popular'] ? 'border-2 border-power-600 lg:-my-2 lg:py-8' : 'border border-border dark:border-night-800' }}">
                        <div>
                            <div class="flex items-center justify-between gap-2">
                                <h2 class="font-display text-lg font-bold text-ink dark:text-white">{{ $card['name'] }}</h2>
                                @if($card['popular'])
                                    <span class="rounded-full bg-sun-500 px-2.5 py-0.5 text-[11px] font-bold text-night-900">Most Popular</span>
                                @endif
                            </div>
                            <p class="mt-1.5 text-xs text-muted">{{ $card['desc'] }}</p>

                            <div class="mt-5">
                                @if($card['is_trial'])
                                    <p class="font-display text-3xl font-bold text-ink dark:text-white">&#8358;0</p>
                                    <p class="text-xs text-muted">for 14 days</p>
                                @else
                                    <p x-show="billing === 'monthly'" class="font-display text-3xl font-bold text-ink dark:text-white">
                                        &#8358;{{ number_format($monthlyVal, 0) }}
                                    </p>
                                    <p x-show="billing === 'yearly'" style="display: none;" class="font-display text-3xl font-bold text-ink dark:text-white">
                                        &#8358;{{ number_format($yearlyMonthlyEq, 0) }}
                                    </p>
                                    <p x-show="billing === 'monthly'" class="text-xs text-muted">/month</p>
                                    <p x-show="billing === 'yearly'" style="display: none;" class="text-xs text-muted">
                                        /month billed yearly (&#8358;{{ number_format($yearlyTotal, 0) }}/yr)
                                    </p>
                                @endif
                            </div>

                            <ul class="mt-6 space-y-2.5 text-xs text-ink dark:text-white/90">
                                @foreach($card['features'] as $feat)
                                    <li class="flex items-start gap-2">
                                        <svg class="mt-0.5 h-4 w-4 shrink-0 text-power-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                        </svg>
                                        <span>{{ $feat }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>

                        <div class="mt-8">
                            <x-button :variant="$card['popular'] ? 'accent' : 'primary'" class="w-full" :href="$card['cta_href']">
                                {{ $card['cta_label'] }}
                            </x-button>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        <!-- 4. Feature Comparison Table -->
        <section class="mx-auto max-w-7xl px-4 pb-16 sm:px-6 lg:px-8">
            <x-page-header title="Compare All Features" subtitle="Side-by-side breakdown across every REMP subscription tier." />
            <x-card class="overflow-hidden p-0">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-border text-sm">
                        <thead class="bg-power-50 text-left text-xs font-semibold uppercase tracking-wider text-power-800 dark:bg-night-800 dark:text-power-100">
                            <tr>
                                <th class="sticky left-0 bg-power-50 px-4 py-3 dark:bg-night-800">Feature</th>
                                <th class="px-4 py-3 text-center">Free Trial</th>
                                <th class="px-4 py-3 text-center">State Basic</th>
                                <th class="px-4 py-3 text-center">State Pro</th>
                                <th class="px-4 py-3 text-center">Federal Enterprise</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border bg-card dark:bg-night-900">
                            @foreach($comparisonRows as $row)
                                <tr>
                                    <td class="sticky left-0 bg-card px-4 py-3 font-medium text-ink dark:bg-night-900 dark:text-white">{{ $row[0] }}</td>
                                    @foreach(array_slice($row, 1) as $cell)
                                        <td class="px-4 py-3 text-center text-xs">
                                            @if($cell === 'Yes')
                                                <svg class="mx-auto h-4 w-4 text-power-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                                </svg>
                                            @elseif($cell === 'No')
                                                <span class="text-muted">&mdash;</span>
                                            @else
                                                <span class="font-display font-semibold text-ink dark:text-white">{{ $cell }}</span>
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-card>
        </section>

        <!-- 5. FAQ Accordion -->
        <section id="faq" class="mx-auto max-w-4xl px-4 pb-16 sm:px-6 lg:px-8">
            <x-page-header title="Frequently Asked Questions" subtitle="Clear answers on billing, data isolation, and privacy." />
            <div x-data="{ openIdx: 0 }" class="space-y-3">
                @foreach($faqs as $idx => $faq)
                    <div class="rounded-card border border-border bg-card dark:border-night-800 dark:bg-night-900">
                        <button type="button"
                                @click="openIdx = openIdx === {{ $idx }} ? null : {{ $idx }}"
                                class="flex w-full items-center justify-between px-5 py-4 text-left font-display text-sm font-semibold text-ink dark:text-white">
                            <span>{{ $faq['q'] }}</span>
                            <span class="text-muted" x-text="openIdx === {{ $idx }} ? '−' : '+'"></span>
                        </button>
                        <div x-show="openIdx === {{ $idx }}" x-transition class="border-t border-border px-5 py-3.5 text-sm text-muted dark:border-night-800">
                            {{ $faq['a'] }}
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        <!-- 6. CTA Banner -->
        <section class="mx-auto max-w-7xl px-4 pb-20 sm:px-6 lg:px-8">
            <div class="rounded-card bg-night-900 px-6 py-12 text-center text-white sm:px-12">
                <h2 class="font-display text-2xl font-bold sm:text-3xl">Ready to see your State's energy needs?</h2>
                <p class="mx-auto mt-2 max-w-xl text-sm text-white/80">Launch an isolated State workspace in minutes or sign in to explore the Kogi pilot demo.</p>
                <div class="mt-6 flex flex-wrap items-center justify-center gap-4">
                    <x-button variant="accent" size="lg" :href="route('onboarding.register', ['plan' => 'trial'])">Start Free Trial</x-button>
                    <x-button variant="secondary" size="lg" :href="route('login')">View Demo</x-button>
                </div>
            </div>
        </section>
    </div>
</x-public-layout>
