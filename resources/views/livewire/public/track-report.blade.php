<div>
    <section class="relative overflow-hidden bg-night-900 text-white">
        <div class="pointer-events-none absolute inset-0 bg-gradient-to-br from-night-950 via-night-900 to-power-800/35"></div>
        <div class="relative mx-auto max-w-3xl px-4 py-12 text-center sm:px-6 lg:px-8">
            <x-badge variant="sun" class="mb-3">Public Report Tracker</x-badge>
            <h1 class="font-display text-2xl font-bold tracking-tight text-white sm:text-4xl">
                Track Your Community Report
            </h1>
            <p class="mt-3 text-sm text-white/80 sm:text-base">
                Enter your tracking code (e.g. NG-KG-2026-000001 or legacy KOGI-2025-00001) to view current review and verification status.
            </p>
        </div>
    </section>

    <section class="mx-auto max-w-xl px-4 py-12 sm:px-6 lg:px-8">
        <x-card title="Enter Tracking Code" subtitle="Case-insensitive; spaces and dashes are handled automatically.">
            <form wire:submit="lookup" class="space-y-4">
                <x-input
                    label="Tracking Code"
                    name="tracking_code"
                    wire:model="tracking_code"
                    placeholder="NG-KG-2026-000001"
                    required
                    autofocus
                />

                <x-button type="submit" variant="accent" class="w-full">
                    Check Report Status
                </x-button>
            </form>
        </x-card>
    </section>
</div>
