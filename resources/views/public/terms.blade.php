@php
    $contactEmail = config('mail.from.address', 'hello@remp.com.ng');
    $sections = [
        ['id' => 'acceptance', 'title' => '1. Acceptance of Terms', 'body' => 'By accessing or using the National Rural Electrification Needs Assessment and Planning Platform (REMP v2.0), you agree to be bound by these Terms of Service and applicable laws of the Federal Republic of Nigeria.'],
        ['id' => 'service', 'title' => '2. The Service', 'body' => 'REMP provides multi-tenant digital tools for public power-need reporting, field verification, GIS mapping, energy demand calculation, technical recommendation, CAPEX estimation, investment prioritisation, and anonymised partner data exports.'],
        ['id' => 'accounts', 'title' => '3. Accounts & Tenants', 'body' => 'REMP operates under a strict SaaS hierarchy: Platform Super Admin > Federal Tenant > State Tenant > LGA and User roles. Each tenant workspace is row-level isolated. Tenant Administrators are responsible for managing user roles and keeping credentials secure.'],
        ['id' => 'subscriptions', 'title' => '4. Subscriptions & Payments', 'body' => 'New workspaces begin with a 14-day Free Trial. Paid plans are billed via Paystack in Nigerian Naira (NGN) on a monthly or yearly cycle with automatic renewal unless cancelled. Refunds are available within 7 days of initial paid activation if no production reports or exports have been generated.'],
        ['id' => 'acceptable-use', 'title' => '5. Acceptable Use', 'body' => 'Users must not submit fabricated community reports, include unnecessary personal data in open text fields, attempt to bypass TenantScope isolation, or scrape the Partner API beyond published rate limits (60 requests per minute).'],
        ['id' => 'privacy', 'title' => '6. Data & Privacy', 'body' => 'Personal contact details submitted by community reporters are strictly protected and never exposed in Partner Pipeline exports or the Partner API. See our full Privacy Policy for details.'],
        ['id' => 'ip', 'title' => '7. Intellectual Property', 'body' => 'Each State and Federal tenant retains full ownership of its community, verification, and planning datasets. The REMP software platform, calculation engine, and design system remain the intellectual property of the REMP platform operators.'],
        ['id' => 'availability', 'title' => '8. Availability & Support', 'body' => 'We target high availability with automated daily backups at 02:00 WAT. Support tiers vary by plan from email support (State Basic) to dedicated SLA support (Federal Enterprise).'],
        ['id' => 'liability', 'title' => '9. Limitation of Liability', 'body' => 'REMP is provided on an "as-is" engineering decision-support basis. Cost estimates and recommendations are planning models and do not constitute binding EPC quotes or guarantees of project funding.'],
        ['id' => 'termination', 'title' => '10. Suspension & Termination', 'body' => 'Workspaces may be suspended for non-payment or terms violations. Upon termination, tenants may request a full export of their workspace data within 30 days.'],
        ['id' => 'changes', 'title' => '11. Changes to Terms', 'body' => 'We may update these Terms from time to time. Material changes will be communicated via in-app notifications and email to Tenant Administrators at least 14 days in advance.'],
        ['id' => 'contact', 'title' => '12. Contact', 'body' => "Questions regarding these Terms should be directed to {$contactEmail}."],
    ];
@endphp

<x-public-layout
    title="Terms of Service — REMP v2.0"
    description="Terms of Service governing access, multi-tenant subscriptions, and acceptable use of REMP v2.0."
>
    <section class="mx-auto max-w-6xl px-4 py-14 sm:px-6 lg:px-8">
        <div class="mb-8">
            <x-badge variant="power">Legal &middot; Updated 2026</x-badge>
            <h1 class="mt-3 font-display text-3xl font-bold text-ink dark:text-white">Terms of Service</h1>
            <p class="mt-2 text-sm text-muted">Governing use of the REMP v2.0 National Rural Electrification Platform.</p>
        </div>

        <div class="grid grid-cols-1 gap-8 lg:grid-cols-12">
            <aside class="lg:col-span-3">
                <div class="sticky top-24 rounded-card border border-border bg-card p-4 text-xs dark:border-night-800 dark:bg-night-900">
                    <p class="mb-2 font-display font-semibold uppercase tracking-wider text-muted">Contents</p>
                    <ul class="space-y-1.5">
                        @foreach($sections as $s)
                            <li><a href="#{{ $s['id'] }}" class="text-muted hover:text-power-700 dark:hover:text-power-100">{{ $s['title'] }}</a></li>
                        @endforeach
                    </ul>
                </div>
            </aside>

            <div class="lg:col-span-9 space-y-5">
                @foreach($sections as $s)
                    <x-card id="{{ $s['id'] }}" class="scroll-mt-24 space-y-2">
                        <h2 class="font-display text-lg font-semibold text-ink dark:text-white">{{ $s['title'] }}</h2>
                        <p class="text-sm leading-relaxed text-muted">{{ $s['body'] }}</p>
                        @if($s['id'] === 'privacy')
                            <p class="text-xs"><a href="{{ route('privacy') }}" class="font-medium text-power-700 underline">Read the full Privacy Policy</a></p>
                        @endif
                    </x-card>
                @endforeach
            </div>
        </div>
    </section>
</x-public-layout>
