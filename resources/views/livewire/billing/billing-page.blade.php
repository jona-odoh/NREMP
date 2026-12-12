<div class="space-y-6">
    <x-page-header
        title="Subscription &amp; Billing"
        :subtitle="$tenant->name . ' — Manage your active REMP subscription plan and view payment history.'"
    />

    @if(session('status'))
        <div class="rounded-card border border-power-500/30 bg-power-50 px-4 py-3 text-sm text-power-800">{{ session('status') }}</div>
    @endif
    @if(session('error'))
        <div class="rounded-card border border-danger/30 bg-danger/10 px-4 py-3 text-sm text-danger">{{ session('error') }}</div>
    @endif

    <x-card class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-muted">Current Subscription</p>
            <h2 class="mt-1 font-display text-2xl font-bold text-ink dark:text-white">
                {{ $subscription?->plan?->name ?? 'No Active Plan' }}
            </h2>
            @if($subscription)
                <p class="mt-1 text-xs text-muted">
                    Status: <strong>{{ $subscription->status->label() }}</strong>
                    @if($subscription->ends_at)
                        &middot; Ends: {{ $subscription->ends_at->format('Y-m-d') }}
                        ({{ max(0, (int) now()->diffInDays($subscription->ends_at, false)) }} days remaining)
                    @endif
                </p>
            @endif
        </div>
        @if($subscription)
            <x-badge :variant="$subscription->status->badgeVariant()">{{ $subscription->status->label() }}</x-badge>
        @endif
    </x-card>

    <div class="grid grid-cols-1 gap-5 md:grid-cols-2 lg:grid-cols-4">
        @foreach($plans as $plan)
            <x-card class="flex flex-col justify-between space-y-4">
                <div class="space-y-2">
                    <h3 class="font-display text-lg font-bold text-ink dark:text-white">{{ $plan->name }}</h3>
                    <p class="font-display text-2xl font-bold text-power-800 dark:text-power-100">
                        {{ \App\Support\Money::formatNaira((float) $plan->price_ngn) }}
                        <span class="text-xs font-normal text-muted">/ {{ $plan->billing_cycle }}</span>
                    </p>
                    <ul class="space-y-1 text-xs text-muted pt-1">
                        <li>Up to {{ number_format($plan->max_users) }} users</li>
                        <li>{{ $plan->max_communities === 0 ? 'Unlimited communities' : number_format($plan->max_communities) . ' communities' }}</li>
                        <li>{{ $plan->max_states }} State(s)</li>
                    </ul>
                </div>
                <x-button type="button" wire:click="subscribeToPlan({{ $plan->id }})" variant="primary" class="w-full">
                    {{ (float) $plan->price_ngn <= 0 ? 'Start Trial' : 'Pay via Paystack' }}
                </x-button>
            </x-card>
        @endforeach
    </div>

    <x-card class="overflow-hidden p-0">
        <div class="border-b border-border px-4 py-3">
            <h3 class="font-display text-base font-semibold">Payment History</h3>
        </div>
        <table class="min-w-full divide-y divide-border text-sm">
            <thead class="bg-power-50 text-left text-xs font-semibold uppercase text-power-800 dark:bg-night-800 dark:text-power-100">
                <tr>
                    <th class="px-4 py-3">Reference</th>
                    <th class="px-4 py-3">Provider</th>
                    <th class="px-4 py-3 text-right">Amount</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Date</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border">
                @forelse($payments as $p)
                    <tr>
                        <td class="px-4 py-3 font-mono text-xs">{{ $p->reference }}</td>
                        <td class="px-4 py-3 uppercase text-xs">{{ $p->provider }}</td>
                        <td class="px-4 py-3 text-right font-display">{{ \App\Support\Money::formatNaira((float) $p->amount_ngn) }}</td>
                        <td class="px-4 py-3"><x-badge :variant="$p->status->badgeVariant()">{{ $p->status->label() }}</x-badge></td>
                        <td class="px-4 py-3 text-xs text-muted">{{ $p->paid_at?->format('Y-m-d H:i') ?? $p->created_at?->format('Y-m-d H:i') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-6 text-center text-muted">No payment records yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </x-card>

    @if($subscription && $subscription->status !== \App\Enums\SubscriptionStatus::Cancelled)
        <x-card class="space-y-3 border-danger/30">
            <h3 class="font-display text-base font-semibold text-danger">Cancel Subscription</h3>
            <form wire:submit="cancelSubscription" class="flex flex-col gap-3 sm:flex-row">
                <x-input type="text" wire:model="cancelReason" placeholder="Reason for cancellation (required)..." class="flex-1" required />
                <x-button type="submit" variant="danger">Cancel Subscription</x-button>
            </form>
        </x-card>
    @endif
</div>
