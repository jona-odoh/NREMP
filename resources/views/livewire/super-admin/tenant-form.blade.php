<div class="space-y-6">
    <x-page-header :title="$tenant ? 'Edit Tenant: ' . $tenant->name : 'Create SaaS Tenant'" subtitle="Configure tenant hierarchy, state binding, and subscription plan." />

    <form wire:submit="save" class="max-w-3xl">
        <x-card class="space-y-4">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-sm font-medium">Tenant Name</label>
                    <x-input type="text" wire:model.live="name" required />
                    @error('name') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium">Slug</label>
                    <x-input type="text" wire:model="slug" required />
                    @error('slug') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div>
                    <label class="mb-1 block text-sm font-medium">Tenant Type</label>
                    <x-select wire:model.live="tenantType">
                        @foreach($types as $type)
                            <option value="{{ $type->value }}">{{ $type->label() }}</option>
                        @endforeach
                    </x-select>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium">Parent Tenant</label>
                    <x-select wire:model="parentTenantId">
                        <option value="">None (Root)</option>
                        @foreach($parents as $p)
                            <option value="{{ $p->id }}">{{ $p->name }}</option>
                        @endforeach
                    </x-select>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium">Status</label>
                    <x-select wire:model="status">
                        @foreach($statuses as $st)
                            <option value="{{ $st->value }}">{{ $st->label() }}</option>
                        @endforeach
                    </x-select>
                </div>
            </div>

            @if($tenantType === 'state')
                <div>
                    <label class="mb-1 block text-sm font-medium">State</label>
                    <x-select wire:model="stateId">
                        <option value="">Select State...</option>
                        @foreach($states as $s)
                            <option value="{{ $s->id }}">{{ $s->name }} ({{ $s->code }})</option>
                        @endforeach
                    </x-select>
                </div>
            @endif

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-sm font-medium">Contact Email</label>
                    <x-input type="email" wire:model="contactEmail" required />
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium">Contact Phone</label>
                    <x-input type="text" wire:model="contactPhone" />
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-sm font-medium">Subscription Plan</label>
                    <x-select wire:model="subscriptionPlanId">
                        <option value="">Keep Current / None</option>
                        @foreach($plans as $plan)
                            <option value="{{ $plan->id }}">{{ $plan->name }} ({{ \App\Support\Money::formatNaira((float) $plan->price_ngn) }})</option>
                        @endforeach
                    </x-select>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium">Trial Days (if Trial)</label>
                    <x-input type="number" wire:model="trialDays" min="0" max="365" />
                </div>
            </div>

            <div class="flex justify-end gap-2 pt-4">
                <a href="{{ route('super-admin.tenants.index') }}" class="rounded-button border border-border px-4 py-2 text-sm">Cancel</a>
                <x-button type="submit" variant="primary">Save Tenant</x-button>
            </div>
        </x-card>
    </form>
</div>
