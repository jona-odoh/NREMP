<div>
    <x-page-header
        title="Tenant Appliance Library"
        subtitle="Manage standardized household and productive-use appliances for load assessments."
    >
        <x-slot:actions>
            @can('manage', \App\Models\Appliance::class)
                <x-button variant="secondary" wire:click="resetToFederalDefaults" wire:confirm="Restore federal default appliances into this tenant library?">
                    Reset to Federal Defaults
                </x-button>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-6 lg:grid-cols-3">
        @can('manage', \App\Models\Appliance::class)
            <x-card :title="$editingId ? 'Edit Appliance' : 'Add Appliance'">
                <form wire:submit="save" class="space-y-4">
                    <x-input label="Appliance Name *" name="name" wire:model="name" required />
                    <x-select label="Category *" name="category" wire:model="category">
                        @foreach($categories as $cat)
                            <option value="{{ $cat->value }}">{{ $cat->label() }}</option>
                        @endforeach
                    </x-select>
                    <div class="grid grid-cols-2 gap-3">
                        <x-input label="Wattage (W) *" name="wattage" type="number" min="1" wire:model="wattage" required />
                        <x-input label="Typical Hours/Day *" name="typical_hours_per_day" type="number" step="0.5" min="0" max="24" wire:model="typical_hours_per_day" required />
                    </div>
                    <div class="flex gap-4 text-xs">
                        <label class="flex items-center gap-2"><input type="checkbox" wire:model="is_essential" class="rounded border-border text-power-800"> Essential</label>
                        <label class="flex items-center gap-2"><input type="checkbox" wire:model="is_productive" class="rounded border-border text-power-800"> Productive Use</label>
                    </div>
                    <x-button type="submit" variant="accent" class="w-full">{{ $editingId ? 'Update Appliance' : 'Add Appliance' }}</x-button>
                </form>
            </x-card>
        @endcan

        <div class="lg:col-span-2">
            <x-card title="Active Appliances" :padding="false">
                <x-table class="border-0 shadow-none">
                    <x-slot:head>
                        <tr>
                            <th class="px-4 py-3">Name</th>
                            <th class="px-4 py-3">Category</th>
                            <th class="px-4 py-3 text-right">Wattage</th>
                            <th class="px-4 py-3 text-right">Hours/Day</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </x-slot:head>
                    @forelse($appliances as $app)
                        <tr>
                            <td class="px-4 py-3 font-medium text-ink dark:text-white">{{ $app->name }}</td>
                            <td class="px-4 py-3 text-xs text-muted">{{ $app->category->label() }}</td>
                            <td class="px-4 py-3 text-right font-display font-semibold">{{ $app->wattage ?: $app->rated_watts }} W</td>
                            <td class="px-4 py-3 text-right font-display">{{ $app->typical_hours_per_day }} h</td>
                            <td class="px-4 py-3 text-right">
                                @can('manage', \App\Models\Appliance::class)
                                    <div class="flex justify-end gap-2">
                                        <x-button size="sm" variant="secondary" wire:click="edit({{ $app->id }})">Edit</x-button>
                                        <x-button size="sm" variant="danger" wire:click="deactivate({{ $app->id }})">Remove</x-button>
                                    </div>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-6 text-center text-xs text-muted">No tenant appliances configured yet.</td></tr>
                    @endforelse
                </x-table>
            </x-card>
        </div>
    </div>
</div>
