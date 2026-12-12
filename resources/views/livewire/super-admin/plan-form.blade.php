<div class="space-y-6">
    <x-page-header :title="$plan ? 'Edit Plan: ' . $plan->name : 'Create Subscription Plan'" subtitle="Configure pricing, limits, and module features." />

    <form wire:submit="save" class="max-w-3xl">
        <x-card class="space-y-4">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-sm font-medium">Plan Name</label>
                    <x-input type="text" wire:model.live="name" required />
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium">Slug</label>
                    <x-input type="text" wire:model="slug" required />
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div>
                    <label class="mb-1 block text-sm font-medium">Price (NGN)</label>
                    <x-input type="number" step="100" wire:model="priceNgn" required />
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium">Billing Cycle</label>
                    <x-select wire:model="billingCycle">
                        <option value="monthly">Monthly</option>
                        <option value="termly">Termly (4 Months)</option>
                        <option value="yearly">Yearly</option>
                    </x-select>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium">Trial Days</label>
                    <x-input type="number" wire:model="trialDays" min="0" />
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div>
                    <label class="mb-1 block text-sm font-medium">Max Users</label>
                    <x-input type="number" wire:model="maxUsers" min="1" />
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium">Max Communities (0 = Unlimited)</label>
                    <x-input type="number" wire:model="maxCommunities" min="0" />
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium">Max States</label>
                    <x-input type="number" wire:model="maxStates" min="1" />
                </div>
            </div>

            <div class="space-y-2 border-t border-border pt-3">
                <p class="text-xs font-semibold uppercase text-muted">Included Features</p>
                <div class="flex flex-wrap gap-4 text-sm">
                    <label class="inline-flex items-center gap-2"><input type="checkbox" wire:model="featGis" class="rounded border-border" /> GIS Map</label>
                    <label class="inline-flex items-center gap-2"><input type="checkbox" wire:model="featPrioritisation" class="rounded border-border" /> Prioritisation</label>
                    <label class="inline-flex items-center gap-2"><input type="checkbox" wire:model="featReports" class="rounded border-border" /> Reports</label>
                    <label class="inline-flex items-center gap-2"><input type="checkbox" wire:model="featComparison" class="rounded border-border" /> State Comparison</label>
                    <label class="inline-flex items-center gap-2"><input type="checkbox" wire:model="featApi" class="rounded border-border" /> API Access</label>
                </div>
            </div>

            <div class="flex justify-end gap-2 pt-3">
                <a href="{{ route('super-admin.plans.index') }}" class="rounded-button border border-border px-4 py-2 text-sm">Cancel</a>
                <x-button type="submit" variant="primary">Save Plan</x-button>
            </div>
        </x-card>
    </form>
</div>
