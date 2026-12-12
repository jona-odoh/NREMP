<div class="space-y-6">
    <x-page-header title="Platform Payments" subtitle="All tenant subscription transactions across Paystack, Flutterwave, and bank transfers." />

    <x-card>
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
            <x-select wire:model.live="tenantFilter">
                <option value="">All Tenants</option>
                @foreach($tenants as $t)
                    <option value="{{ $t->id }}">{{ $t->name }}</option>
                @endforeach
            </x-select>
            <x-select wire:model.live="statusFilter">
                <option value="">All Statuses</option>
                <option value="success">Success</option>
                <option value="pending">Pending</option>
                <option value="failed">Failed</option>
                <option value="refunded">Refunded</option>
            </x-select>
            <x-select wire:model.live="providerFilter">
                <option value="">All Providers</option>
                <option value="paystack">Paystack</option>
                <option value="flutterwave">Flutterwave</option>
                <option value="bank_transfer">Bank Transfer</option>
                <option value="manual">Manual</option>
            </x-select>
        </div>
    </x-card>

    <x-card class="overflow-hidden p-0">
        <table class="min-w-full divide-y divide-border text-sm">
            <thead class="bg-power-50 text-left text-xs font-semibold uppercase text-power-800 dark:bg-night-800 dark:text-power-100">
                <tr>
                    <th class="px-4 py-3">Reference</th>
                    <th class="px-4 py-3">Tenant</th>
                    <th class="px-4 py-3">Provider</th>
                    <th class="px-4 py-3 text-right">Amount</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Paid At</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border">
                @forelse($payments as $p)
                    <tr>
                        <td class="px-4 py-3 font-mono text-xs">{{ $p->reference }}</td>
                        <td class="px-4 py-3 font-medium">{{ $p->tenant->name ?? 'N/A' }}</td>
                        <td class="px-4 py-3 uppercase text-xs">{{ $p->provider }}</td>
                        <td class="px-4 py-3 text-right font-display font-semibold">{{ \App\Support\Money::formatNaira((float) $p->amount_ngn) }}</td>
                        <td class="px-4 py-3"><x-badge :variant="$p->status->badgeVariant()">{{ $p->status->label() }}</x-badge></td>
                        <td class="px-4 py-3 text-xs text-muted">{{ $p->paid_at?->format('Y-m-d H:i') ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-6 text-center text-muted">No payments found.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="border-t border-border px-4 py-3">{{ $payments->links() }}</div>
    </x-card>
</div>
