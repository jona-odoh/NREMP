@php
    $contactEmail = config('mail.from.address', 'hello@remp.com.ng');
@endphp

<x-public-layout
    title="Terms and Conditions — REMP v2.0"
    description="Terms of service governing government, partner, and public use of REMP v2.0."
>
    <section class="bg-white py-16 sm:py-20 dark:bg-night-950">
        <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8 space-y-10">
            <div class="space-y-3">
                <h1 class="font-display text-3xl font-bold text-night-900 dark:text-white sm:text-4xl">Terms and Conditions</h1>
                <p class="text-sm text-muted">Last updated: December 2026</p>
                <p class="text-base text-muted">
                    These Terms of Service govern access to {{ config('app.name', 'REMP') }} (REMP v2.0) by public reporters, State agencies, Federal planners, and development partners.
                </p>
            </div>

            <div class="space-y-8 text-sm leading-relaxed text-ink dark:text-white">
                <section id="acceptance" class="space-y-2">
                    <h2 class="font-display text-xl font-bold text-night-900 dark:text-white">Acceptance and Service Scope</h2>
                    <p>
                        By registering a workspace or submitting a community report, you agree to these terms and our <a href="{{ route('privacy') }}" class="font-medium text-power-800 underline dark:text-power-100">Privacy Policy</a>. REMP provides rural electrification needs intake, verification, engineering demand assessment, costing, and investment planning tools.
                    </p>
                </section>

                <section id="accounts" class="space-y-2">
                    <h2 class="font-display text-xl font-bold text-night-900 dark:text-white">Accounts and Tenant Isolation</h2>
                    <p>
                        Workspaces operate under a Super Admin, Federal, State, and LGA hierarchy. Each State tenant is isolated at the database query level and is responsible for managing its assigned users and roles.
                    </p>
                </section>

                <section id="refunds" class="space-y-2">
                    <h2 class="font-display text-xl font-bold text-night-900 dark:text-white">Subscriptions, Payments, and Refunds</h2>
                    <p>
                        New workspaces receive a 14-day Free Trial with no payment card required. Paid subscriptions are billed in Nigerian Naira (&#8358;) via Paystack. Full refunds are available within 7 calendar days if no assessments or recommendations have been generated. See our full <a href="{{ route('refund-policy') }}" class="font-medium text-power-800 underline dark:text-power-100">Refund Policy</a>.
                    </p>
                </section>

                <section id="termination" class="space-y-2">
                    <h2 class="font-display text-xl font-bold text-night-900 dark:text-white">Termination and 30-Day Data Export</h2>
                    <p>
                        You may cancel your subscription at any time from Billing. Upon cancellation or suspension for non-payment, your workspace remains accessible in read-only mode for <strong>30 calendar days</strong> so authorised admins can export reports, assessments, and plans in PDF, Excel, or CSV format before archival.
                    </p>
                </section>

                <section id="liability" class="space-y-2">
                    <h2 class="font-display text-xl font-bold text-night-900 dark:text-white">Liability</h2>
                    <p>
                        REMP is provided on an <em>as-is</em> basis as a planning support tool. Cost estimates use configurable Naira templates and do not constitute a binding contractor bid or guarantee of project funding.
                    </p>
                </section>

                <section id="governing-law" class="space-y-2">
                    <h2 class="font-display text-xl font-bold text-night-900 dark:text-white">Governing Law and Contact</h2>
                    <p>
                        These terms are governed by the laws of the Federal Republic of Nigeria. For legal or billing inquiries, contact <a href="mailto:{{ $contactEmail }}" class="font-medium text-power-800 underline dark:text-power-100">{{ $contactEmail }}</a>.
                    </p>
                </section>
            </div>
        </div>
    </section>
</x-public-layout>
