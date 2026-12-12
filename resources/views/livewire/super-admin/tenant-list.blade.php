<div class="space-y-6">
    <x-page-header title="Tenant Management" subtitle="Create, edit, suspend, activate, or switch into any tenant workspace.">
        <x-slot:actions>
            <a href="{{ route('super-admin.tenants.create') }}" class="rounded-button bg-power-800 px-4 py-2 text-sm font-medium text-white hover:bg-power-700">Create Tenant</a>
        </x-slot:actions>
    </x-page-header>

    @if(session('status'))
        <div class="rounded-card border border-power-500/30 bg-power-50 px-4 py-3 text-sm text-power-800">{{ session('status') }}</div>
    @endif

    <x-card>
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
            <x-input type="text" wire:model.live.debounce.300ms="search" placeholder="Search tenant name or slug..." />
            <x-select wire:model.live="typeFilter">
                <option value="">All Types</option>
                <option value="platform">Platform</option>
                <option value="federal">Federal</option>
                <option value="state">State</option>
                <option value="lga">LGA</option>
                <option value="partner">Partner</option>
            </x-select>
            <x-select wire:model.live="statusFilter">
                <option value="">All Statuses</option>
                <option value="active">Active</option>
                <option value="trial">Trial</option>
                <option value="suspended">Suspended</option>
                <option value="cancelled">Cancelled</option>
            </x-select>
        </div>
    </x-card>

    <x-card class="overflow-hidden p-0">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-border text-sm">
                <thead class="bg-power-50 text-left text-xs font-semibold uppercase text-power-800 dark:bg-night-800 dark:text-power-100">
                    <tr>
                        <th class="px-4 py-3">Tenant</th>
                        <th class="px-4 py-3">Type</th>
                        <th class="px-4 py-3">Parent</th>
                        <th class="px-4 py-3">Subscription</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border bg-card dark:bg-night-900">
                    @foreach($tenants as $t)
                        <tr>
                            <td class="px-4 py-3">
                                <p class="font-medium text-ink dark:text-white">{{ $t->name }}</p>
                                <p class="text-xs text-muted">{{ $t->slug }}.remp.com.ng</p>
                            </td>
                            <td class="px-4 py-3 text-xs uppercase">{{ $t->tenant_type->label() }}</td>
                            <td class="px-4 py-3 text-xs text-muted">{{ $t->parent->name ?? '—' }}</td>
                            <td class="px-4 py-3 text-xs">{{ $t->activeSubscription?->plan?->name ?? 'None' }}</td>
                            <td class="px-4 py-3"><x-badge :variant="$t->status->badgeVariant()">{{ $t->status->label() }}</x-badge></td>
                            <td class="px-4 py-3 text-right space-x-2 text-xs font-medium">
                                <a href="{{ route('super-admin.tenants.edit', ['tenant' => $t->id]) }}" class="text-power-700 hover:underline">Edit</a>
                                @if(! $t->isPlatform())
                                    <button type="button" wire:click="switchToTenant({{ $t->id }})" class="text-sky hover:underline">Switch</button>
                                    @if($t->status === \App\Enums\TenantStatus::Suspended)
                                        <button type="button" wire:click="activate({{ $t->id }})" class="text-success hover:underline">Activate</button>
                                    @else
                                        <button type="button" wire:click="suspend({{ $t->id }})" class="text-danger hover:underline">Suspend</button>
                                    @endif
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="border-t border-border px-4 py-3">{{ $tenants->links() }}</div>
    </x-card>
</div>
