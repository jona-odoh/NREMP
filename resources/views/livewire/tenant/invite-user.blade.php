<div>
    <x-page-header
        title="Team &amp; User Invitations"
        :subtitle="'Invite LGA Officers, Field Collectors, Energy Analysts, and Stakeholders for ' . $tenant->name"
    />

    <div class="grid gap-6 lg:grid-cols-3">
        <!-- Invite Form -->
        <x-card title="Invite Tenant User" subtitle="An onboarding invitation email will be dispatched via the queue.">
            <form wire:submit="invite" class="space-y-4">
                <x-input label="Full Name" name="name" wire:model="name" placeholder="e.g. Musa Ibrahim" required />
                <x-input label="Email Address" name="email" type="email" wire:model="email" placeholder="officer@state.remp.com.ng" required />
                <x-input label="Phone Number" name="phone" wire:model="phone" placeholder="+2348030000000" />

                <x-select label="Role" name="role" wire:model="role" required>
                    @foreach($roles as $roleOption)
                        <option value="{{ $roleOption->value }}">{{ $roleOption->value }}</option>
                    @endforeach
                </x-select>

                <div class="space-y-1.5">
                    <label class="block text-sm font-medium text-ink dark:text-white/90">Assigned LGAs (for LGA Officer / Field Collector)</label>
                    <div class="max-h-44 space-y-1.5 overflow-y-auto rounded-button border border-border bg-surface p-3 dark:border-night-700 dark:bg-night-800">
                        @foreach($lgas as $lga)
                            <label class="flex items-center gap-2 text-xs text-ink dark:text-white/90">
                                <input type="checkbox" wire:model="assigned_lga_ids" value="{{ $lga->id }}" class="rounded border-border text-power-800">
                                <span>{{ $lga->name }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <x-button type="submit" variant="accent" class="w-full">
                    Send Invitation
                </x-button>
            </form>
        </x-card>

        <!-- Existing Tenant Users -->
        <div class="lg:col-span-2">
            <x-card title="Tenant Directory" :padding="false">
                <x-table class="border-0 shadow-none">
                    <x-slot:head>
                        <tr>
                            <th class="px-5 py-3">Name</th>
                            <th class="px-5 py-3">Email</th>
                            <th class="px-5 py-3">Status</th>
                        </tr>
                    </x-slot:head>
                    @forelse($users as $user)
                        <tr>
                            <td class="px-5 py-3 font-medium text-ink dark:text-white">{{ $user->name }}</td>
                            <td class="px-5 py-3 text-muted">{{ $user->email }}</td>
                            <td class="px-5 py-3">
                                <x-badge :variant="$user->status->badgeVariant()">{{ $user->status->label() }}</x-badge>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="px-5 py-8 text-center text-sm text-muted">No users invited yet.</td>
                        </tr>
                    @endforelse
                </x-table>
            </x-card>
        </div>
    </div>
</div>
