<div class="space-y-6">
    <x-page-header
        title="Production Deployment Checklist"
        subtitle="Live infrastructure and security readiness checks for Rural Electrification Decision Support System."
        :breadcrumbs="[['label' => 'Home', 'url' => route('home')], ['label' => 'Admin'], ['label' => 'Deployment Checklist']]"
    />

    <x-card class="divide-y divide-border p-0">
        @foreach($checks as $check)
            <div class="flex items-center justify-between px-5 py-4">
                <div>
                    <p class="font-medium text-ink dark:text-white">{{ $check['label'] }}</p>
                    <p class="text-xs text-muted">{{ $check['detail'] }}</p>
                </div>
                <x-badge :variant="$check['ok'] ? 'success' : 'danger'">
                    {{ $check['ok'] ? 'PASS' : 'ACTION NEEDED' }}
                </x-badge>
            </div>
        @endforeach
    </x-card>
</div>
