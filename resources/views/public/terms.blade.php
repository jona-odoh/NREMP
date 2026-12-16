@php
    $contactEmail = config('mail.from.address', 'hello@redss.com.ng');
@endphp

<x-public-layout
    title="Terms and Conditions — Rural Electrification Decision Support System"
    description="Terms of service governing government and partner use of the Rural Electrification Decision Support System."
>
    <section class="bg-white py-16 sm:py-20 dark:bg-night-950">
        <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8 space-y-10">
            <div class="space-y-3">
                <h1 class="font-display text-3xl font-bold text-night-900 dark:text-white sm:text-4xl">Terms and Conditions</h1>
                <p class="text-sm text-muted">Last updated: December 2026</p>
                <p class="text-base text-muted">
                    These Terms of Service govern access to the Rural Electrification Decision Support System by authorised State agencies, Federal planners, field teams, and development partners.
                </p>
            </div>

            <div class="space-y-8 text-sm leading-relaxed text-ink dark:text-white">
                <section id="acceptance" class="space-y-2">
                    <h2 class="font-display text-xl font-bold text-night-900 dark:text-white">Acceptance and Service Scope</h2>
                    <p>
                        By accessing a workspace in the System, you agree to these terms and our <a href="{{ route('privacy') }}" class="font-medium text-power-800 underline dark:text-power-100">Privacy Policy</a>. Data is collected by authorised field teams and government partners only. We do not accept public reports.
                    </p>
                </section>

                <section id="accounts" class="space-y-2">
                    <h2 class="font-display text-xl font-bold text-night-900 dark:text-white">Accounts and Tenant Isolation</h2>
                    <p>
                        Workspaces operate under a Super Admin, Federal, State, and LGA hierarchy. Each State tenant is isolated at the database query level and is responsible for managing its assigned users and roles.
                    </p>
                </section>

                <section id="contracts" class="space-y-2">
                    <h2 class="font-display text-xl font-bold text-night-900 dark:text-white">Negotiated Agreements and Refunds</h2>
                    <p>
                        Engagement terms and commercial fees are negotiated per client under a separate agreement. Refunds, if applicable, are as per that agreement. Contact us via <a href="{{ route('contact') }}" class="font-medium text-power-800 underline dark:text-power-100">Contact</a> for billing enquiries, or review our <a href="{{ route('refund-policy') }}" class="font-medium text-power-800 underline dark:text-power-100">Refund Policy</a>.
                    </p>
                </section>

                <section id="termination" class="space-y-2">
                    <h2 class="font-display text-xl font-bold text-night-900 dark:text-white">Termination and 30-Day Data Export</h2>
                    <p>
                        Upon termination of a client agreement, your workspace remains accessible in read-only mode for <strong>30 calendar days</strong> so authorised admins can export field records, assessments, and plans in PDF, Excel, or CSV format before archival.
                    </p>
                </section>

                <section id="liability" class="space-y-2">
                    <h2 class="font-display text-xl font-bold text-night-900 dark:text-white">Liability</h2>
                    <p>
                        The System is provided on an <em>as-is</em> basis as a planning support tool. Cost estimates use configurable Naira templates and do not constitute a binding contractor bid or guarantee of project funding.
                    </p>
                </section>

                <section id="governing-law" class="space-y-2">
                    <h2 class="font-display text-xl font-bold text-night-900 dark:text-white">Governing Law and Contact</h2>
                    <p>
                        These terms are governed by the laws of the Federal Republic of Nigeria. For legal or contract inquiries, contact <a href="mailto:{{ $contactEmail }}" class="font-medium text-power-800 underline dark:text-power-100">{{ $contactEmail }}</a>.
                    </p>
                </section>
            </div>
        </div>
    </section>
</x-public-layout>
