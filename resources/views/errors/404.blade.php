<x-public-layout title="Page Not Found (404) â€” Rural Electrification Decision Support System">
    <section class="mx-auto max-w-xl px-4 py-20 text-center">
        <x-card class="space-y-4">
            <x-badge variant="warning">404 &middot; Not Found</x-badge>
            <h1 class="font-display text-2xl font-bold text-ink dark:text-white">We could not find that page</h1>
            <p class="text-sm text-muted">The resource or workspace URL you requested does not exist or may have moved.</p>
            <div class="flex flex-wrap justify-center gap-3 pt-2">
                <x-button variant="primary" :href="route('home')">Go Home</x-button>
                <x-button variant="secondary" :href="route('dashboard')">Go to Dashboard</x-button>
            </div>
        </x-card>
    </section>
</x-public-layout>
