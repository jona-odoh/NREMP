<x-public-layout title="Workspace Suspended — REMP v2.0">
    <section class="mx-auto max-w-2xl px-4 py-20 sm:px-6 lg:px-8">
        <x-card class="text-center space-y-4">
            <x-badge variant="danger">Workspace Suspended</x-badge>
            <h1 class="font-display text-2xl font-bold text-ink dark:text-white">
                Your workspace is suspended — contact support
            </h1>
            <p class="text-sm text-muted">
                Access to <strong>{{ $tenant->name ?? 'this workspace' }}</strong> has been temporarily suspended by the platform administrator.
                Please contact REMP support or your account manager to restore service.
            </p>
            <div class="pt-4">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <x-button type="submit" variant="secondary">Sign Out</x-button>
                </form>
            </div>
        </x-card>
    </section>
</x-public-layout>
