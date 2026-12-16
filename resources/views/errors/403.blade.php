<x-public-layout title="Access Denied (403) â€” Rural Electrification Decision Support System">
    <section class="mx-auto max-w-xl px-4 py-20 text-center">
        <x-card class="space-y-4">
            <x-badge variant="danger">403 &middot; Forbidden</x-badge>
            <h1 class="font-display text-2xl font-bold text-ink dark:text-white">You do not have permission to view this page</h1>
            <p class="text-sm text-muted">Your current role or workspace scope does not allow access to this resource. Contact your State or Platform Administrator if you believe this is an error.</p>
            <div class="flex flex-wrap justify-center gap-3 pt-2">
                <x-button variant="primary" :href="route('home')">Go Home</x-button>
                <x-button variant="secondary" :href="route('dashboard')">Go to Dashboard</x-button>
            </div>
        </x-card>
    </section>
</x-public-layout>
