<x-public-layout :title="$tenant->name . ' — Rural Electrification Decision Support System'">
    <section class="bg-white py-16 dark:bg-night-950">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 space-y-6">
            <p class="inline-flex items-center rounded-full bg-power-100 px-3.5 py-1 text-xs font-semibold text-power-800 dark:bg-power-900 dark:text-power-100">
                {{ $tenant->state?->name ?? 'State' }} Workspace
            </p>
            <h1 class="font-display text-3xl font-bold text-night-900 dark:text-white sm:text-4xl">
                {{ $tenant->name }}
            </h1>
            <p class="max-w-2xl text-base text-muted">
                Official state planning workspace on the Rural Electrification Decision Support System. Data is collected and verified by authorised field teams and government officers.
            </p>
            <div class="flex flex-wrap gap-3">
                @auth
                    <x-button variant="primary" :href="route('tenant.path.dashboard', ['tenantSlug' => $tenant->slug])">
                        Open State Dashboard
                    </x-button>
                @else
                    <x-button variant="primary" :href="route('login')">
                        Staff Sign In
                    </x-button>
                @endauth
                <x-button variant="secondary" :href="route('contact', ['subject' => 'Pricing Negotiation / Demo Request'])">
                    Contact Us
                </x-button>
            </div>
        </div>
    </section>

    <section class="bg-white pb-16 dark:bg-night-950">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="grid gap-6 sm:grid-cols-3">
                <div>
                    <p class="font-display text-3xl font-bold text-power-800 dark:text-power-100">{{ number_format($metrics['lgas_count']) }}</p>
                    <p class="mt-1 text-sm text-muted">Mapped LGAs</p>
                </div>
                <div>
                    <p class="font-display text-3xl font-bold text-night-900 dark:text-white">{{ number_format($metrics['wards_count']) }}</p>
                    <p class="mt-1 text-sm text-muted">Administrative wards</p>
                </div>
                <div>
                    <p class="font-display text-3xl font-bold text-power-800 dark:text-power-100">{{ number_format($metrics['communities_count'] ?? 0) }}</p>
                    <p class="mt-1 text-sm text-muted">Tracked communities</p>
                </div>
            </div>
        </div>
    </section>
</x-public-layout>
