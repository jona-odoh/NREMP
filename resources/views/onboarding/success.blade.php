<x-public-layout title="Workspace Ready â€” Rural Electrification Decision Support System">
    <section class="mx-auto max-w-xl px-4 py-20 text-center space-y-5">
        <x-card class="space-y-4">
            <x-badge variant="success">Workspace Ready</x-badge>
            <h1 class="font-display text-2xl font-bold text-ink dark:text-white">Your Workspace Is Live</h1>
            <p class="text-sm text-muted">
                @if($tenantSlug)
                    Workspace slug: <strong class="font-mono">{{ $tenantSlug }}</strong>.
                @endif
                Sign in to access your electrification dashboard, GIS map, and planning tools.
            </p>
            <div class="pt-2">
                <x-button variant="primary" :href="route('login')">Sign In to Workspace</x-button>
            </div>
        </x-card>
    </section>
</x-public-layout>
