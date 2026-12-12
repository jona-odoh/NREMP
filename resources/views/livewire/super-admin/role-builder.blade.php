<div class="space-y-6">
    <x-page-header title="Dynamic Role &amp; Permission Builder" subtitle="Create and edit roles with granular module-by-action permissions." />

    @if(session('status'))
        <div class="rounded-card border border-power-500/30 bg-power-50 px-4 py-3 text-sm text-power-800">{{ session('status') }}</div>
    @endif
    @if(session('error'))
        <div class="rounded-card border border-danger/30 bg-danger/10 px-4 py-3 text-sm text-danger">{{ session('error') }}</div>
    @endif

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
        <x-card class="lg:col-span-4 space-y-3 h-fit">
            <h2 class="font-display text-base font-semibold">Existing Roles</h2>
            <ul class="divide-y divide-border text-sm">
                @foreach($roles as $role)
                    <li class="flex items-center justify-between py-2.5">
                        <div>
                            <p class="font-medium text-ink dark:text-white">{{ $role->name }}</p>
                            <p class="text-xs text-muted">
                                Team #{{ $role->tenant_id }} &middot; {{ $role->permissions_count }} perms &middot; {{ (int) ($userCounts[$role->id] ?? 0) }} users
                            </p>
                        </div>
                        <div class="space-x-2 text-xs font-medium">
                            <button type="button" wire:click="editRole({{ $role->id }})" class="text-power-700 hover:underline">Edit</button>
                            <button type="button" wire:click="deleteRole({{ $role->id }})" class="text-danger hover:underline">Delete</button>
                        </div>
                    </li>
                @endforeach
            </ul>
        </x-card>

        <form wire:submit="saveRole" class="lg:col-span-8 space-y-4">
            <x-card class="space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="font-display text-base font-semibold">{{ $editingRoleId ? 'Edit Role' : 'Create New Role' }}</h2>
                    @if($editingRoleId)
                        <button type="button" wire:click="resetForm" class="text-xs text-muted hover:underline">New Role</button>
                    @endif
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-sm font-medium">Role Name</label>
                        <x-input type="text" wire:model="roleName" placeholder="e.g. Regional Energy Analyst" required />
                        @error('roleName') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium">Applies to Tenant Scope</label>
                        <x-select wire:model="targetTenantId">
                            <option value="0">Platform / Federal (Team 0)</option>
                            @foreach($tenants as $t)
                                <option value="{{ $t->id }}">{{ $t->name }} ({{ $t->slug }})</option>
                            @endforeach
                        </x-select>
                    </div>
                </div>

                <div class="overflow-x-auto border border-border rounded-card">
                    <table class="min-w-full divide-y divide-border text-xs">
                        <thead class="bg-power-50 text-left font-semibold uppercase text-power-800 dark:bg-night-800 dark:text-power-100">
                            <tr>
                                <th class="px-3 py-2.5">Module</th>
                                <th class="px-3 py-2.5">Permissions (View / Add / Edit / Delete / Special)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border bg-card dark:bg-night-900">
                            @foreach($modules as $moduleName => $perms)
                                <tr>
                                    <td class="px-3 py-2.5 font-semibold text-ink dark:text-white whitespace-nowrap">{{ $moduleName }}</td>
                                    <td class="px-3 py-2.5">
                                        <div class="flex flex-wrap gap-3">
                                            @foreach($perms as $perm)
                                                @php $action = explode('.', $perm)[1] ?? $perm; @endphp
                                                <label class="inline-flex items-center gap-1.5">
                                                    <input type="checkbox" value="{{ $perm }}" wire:model="selectedPermissions" class="rounded border-border text-power-800" />
                                                    <span class="capitalize">{{ $action }}</span>
                                                </label>
                                            @endforeach
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="flex justify-end">
                    <x-button type="submit" variant="primary">Save Role &amp; Sync Permissions</x-button>
                </div>
            </x-card>
        </form>
    </div>
</div>
