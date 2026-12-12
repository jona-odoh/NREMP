@php
    $contactEmail = config('mail.from.address', 'hello@remp.com.ng');
    $sections = [
        ['id' => 'collect', 'title' => '1. Information We Collect', 'body' => 'We collect tenant administration records, optional public reporter details (name, phone, or email ONLY when voluntarily provided by the reporter for tracking updates), field verification records, and security audit logs.'],
        ['id' => 'never-share', 'title' => '2. What We Never Share', 'body' => 'Reporter names, phone numbers, email addresses, IP addresses, and verifier identities are NEVER included in Partner Pipeline spreadsheets or Partner API responses. External partner feeds are strictly anonymised with coordinates rounded to 2 decimal places.'],
        ['id' => 'cookies', 'title' => '3. Cookies & Local Storage', 'body' => 'We use essential session, authentication, and CSRF cookies plus local storage for dark mode preference and offline field-collection drafts. We do not use advertising cookies.'],
        ['id' => 'retention', 'title' => '4. Data Retention', 'body' => 'Verified needs assessment and audit records are retained for 7 years to support public infrastructure auditing, or earlier upon verified written request from the owning State or Federal Tenant Administrator.'],
        ['id' => 'location', 'title' => '5. Data Location', 'body' => 'Workspace data is hosted in accordance with Nigerian data governance requirements (NDPA) and backed up daily with encrypted archive retention.'],
        ['id' => 'rights', 'title' => '6. Your Rights', 'body' => 'Reporters and users may request access, correction, or deletion of personal contact fields through their State Administrator or the Platform Super Admin.'],
        ['id' => 'security', 'title' => '7. Security Controls', 'body' => 'REMP enforces row-level tenant isolation (TenantScope), role-based access control, signed expiring download URLs, rate limiting, and full activity logging.'],
        ['id' => 'contact', 'title' => '8. Data Protection Officer (DPO)', 'body' => "For privacy inquiries or data subject requests, contact our DPO at {$contactEmail}."],
    ];
@endphp

<x-public-layout
    title="Privacy Policy — REMP v2.0"
    description="How REMP collects, protects, and anonymises rural electrification reporting and planning data."
>
    <section class="mx-auto max-w-6xl px-4 py-14 sm:px-6 lg:px-8">
        <div class="mb-8">
            <x-badge variant="power">Privacy &middot; NDPA Aligned</x-badge>
            <h1 class="mt-3 font-display text-3xl font-bold text-ink dark:text-white">Privacy Policy</h1>
            <p class="mt-2 text-sm text-muted">How we safeguard citizen reports and multi-tenant government planning data.</p>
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
                        @if($s['id'] === 'cookies')
                            <p class="text-xs"><a href="{{ route('cookies') }}" class="font-medium text-power-700 underline">View Cookie Policy</a></p>
                        @endif
                    </x-card>
                @endforeach
            </div>
        </div>
    </section>
</x-public-layout>
