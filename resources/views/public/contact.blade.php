@php
    $contactEmail = config('mail.from.address', 'hello@remp.com.ng');
@endphp

<x-public-layout
    title="Contact — REMP v2.0 Rural Electrification Platform"
    description="Contact the REMP deployment and support team for State onboarding, Federal Enterprise inquiries, or Partner API access."
>
    <section class="bg-white py-16 sm:py-20 lg:py-24 dark:bg-night-950">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="max-w-2xl">
                <span class="inline-flex items-center rounded-full bg-power-100 px-3.5 py-1 text-xs font-semibold text-power-800 dark:bg-power-900 dark:text-power-100">
                    Contact
                </span>
                <h1 class="mt-4 font-display text-4xl font-bold tracking-tight text-night-900 dark:text-white sm:text-5xl">
                    Talk to the REMP team.
                </h1>
                <p class="mt-4 text-base text-muted sm:text-lg">
                    Have questions about State onboarding, Federal Enterprise deployment, or Partner API access? Send us a message.
                </p>
            </div>

            <div class="mt-12 grid grid-cols-1 gap-12 lg:grid-cols-2 lg:gap-16 items-start">
                <!-- Left: Contact Form -->
                <x-card class="rounded-2xl p-6 sm:p-8">
                    @if(session('contact_success'))
                        <div class="mb-6 rounded-button border border-power-500/30 bg-power-50 px-4 py-3 text-sm font-medium text-power-800">
                            {{ session('contact_success') }}
                        </div>
                    @endif

                    <form method="POST" action="{{ route('contact.submit') }}" class="space-y-4">
                        @csrf
                        <!-- Honeypot anti-spam field -->
                        <div class="hidden" aria-hidden="true">
                            <label for="website">Website</label>
                            <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label for="name" class="mb-1 block text-sm font-medium text-night-900 dark:text-white">Full Name *</label>
                                <x-input id="name" name="name" type="text" :value="old('name')" required />
                                @error('name') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="email" class="mb-1 block text-sm font-medium text-night-900 dark:text-white">Work Email *</label>
                                <x-input id="email" name="email" type="email" :value="old('email')" required />
                                @error('email') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label for="organisation" class="mb-1 block text-sm font-medium text-night-900 dark:text-white">Organisation *</label>
                                <x-input id="organisation" name="organisation" type="text" :value="old('organisation')" placeholder="e.g. Kogi State REA" required />
                                @error('organisation') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="state" class="mb-1 block text-sm font-medium text-night-900 dark:text-white">State (Optional)</label>
                                <x-select id="state" name="state">
                                    <option value="">Select State / Federal...</option>
                                    <option value="Federal" @selected(old('state') === 'Federal')>Federal / National</option>
                                    @foreach($states as $st)
                                        <option value="{{ $st->name }}" @selected(old('state') === $st->name)>{{ $st->name }}</option>
                                    @endforeach
                                </x-select>
                            </div>
                        </div>

                        <div>
                            <label for="message" class="mb-1 block text-sm font-medium text-night-900 dark:text-white">Message *</label>
                            <x-textarea id="message" name="message" rows="5" placeholder="Tell us about your State, LGA count, or integration requirements..." required>{{ old('message') }}</x-textarea>
                            @error('message') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                        </div>

                        <x-button type="submit" variant="primary" class="w-full">Send Message</x-button>
                    </form>
                </x-card>

                <!-- Right: Contact Info Cards -->
                <div class="space-y-6">
                    <x-card class="rounded-2xl space-y-2">
                        <p class="text-xs font-semibold uppercase tracking-wider text-power-700">Direct Email</p>
                        <p class="font-display text-lg font-bold text-night-900 dark:text-white">
                            <a href="mailto:{{ $contactEmail }}" class="hover:underline">{{ $contactEmail }}</a>
                        </p>
                        <p class="text-xs text-muted">For State onboarding, Enterprise SLAs, and data governance requests.</p>
                    </x-card>

                    <x-card class="rounded-2xl space-y-2">
                        <p class="text-xs font-semibold uppercase tracking-wider text-power-700">Response Time &amp; Hours</p>
                        <p class="font-display text-lg font-bold text-night-900 dark:text-white">Within 2 business days</p>
                        <p class="text-xs text-muted">Office hours: Monday – Friday, 08:00 – 17:00 WAT (Africa/Lagos).</p>
                    </x-card>

                    <x-card class="rounded-2xl space-y-2">
                        <p class="text-xs font-semibold uppercase tracking-wider text-power-700">Need Immediate Answers?</p>
                        <p class="text-sm text-muted">Review plan tiers, data isolation guarantees, and Partner API scopes right away.</p>
                        <div class="flex flex-wrap gap-3 pt-2 text-xs font-semibold">
                            <a href="{{ route('pricing') }}#faq" class="text-power-800 hover:underline dark:text-power-100">Pricing &amp; FAQs &rarr;</a>
                            <a href="{{ route('api-docs') }}" class="text-power-800 hover:underline dark:text-power-100">Partner API Docs &rarr;</a>
                        </div>
                    </x-card>
                </div>
            </div>
        </div>
    </section>
</x-public-layout>
