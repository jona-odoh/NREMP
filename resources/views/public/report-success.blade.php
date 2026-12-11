<x-public-layout title="Report Submitted — REMP v2.0">
    <section class="mx-auto max-w-2xl px-4 py-14 sm:px-6 lg:px-8">
        <x-card class="text-center">
            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-power-100 text-power-800 dark:bg-power-900/50 dark:text-power-100">
                <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                </svg>
            </div>

            <h1 class="mt-5 font-display text-2xl font-bold text-ink dark:text-white sm:text-3xl">
                Community Power Report Received
            </h1>
            <p class="mt-2 text-sm text-muted">
                Save your tracking code below to check verification and planning status at any time.
            </p>

            @if(session('duplicate_notice'))
                <div class="mt-5 rounded-card border border-sun-500/40 bg-sun-50 px-4 py-3 text-left text-sm font-medium text-earth-700 dark:bg-sun-600/20 dark:text-sun-400">
                    {{ session('duplicate_notice') }}
                </div>
            @endif

            @php
                $shareText = rawurlencode("REMP Rural Electrification Report submitted. Tracking Code: {$trackingCode}. Track at: " . $trackUrl);
            @endphp

            <div class="mt-6 rounded-card border border-border bg-surface p-6 dark:border-night-700 dark:bg-night-800"
                 x-data="{
                     copied: false,
                     copyCode() {
                         if (navigator.clipboard) {
                             navigator.clipboard.writeText('{{ $trackingCode }}');
                             this.copied = true;
                             setTimeout(() => this.copied = false, 2500);
                         }
                     }
                 }">
                <p class="text-xs font-semibold uppercase tracking-wider text-muted">Official Tracking Code</p>
                <p class="mt-2 font-display text-3xl font-extrabold tracking-wide text-power-800 dark:text-sun-400 sm:text-4xl">
                    {{ $trackingCode }}
                </p>

                <div class="mt-5 flex flex-wrap items-center justify-center gap-3">
                    <button type="button"
                            @click="copyCode()"
                            class="inline-flex items-center justify-center rounded-button bg-power-800 px-4 py-2 text-xs font-semibold text-white hover:bg-power-700 transition-colors">
                        <span x-show="!copied">Copy Tracking Code</span>
                        <span x-show="copied" style="display: none;">Copied to Clipboard</span>
                    </button>

                    <a href="https://wa.me/?text={{ $shareText }}"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="inline-flex items-center justify-center rounded-button border border-border bg-card px-4 py-2 text-xs font-semibold text-ink hover:bg-surface dark:border-night-700 dark:bg-night-900 dark:text-white transition-colors">
                        Share via WhatsApp
                    </a>

                    <a href="sms:?body={{ $shareText }}"
                       class="inline-flex items-center justify-center rounded-button border border-border bg-card px-4 py-2 text-xs font-semibold text-ink hover:bg-surface dark:border-night-700 dark:bg-night-900 dark:text-white transition-colors">
                        Share via SMS
                    </a>
                </div>
            </div>

            <div class="mt-8 flex flex-wrap items-center justify-center gap-3">
                <x-button variant="accent" :href="$trackUrl">
                    Track Report Status
                </x-button>
                <x-button variant="secondary" :href="$reportUrl">
                    Report Another Community
                </x-button>
            </div>
        </x-card>
    </section>
</x-public-layout>
