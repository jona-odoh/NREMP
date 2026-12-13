@php
    $contactEmail = config('mail.from.address', 'hello@remp.com.ng');
@endphp

<x-public-layout
    title="Privacy Policy — REMP v2.0"
    description="How REMP collects, protects, retains, and anonymises personal data in compliance with the Nigeria Data Protection Act (NDPA)."
>
    <section class="bg-white py-16 sm:py-20 dark:bg-night-950">
        <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8 space-y-10">
            <div class="space-y-3">
                <h1 class="font-display text-3xl font-bold text-night-900 dark:text-white sm:text-4xl">Privacy Policy</h1>
                <p class="text-sm text-muted">Last updated: December 2026</p>
                <p class="text-base text-muted">
                    REMP v2.0 handles community reporting, field verification, and workspace account data under the Nigeria Data Protection Act (NDPA).
                </p>
            </div>

            <div class="space-y-8 text-sm leading-relaxed text-ink dark:text-white">
                <section id="collect" class="space-y-2">
                    <h2 class="font-display text-xl font-bold text-night-900 dark:text-white">Data We Collect</h2>
                    <ul class="list-disc pl-5 space-y-1">
                        <li>Workspace user accounts: full name, work email address, phone number (where provided), role, and consent timestamp.</li>
                        <li>Public reports: reporter name, optional reporter phone number or email, optional Nigeria-bounded GPS coordinates, community electricity details, and consent timestamp.</li>
                        <li>Operational audit logs: activity logs recording verification actions, parameter updates, and subscription events.</li>
                    </ul>
                </section>

                <section id="never-collect" class="space-y-2">
                    <h2 class="font-display text-xl font-bold text-night-900 dark:text-white">Data We Never Collect or Share (What We Never Share)</h2>
                    <ul class="list-disc pl-5 space-y-1">
                        <li>We never ask citizens or workspace admins for National Identification Numbers (NIN), Bank Verification Numbers (BVN), dates of birth, or precise home street addresses.</li>
                        <li>We never expose reporter names, phone numbers, or emails in Partner API responses or Partner Pipeline exports.</li>
                        <li>No third-party trackers in v2.0: REMP loads zero advertising pixels, zero Google Analytics scripts, and zero third-party behavioural trackers.</li>
                    </ul>
                </section>

                <section id="retention" class="space-y-2">
                    <h2 class="font-display text-xl font-bold text-night-900 dark:text-white">Retention</h2>
                    <p>
                        Community electricity planning records and audit logs are retained for <strong>7 years</strong> to support public infrastructure accountability. Personal account details and reporter contact fields are anonymised earlier upon approved deletion request.
                    </p>
                </section>

                <section id="rights" class="space-y-2">
                    <h2 class="font-display text-xl font-bold text-night-900 dark:text-white">Your Rights and Data Deletion</h2>
                    <p>
                        Under the NDPA you have the right to request access, correction, or deletion of your personal data. Authenticated users can submit a <strong>Request Data Deletion</strong> directly from the Billing page, or email <a href="mailto:{{ $contactEmail }}" class="font-medium text-power-800 underline dark:text-power-100">{{ $contactEmail }}</a>. Approved requests anonymise your user profile and strip your personal contact fields from reports while preserving anonymised community planning figures.
                    </p>
                </section>

                <section id="image-licensing" class="space-y-2">
                    <h2 class="font-display text-xl font-bold text-night-900 dark:text-white">Image Licensing</h2>
                    <p>
                        Illustrative photography on public marketing pages is sourced under licence from Unsplash and Pexels and is clearly labelled as illustrative rather than a REMP project site. All REMP dashboard summaries and layouts are original.
                    </p>
                </section>

                <section id="contact" class="space-y-2">
                    <h2 class="font-display text-xl font-bold text-night-900 dark:text-white">Privacy Contact</h2>
                    <p>
                        Questions or data protection requests may be directed to <a href="mailto:{{ $contactEmail }}" class="font-medium text-power-800 underline dark:text-power-100">{{ $contactEmail }}</a>.
                    </p>
                </section>
            </div>
        </div>
    </section>
</x-public-layout>
