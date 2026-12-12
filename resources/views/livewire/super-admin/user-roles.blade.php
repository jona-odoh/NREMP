<div class="space-y-6">
    <x-page-header title="User Role Assignments" subtitle="Assign multiple dynamic roles to users across any tenant workspace." />

    @if(session('status'))
        <div class="rounded-card border border-power-500/30 bg-power-50 px-4 py-3 text-sm text-power-800">{{ session('status') }}</div>
    @endif

    <x-card>
        <form wire:submit="assignRoles" class="grid grid-cols-1 gap-4 md:grid-cols-4 items-end">
            <div>
                <label class="mb-1 block text-xs font-medium uppercase text-muted">Tenant</label>
                <x-select wire:model.live="selectedTenantId">
                    <option value="">Federal / Platform</option>
                    @foreach($tenants as $t)
                        <option value="{{ $t->id }}">{{ $t->name }}</option>
                    @endforeach
                </x-select>
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium uppercase text-muted">User</label>
                <x-select wire:model="selectedUserId" required>
                    <option value="">Select User...</option>
                    @foreach($tenantUsers as $u)
                        <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->email }})</option>
                    @endforeach
                </x-select>
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium uppercase text-muted">Roles</label>
                <div class="flex flex-wrap gap-2 rounded-button border border-border p-2">
                    @foreach($availableRoles as $rName)
                        <label class="inline-flex items-center gap-1 text-xs">
                            <input type="checkbox" value="{{ $rName }}" wire:model="selectedRoleNames" class="rounded border-border text-power-800" />
                            <span>{{ $rName }}</span>
                        </label>
                    @endforeach
                </div>
            </div>
            <div>
                <x-button type="submit" variant="primary" class="w-full">Assign Roles</x-button>
            </div>
        </form>
    </x-card>

    <x-card class="overflow-hidden p-0">
        <div class="p-4 border-b border-border">
            <x-input type="text" wire:model.live.debounce.300ms="search" placeholder="Search users by name or email..." />
        </div>
        <table class="min-w-full divide-y divide-border text-sm">
            <thead class="bg-power-50 text-left text-xs font-semibold uppercase text-power-800 dark:bg-night-800 dark:text-power-100">
                <tr>
                    <th class="px-4 py-3">User</th>
                    <th class="px-4 py-3">Tenant</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border">
                @foreach($users as $u)
                    <tr>
                        <td class="px-4 py-3">
                            <p class="font-medium">{{ $u->name }}</p>
                            <p class="text-xs text-muted">{{ $u->email }}</p>
                        </td>
                        <td class="px-4 py-3 text-xs">{{ $u->tenant->name ?? 'Federal / Platform' }}</td>
                        <td class="px-4 py-3"><x-badge :variant="$u->status === \App\Enums\UserStatus::Active ? 'success' : 'danger'">{{ $u->status->value }}</x-badge></td>
                        <td class="px-4 py-3 text-right">
                            <button type="button" wire:click="deactivateUser({{ $u->id }})" class="text-xs font-medium text-danger hover:underline">Deactivate</button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="border-t border-border px-4 py-3">{{ $users->links() }}</div>
    </x-card>
</div>
