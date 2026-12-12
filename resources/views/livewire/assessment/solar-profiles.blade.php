<div>
    <x-page-header
        title="Solar Irradiance Profiles"
        subtitle="Configure Peak Sun Hours (PSH) and system derating factors for state energy sizing."
    />

    <div class="grid gap-6 lg:grid-cols-3">
        @can('manage', \App\Models\SolarProfile::class)
            <x-card title="Add / Edit Solar Profile">
                <form wire:submit="save" class="space-y-4">
                    <x-input label="Profile Name *" name="name" wire:model="name" placeholder="e.g. Kogi State Default" required />
                    <x-input label="Peak Sun Hours (3.0–7.0) *" name="peak_sun_hours" type="number" step="0.1" min="3.0" max="7.0" wire:model="peak_sun_hours" required />
                    <div class="grid grid-cols-2 gap-3">
                        <x-input label="Avg Temp (C)" name="avg_temperature_c" type="number" step="0.5" wire:model="avg_temperature_c" />
                        <x-input label="Derating Factor" name="derating_factor" type="number" step="0.01" min="0.50" max="0.95" wire:model="derating_factor" />
                    </div>
                    <label class="flex items-center gap-2 text-xs">
                        <input type="checkbox" wire:model="is_default" class="rounded border-border text-power-800">
                        <span>Set as default profile for this state</span>
                    </label>
                    <x-button type="submit" variant="accent" class="w-full">Save Profile</x-button>
                </form>
            </x-card>
        @endcan

        <div class="lg:col-span-2">
            <x-card title="Configured Solar Profiles" :padding="false">
                <x-table class="border-0 shadow-none">
                    <x-slot:head>
                        <tr>
                            <th class="px-4 py-3">Name</th>
                            <th class="px-4 py-3 text-right">
                                PSH
                                <x-info-tooltip text="Peak Sun Hours — average daily solar energy per kW in this State." label="PSH help" />
                            </th>
                            <th class="px-4 py-3 text-right">Temp (C)</th>
                            <th class="px-4 py-3 text-right">Derating</th>
                            <th class="px-4 py-3">Default</th>
                            <th class="px-4 py-3 text-right">Action</th>
                        </tr>
                    </x-slot:head>
                    @forelse($profiles as $profile)
                        <tr>
                            <td class="px-4 py-3 font-medium text-ink dark:text-white">{{ $profile->name }}</td>
                            <td class="px-4 py-3 text-right font-display font-semibold">{{ $profile->peak_sun_hours }} hrs</td>
                            <td class="px-4 py-3 text-right font-display">{{ $profile->avg_temperature_c ?? '-' }}</td>
                            <td class="px-4 py-3 text-right font-display">{{ $profile->derating_factor }}</td>
                            <td class="px-4 py-3">
                                <x-badge :variant="$profile->is_default ? 'power' : 'neutral'">{{ $profile->is_default ? 'Default' : 'Secondary' }}</x-badge>
                            </td>
                            <td class="px-4 py-3 text-right">
                                @if(!$profile->is_default)
                                    @can('manage', \App\Models\SolarProfile::class)
                                        <x-button size="sm" variant="secondary" wire:click="setDefault({{ $profile->id }})">Set Default</x-button>
                                    @endcan
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-6 text-center text-xs text-muted">Using federal default PSH (5.50 hrs).</td></tr>
                    @endforelse
                </x-table>
            </x-card>
        </div>
    </div>
</div>
