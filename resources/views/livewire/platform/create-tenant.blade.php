<div class="mx-auto max-w-3xl">
    <x-page-header
        title="Onboard State Tenant"
        subtitle="Create a state tenant workspace, auto-seed official LGAs and wards, configure RBAC roles, and invite the State Administrator."
    >
        <x-slot:actions>
            <x-button variant="secondary" :href="route('platform.dashboard')">Back to Dashboard</x-button>
        </x-slot:actions>
    </x-page-header>

    <x-card title="Tenant Configuration" subtitle="All fields are validated before provisioning isolated tenant resources.">
        <form wire:submit="save" class="space-y-5">
            <div class="grid gap-5 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <x-input
                        label="Agency / Tenant Name"
                        name="name"
                        wire:model.live="name"
                        placeholder="e.g. Niger State Rural Electrification Board"
                        required
                    />
                </div>

                <div>
                    <x-select label="State (36 States + FCT)" name="state_id" wire:model="state_id" required>
                        <option value="">Select a State...</option>
                        @foreach($states as $state)
                            <option value="{{ $state->id }}">{{ $state->name }} ({{ $state->code }} &middot; {{ $state->zone }})</option>
                        @endforeach
                    </x-select>
                </div>

                <div>
                    <x-select label="Tenant Plan" name="plan" wire:model="plan" required>
                        @foreach($plans as $planOption)
                            <option value="{{ $planOption->value }}">{{ $planOption->label() }}</option>
                        @endforeach
                    </x-select>
                </div>

                <div class="sm:col-span-2">
                    <x-input
                        label="Subdomain / Path Slug"
                        name="slug"
                        wire:model.live="slug"
                        placeholder="niger"
                        :hint="'Live at: ' . ($slug ?: 'slug') . '.' . config('app.domain', 'remp.com.ng') . ' and ' . config('app.domain', 'remp.com.ng') . '/' . ($slug ?: 'slug')"
                        required
                    />
                </div>

                <div>
                    <x-input
                        label="State Admin Full Name"
                        name="admin_name"
                        wire:model="admin_name"
                        placeholder="Engr. Amina Bello"
                        required
                    />
                </div>

                <div>
                    <x-input
                        label="State Admin Email"
                        name="admin_email"
                        type="email"
                        wire:model="admin_email"
                        placeholder="admin@state.remp.com.ng"
                        required
                    />
                </div>

                <div class="sm:col-span-2">
                    <x-input
                        label="Contact Phone"
                        name="contact_phone"
                        wire:model="contact_phone"
                        placeholder="+2348030000000"
                    />
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 border-t border-border pt-5 dark:border-night-800">
                <x-button variant="secondary" :href="route('platform.dashboard')">Cancel</x-button>
                <x-button type="submit" variant="accent" wire:loading.attr="disabled">
                    <span wire:loading.remove>Provision Tenant &amp; Seed Geography</span>
                    <span wire:loading>Provisioning...</span>
                </x-button>
            </div>
        </form>
    </x-card>
</div>
