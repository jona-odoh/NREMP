<div class="space-y-6">
    <x-page-header title="Subscription Plans" subtitle="Manage SaaS pricing tiers, seat/community limits, and feature entitlements.">
        <x-slot:actions>
            <a href="{{ route('super-admin.plans.create') }}" class="rounded-button bg-power-800 px-4 py-2 text-sm font-medium text-white hover:bg-power-700">New Plan</a>
        </x-slot:actions>
    </x-page-header>

    @if(session('status'))
        <div class="rounded-card border border-power-500/30 bg-power-50 px-4 py-3 text-sm text-power-800">{{ session('status') }}</div>
    @endif

    <div class="grid grid-cols-1 gap-5 md:grid-cols-2 lg:grid-cols-4">
        @foreach($plans as $plan)
            <x-card class="flex flex-col justify-between space-y-4">
                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <h3 class="font-display text-lg font-bold text-ink dark:text-white">{{ $plan->name }}</h3>
                        <x-badge :variant="$plan->is_active ? 'success' : 'danger'">{{ $plan->is_active ? 'Active' : 'Inactive' }}</x-badge>
                    </div>
                    <p class="font-display text-2xl font-bold text-power-800 dark:text-power-100">
                        {{ \App\Support\Money::formatNaira((float) $plan->price_ngn) }}
                        <span class="text-xs font-normal text-muted">/ {{ $plan->billing_cycle }}</span>
                    </p>
                    <ul class="space-y-1 text-xs text-muted pt-2">
                        <li>Max Users: {{ number_format($plan->max_users) }}</li>
                        <li>Max Communities: {{ $plan->max_communities === 0 ? 'Unlimited' : number_format($plan->max_communities) }}</li>
                        <li>Max States: {{ $plan->max_states }}</li>
                        <li>Subscribers: {{ $plan->subscriptions_count }}</li>
                    </ul>
                </div>
                <div class="flex items-center justify-between border-t border-border pt-3 text-xs font-medium">
                    <a href="{{ route('super-admin.plans.edit', ['plan' => $plan->id]) }}" class="text-power-700 hover:underline">Edit Plan</a>
                    <button type="button" wire:click="toggleActive({{ $plan->id }})" class="text-muted hover:text-ink">{{ $plan->is_active ? 'Disable' : 'Enable' }}</button>
                </div>
            </x-card>
        @endforeach
    </div>
</div>
