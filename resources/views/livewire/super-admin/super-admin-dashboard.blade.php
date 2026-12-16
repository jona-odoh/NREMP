<div class="space-y-6">
    <x-page-header
        title="Rural Electrification Decision Support System — Super Admin"
        subtitle="Platform-wide tenant management, subscription revenue (MRR), and RBAC governance."
        :breadcrumbs="[['label' => 'Super Admin'], ['label' => 'Platform Dashboard']]"
    >
        <x-slot:actions>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('super-admin.tenants.create') }}" class="rounded-button bg-power-800 px-3.5 py-2 text-sm font-medium text-white hover:bg-power-700">New Tenant</a>
                <a href="{{ route('super-admin.roles.index') }}" class="rounded-button border border-border bg-card px-3.5 py-2 text-sm font-medium text-ink hover:bg-surface dark:bg-night-800 dark:text-white">Role Builder</a>
                <a href="{{ route('super-admin.plans.index') }}" class="rounded-button border border-border bg-card px-3.5 py-2 text-sm font-medium text-ink hover:bg-surface dark:bg-night-800 dark:text-white">Plans</a>
            </div>
        </x-slot:actions>
    </x-page-header>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-stat label="Total Tenants" :value="number_format($stats['kpis']['total_tenants'])" />
        <x-stat label="Active Subscriptions" :value="number_format($stats['kpis']['active_subscriptions'])" :hint="number_format($stats['kpis']['trial_subscriptions']) . ' on trial'" />
        <x-stat label="Suspended Tenants" :value="number_format($stats['kpis']['suspended_tenants'])" />
        <x-stat label="Monthly Recurring Revenue" :value="\App\Support\Money::formatNaira($stats['kpis']['mrr_ngn'])" />
        <x-stat label="Total Collected Revenue" :value="\App\Support\Money::formatNaira($stats['kpis']['total_revenue_ngn'])" />
        <x-stat label="Total Users" :value="number_format($stats['kpis']['total_users'])" />
        <x-stat label="Total Communities" :value="number_format($stats['kpis']['total_communities'])" />
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <x-card class="overflow-hidden p-0">
            <div class="flex items-center justify-between border-b border-border px-4 py-3">
                <h2 class="font-display text-base font-semibold">Recent Tenants</h2>
                <a href="{{ route('super-admin.tenants.index') }}" class="text-xs font-medium text-power-700 hover:underline">Manage All</a>
            </div>
            <table class="min-w-full divide-y divide-border text-sm">
                <thead class="bg-power-50 text-left text-xs font-semibold uppercase text-power-800 dark:bg-night-800 dark:text-power-100">
                    <tr>
                        <th class="px-4 py-2.5">Tenant</th>
                        <th class="px-4 py-2.5">Type</th>
                        <th class="px-4 py-2.5">Plan</th>
                        <th class="px-4 py-2.5">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @foreach($stats['recent_tenants'] as $t)
                        <tr>
                            <td class="px-4 py-2.5 font-medium">{{ $t->name }}</td>
                            <td class="px-4 py-2.5 text-xs uppercase text-muted">{{ $t->tenant_type->label() }}</td>
                            <td class="px-4 py-2.5 text-xs">{{ $t->activeSubscription?->plan?->name ?? 'None' }}</td>
                            <td class="px-4 py-2.5"><x-badge :variant="$t->status->badgeVariant()">{{ $t->status->label() }}</x-badge></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </x-card>

        <x-card class="overflow-hidden p-0">
            <div class="flex items-center justify-between border-b border-border px-4 py-3">
                <h2 class="font-display text-base font-semibold">Recent Payments</h2>
                <a href="{{ route('super-admin.payments.index') }}" class="text-xs font-medium text-power-700 hover:underline">View All</a>
            </div>
            <table class="min-w-full divide-y divide-border text-sm">
                <thead class="bg-power-50 text-left text-xs font-semibold uppercase text-power-800 dark:bg-night-800 dark:text-power-100">
                    <tr>
                        <th class="px-4 py-2.5">Reference</th>
                        <th class="px-4 py-2.5">Tenant</th>
                        <th class="px-4 py-2.5 text-right">Amount</th>
                        <th class="px-4 py-2.5">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @forelse($stats['recent_payments'] as $p)
                        <tr>
                            <td class="px-4 py-2.5 font-mono text-xs">{{ $p->reference }}</td>
                            <td class="px-4 py-2.5">{{ $p->tenant->name ?? 'N/A' }}</td>
                            <td class="px-4 py-2.5 text-right font-display">{{ \App\Support\Money::formatNaira((float) $p->amount_ngn) }}</td>
                            <td class="px-4 py-2.5"><x-badge :variant="$p->status->badgeVariant()">{{ $p->status->label() }}</x-badge></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-6 text-center text-muted">No payments recorded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </x-card>
    </div>
</div>
