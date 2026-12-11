<div>
    <x-page-header
        :title="$isFederal ? 'National Geography Registry' : 'State Geography Explorer'"
        subtitle="Inspect official States, LGAs, Wards, and registered rural communities."
    />

    <x-card class="mb-6">
        <div class="grid gap-4 sm:grid-cols-3">
            <x-select label="State" name="selectedStateId" wire:model.live="selectedStateId">
                <option value="">Select State...</option>
                @foreach($states as $state)
                    <option value="{{ $state->id }}">{{ $state->name }} ({{ $state->code }})</option>
                @endforeach
            </x-select>

            <x-select label="Local Government Area" name="selectedLgaId" wire:model.live="selectedLgaId">
                <option value="">Select LGA...</option>
                @foreach($lgas as $lga)
                    <option value="{{ $lga->id }}">{{ $lga->name }} ({{ $lga->wards_count }} wards)</option>
                @endforeach
            </x-select>

            <x-select label="Ward" name="selectedWardId" wire:model.live="selectedWardId">
                <option value="">Select Ward...</option>
                @foreach($wards as $ward)
                    <option value="{{ $ward->id }}">{{ $ward->name }} ({{ $ward->communities_count }} communities)</option>
                @endforeach
            </x-select>
        </div>
    </x-card>

    @if($selectedWardId)
        <x-card title="Communities in Selected Ward" :padding="false">
            <x-table class="border-0 shadow-none">
                <x-slot:head>
                    <tr>
                        <th class="px-5 py-3">Community</th>
                        <th class="px-5 py-3">Settlement Type</th>
                        <th class="px-5 py-3">Coordinates</th>
                        <th class="px-5 py-3 text-right">Est. Households</th>
                    </tr>
                </x-slot:head>
                @forelse($communities as $community)
                    <tr>
                        <td class="px-5 py-3 font-medium text-ink dark:text-white">{{ $community->name }}</td>
                        <td class="px-5 py-3"><x-badge variant="power">{{ $community->settlement_type->label() }}</x-badge></td>
                        <td class="px-5 py-3 font-mono text-xs text-muted">{{ $community->latitude }}, {{ $community->longitude }}</td>
                        <td class="px-5 py-3 text-right font-display font-semibold">{{ number_format($community->estimated_households ?? 0) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-5 py-8 text-center text-sm text-muted">No communities recorded in this ward yet.</td>
                    </tr>
                @endforelse
            </x-table>
        </x-card>
    @else
        <x-empty-state
            title="Select State, LGA, and Ward"
            description="Choose a State, Local Government Area, and Ward above to inspect community records."
        />
    @endif
</div>
