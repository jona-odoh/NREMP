<x-public-layout title="Server Error (500) â€” Rural Electrification Decision Support System">
    <section class="mx-auto max-w-xl px-4 py-20 text-center">
        <x-card class="space-y-4">
            <x-badge variant="danger">500 &middot; Server Error</x-badge>
            <h1 class="font-display text-2xl font-bold text-ink dark:text-white">Something went wrong on our end</h1>
            <p class="text-sm text-muted">An unexpected error occurred while processing your request. Our engineering team has been notified.</p>
            <div class="flex flex-wrap justify-center gap-3 pt-2">
                <x-button variant="primary" :href="route('home')">Go Home</x-button>
                <x-button variant="secondary" :href="route('dashboard')">Go to Dashboard</x-button>
            </div>
        </x-card>
    </section>
</x-public-layout>
