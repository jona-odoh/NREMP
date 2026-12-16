@php
    $contactEmail = config('mail.from.address', 'hello@redss.com.ng');
@endphp

<x-public-layout
    title="Refund Policy — Rural Electrification Decision Support System"
    description="Contract and refund terms for negotiated agreements on the Rural Electrification Decision Support System."
>
    <section class="bg-white py-16 sm:py-20 dark:bg-night-950">
        <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8 space-y-10">
            <div class="space-y-3">
                <h1 class="font-display text-3xl font-bold text-night-900 dark:text-white sm:text-4xl">Refund Policy</h1>
                <p class="text-sm text-muted">Last updated: December 2026</p>
                <p class="text-base text-muted">
                    This policy explains how billing and refunds are handled for negotiated client agreements on the Rural Electrification Decision Support System.
                </p>
            </div>

            <div class="space-y-8 text-sm leading-relaxed text-ink dark:text-white">
                <section id="negotiated" class="space-y-2">
                    <h2 class="font-display text-xl font-bold text-night-900 dark:text-white">Negotiated Client Agreements</h2>
                    <p>
                        Commercial terms are negotiated per client under a separate written agreement with each Federal agency, State government, or development partner. Refunds, if applicable, are governed strictly by the terms of that executed agreement.
                    </p>
                </section>

                <section id="how-to-request" class="space-y-2">
                    <h2 class="font-display text-xl font-bold text-night-900 dark:text-white">How to Submit a Billing or Refund Enquiry</h2>
                    <ul class="list-disc pl-5 space-y-1">
                        <li>Sign in as your workspace administrator, open <strong>Billing &amp; Contract</strong>, and submit the <strong>Request Refund</strong> form.</li>
                        <li>Or contact us via the <a href="{{ route('contact') }}" class="font-medium text-power-800 underline dark:text-power-100">Contact</a> page or email <a href="mailto:{{ $contactEmail }}" class="font-medium text-power-800 underline dark:text-power-100">{{ $contactEmail }}</a> with your organisation name and contract reference.</li>
                    </ul>
                </section>

                <section id="terms-link" class="space-y-2">
                    <h2 class="font-display text-xl font-bold text-night-900 dark:text-white">Related Policies</h2>
                    <p>
                        See also our <a href="{{ route('terms') }}" class="font-medium text-power-800 underline dark:text-power-100">Terms and Conditions</a> and <a href="{{ route('privacy') }}" class="font-medium text-power-800 underline dark:text-power-100">Privacy Policy</a>.
                    </p>
                </section>
            </div>
        </div>
    </section>
</x-public-layout>
