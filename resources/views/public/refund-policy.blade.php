@php
    $contactEmail = config('mail.from.address', 'hello@remp.com.ng');
@endphp

<x-public-layout
    title="Refund Policy — REMP v2.0"
    description="Refund eligibility, 7-day no-use rule, and Paystack processing timelines for REMP v2.0 subscriptions."
>
    <section class="bg-white py-16 sm:py-20 dark:bg-night-950">
        <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8 space-y-10">
            <div class="space-y-3">
                <h1 class="font-display text-3xl font-bold text-night-900 dark:text-white sm:text-4xl">Refund Policy</h1>
                <p class="text-sm text-muted">Last updated: December 2026</p>
                <p class="text-base text-muted">
                    This policy explains when paid REMP v2.0 subscriptions are eligible for a refund and how refunds are processed via Paystack.
                </p>
            </div>

            <div class="space-y-8 text-sm leading-relaxed text-ink dark:text-white">
                <section id="eligibility" class="space-y-2">
                    <h2 class="font-display text-xl font-bold text-night-900 dark:text-white">7-Day Refund Eligibility</h2>
                    <p>
                        A full refund is available within <strong>7 calendar days</strong> of an initial paid subscription payment if the workspace has recorded <em>no operational use</em> — specifically, zero energy assessments calculated and zero recommendations generated under the paid subscription.
                    </p>
                </section>

                <section id="non-refundable" class="space-y-2">
                    <h2 class="font-display text-xl font-bold text-night-900 dark:text-white">When Refunds Do Not Apply</h2>
                    <p>
                        Refunds are not available after 7 calendar days from the payment date, or once assessments, recommendations, or investment plans have been generated in the paid workspace. You may cancel future renewals at any time from the Billing page.
                    </p>
                </section>

                <section id="how-to-request" class="space-y-2">
                    <h2 class="font-display text-xl font-bold text-night-900 dark:text-white">How to Request a Refund</h2>
                    <ul class="list-disc pl-5 space-y-1">
                        <li>Sign in as your workspace State Admin, open <strong>Billing</strong>, and use the <strong>Request Refund</strong> form.</li>
                        <li>Alternatively, email <a href="mailto:{{ $contactEmail }}" class="font-medium text-power-800 underline dark:text-power-100">{{ $contactEmail }}</a> with your workspace slug and Paystack payment reference.</li>
                        <li>Every refund request is logged for Super Admin review.</li>
                    </ul>
                </section>

                <section id="processing" class="space-y-2">
                    <h2 class="font-display text-xl font-bold text-night-900 dark:text-white">Processing Timeline</h2>
                    <p>
                        Approved refunds are returned to the original payment method via Paystack within <strong>7 to 14 business days</strong>. See also our <a href="{{ route('terms') }}" class="font-medium text-power-800 underline dark:text-power-100">Terms and Conditions</a> and <a href="{{ route('privacy') }}" class="font-medium text-power-800 underline dark:text-power-100">Privacy Policy</a>.
                    </p>
                </section>
            </div>
        </div>
    </section>
</x-public-layout>
