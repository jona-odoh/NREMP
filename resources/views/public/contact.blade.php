@php
    $contactEmail = config('mail.from.address', 'hello@remp.com.ng');
@endphp

<x-public-layout
    title="Contact — REMP v2.0 Support and Government Onboarding"
    description="Contact the REMP team for State workspace onboarding, Federal Enterprise deployments, or Partner API access."
>
    <!-- Hero -->
    <section
        data-subtle-reveal
        class="bg-white py-16 sm:py-20 opacity-0 translate-y-2 transition-all duration-500 dark:bg-night-950"
    >
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 space-y-4">
            <p class="inline-flex items-center rounded-full bg-power-100 px-3.5 py-1 text-xs font-semibold text-power-800 dark:bg-power-900 dark:text-power-100">
                Contact
            </p>
            <h1 class="font-display text-4xl font-bold leading-tight text-night-900 dark:text-white sm:text-5xl">
                Talk to the REMP team
            </h1>
            <p class="max-w-2xl text-base text-muted sm:text-lg">
                Questions about State onboarding, Federal Enterprise deployment, or Partner API access? Send us a message and our team will reply within two business days.
            </p>
        </div>
    </section>

    <!-- Split Form + Contact Details & Image -->
    <section class="bg-white pb-20 dark:bg-night-950">
        <div class="mx-auto grid max-w-7xl grid-cols-1 gap-12 px-4 sm:px-6 lg:grid-cols-12 lg:gap-16 lg:px-8">
            <!-- Contact Form -->
            <div class="lg:col-span-7">
                @if(session('contact_success'))
                    <div role="status" class="mb-6 rounded-2xl border border-power-600 bg-power-50 px-5 py-4 text-sm font-medium text-power-800 dark:bg-power-900 dark:text-power-100">
                        {{ session('contact_success') }}
                    </div>
                @endif

                <form method="POST" action="{{ route('contact.submit') }}" class="space-y-5 rounded-2xl border border-border bg-card p-6 sm:p-8 dark:border-night-800 dark:bg-night-900" novalidate>
                    @csrf

                    <!-- Honeypot field -->
                    <div class="hidden" aria-hidden="true">
                        <label for="website">Website</label>
                        <input id="website" name="website" type="text" tabindex="-1" autocomplete="off">
                    </div>

                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <div>
                            <label for="contact_name" class="mb-1.5 block text-sm font-medium text-ink dark:text-white">Full Name</label>
                            <input
                                id="contact_name"
                                name="name"
                                type="text"
                                value="{{ old('name') }}"
                                required
                                @error('name') aria-invalid="true" aria-describedby="contact_name_error" @enderror
                                class="w-full rounded-button border border-border bg-white px-3.5 py-2.5 text-sm text-ink focus:border-power-600 focus:outline-none focus:ring-2 focus:ring-power-600 dark:border-night-700 dark:bg-night-950 dark:text-white"
                                placeholder="e.g. Amina Ibrahim"
                            >
                            @error('name')
                                <p id="contact_name_error" class="mt-1 text-xs text-danger">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="contact_email" class="mb-1.5 block text-sm font-medium text-ink dark:text-white">Work Email</label>
                            <input
                                id="contact_email"
                                name="email"
                                type="email"
                                value="{{ old('email') }}"
                                required
                                @error('email') aria-invalid="true" aria-describedby="contact_email_error" @enderror
                                class="w-full rounded-button border border-border bg-white px-3.5 py-2.5 text-sm text-ink focus:border-power-600 focus:outline-none focus:ring-2 focus:ring-power-600 dark:border-night-700 dark:bg-night-950 dark:text-white"
                                placeholder="name@agency.gov.ng"
                            >
                            @error('email')
                                <p id="contact_email_error" class="mt-1 text-xs text-danger">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <div>
                            <label for="contact_organisation" class="mb-1.5 block text-sm font-medium text-ink dark:text-white">Organisation / Agency</label>
                            <input
                                id="contact_organisation"
                                name="organisation"
                                type="text"
                                value="{{ old('organisation') }}"
                                required
                                @error('organisation') aria-invalid="true" aria-describedby="contact_organisation_error" @enderror
                                class="w-full rounded-button border border-border bg-white px-3.5 py-2.5 text-sm text-ink focus:border-power-600 focus:outline-none focus:ring-2 focus:ring-power-600 dark:border-night-700 dark:bg-night-950 dark:text-white"
                                placeholder="e.g. Kogi State REA"
                            >
                            @error('organisation')
                                <p id="contact_organisation_error" class="mt-1 text-xs text-danger">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="contact_state" class="mb-1.5 block text-sm font-medium text-ink dark:text-white">State (Optional)</label>
                            <select
                                id="contact_state"
                                name="state"
                                class="w-full rounded-button border border-border bg-white px-3.5 py-2.5 text-sm text-ink focus:border-power-600 focus:outline-none focus:ring-2 focus:ring-power-600 dark:border-night-700 dark:bg-night-950 dark:text-white"
                            >
                                <option value="">Select State / Federal</option>
                                <option value="Federal / National" @selected(old('state') === 'Federal / National')>Federal / National</option>
                                @foreach($states ?? [] as $st)
                                    <option value="{{ $st->name }}" @selected(old('state') === $st->name)>{{ $st->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div>
                        <label for="contact_message" class="mb-1.5 block text-sm font-medium text-ink dark:text-white">Message</label>
                        <textarea
                            id="contact_message"
                            name="message"
                            rows="5"
                            required
                            @error('message') aria-invalid="true" aria-describedby="contact_message_error" @enderror
                            class="w-full rounded-button border border-border bg-white px-3.5 py-2.5 text-sm text-ink focus:border-power-600 focus:outline-none focus:ring-2 focus:ring-power-600 dark:border-night-700 dark:bg-night-950 dark:text-white"
                            placeholder="Tell us about your State workspace, timeline, or integration questions..."
                        >{{ old('message') }}</textarea>
                        @error('message')
                            <p id="contact_message_error" class="mt-1 text-xs text-danger">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="space-y-1">
                        <div class="flex items-start gap-3">
                            <input
                                id="contact_consent"
                                name="consent"
                                type="checkbox"
                                value="1"
                                @checked(old('consent'))
                                required
                                @error('consent') aria-invalid="true" aria-describedby="contact_consent_error" @enderror
                                class="mt-1 h-4 w-4 rounded border-border text-power-800 focus:ring-2 focus:ring-power-600"
                            >
                            <label for="contact_consent" class="text-sm text-ink dark:text-white">
                                I agree to the
                                <a href="{{ route('terms') }}" class="font-medium text-power-800 underline dark:text-power-100">Terms</a>
                                and
                                <a href="{{ route('privacy') }}" class="font-medium text-power-800 underline dark:text-power-100">Privacy Policy</a>.
                            </label>
                        </div>
                        @error('consent')
                            <p id="contact_consent_error" class="text-xs text-danger">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="pt-2">
                        <button
                            type="submit"
                            class="inline-flex items-center gap-2 rounded-button bg-power-800 px-6 py-3 text-sm font-semibold text-white transition hover:bg-power-700 focus:outline-none focus:ring-2 focus:ring-power-600"
                        >
                            <span>Send Message</span>
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                            </svg>
                        </button>
                    </div>
                </form>
            </div>

            <!-- Right Column: Real Contact Info & Licensed Image -->
            <div class="space-y-8 lg:col-span-5">
                <figure x-data="{ failed: false }" class="space-y-2">
                    <img
                        x-show="!failed"
                        x-on:error="failed = true"
                        src="https://images.unsplash.com/photo-1559302504-64aae6ca6b6d?auto=format&fit=crop&w=1200&q=80"
                        alt="Technicians working on a solar power installation"
                        loading="lazy"
                        width="1200"
                        height="900"
                        class="w-full aspect-[4/3] rounded-2xl object-cover"
                    >
                    <div x-show="failed" x-cloak class="rounded-2xl border border-border bg-card p-6 dark:border-night-800 dark:bg-night-900">
                        <p class="font-display text-base font-bold text-night-900 dark:text-white">REMP Onboarding Desk</p>
                        <p class="mt-1 text-sm text-muted">Direct support for State and Federal electrification planning agencies.</p>
                    </div>
                    <figcaption class="text-xs text-muted">Illustrative photo — not a REMP project site</figcaption>
                </figure>

                <div class="space-y-5">
                    <div>
                        <h2 class="font-display text-base font-bold text-night-900 dark:text-white">Email</h2>
                        <p class="mt-1 text-sm text-muted">For State onboarding, billing, privacy requests, and Partner API inquiries:</p>
                        <p class="mt-1">
                            <a href="mailto:{{ $contactEmail }}" class="text-sm font-semibold text-power-800 underline transition hover:text-power-600 dark:text-power-100">
                                {{ $contactEmail }}
                            </a>
                        </p>
                    </div>

                    <div>
                        <h2 class="font-display text-base font-bold text-night-900 dark:text-white">Response Time</h2>
                        <p class="mt-1 text-sm font-medium text-ink dark:text-white">Within 2 business days</p>
                        <p class="mt-1 text-xs text-muted">Office hours: Monday to Friday, 08:00 to 17:00 WAT.</p>
                    </div>

                    <div>
                        <h2 class="font-display text-base font-bold text-night-900 dark:text-white">Self-Serve Trial</h2>
                        <p class="mt-1 text-sm text-muted">Prefer to test immediately? Provision a State trial workspace with no payment card required.</p>
                        <p class="mt-2">
                            <a href="{{ route('onboarding.register') }}" class="text-sm font-semibold text-power-800 underline transition hover:text-power-600 dark:text-power-100">
                                Start Free Trial
                            </a>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>
</x-public-layout>
