<div>
    <x-page-header
        title="Assessment Parameters"
        subtitle="Configure distribution loss margin and settlement coincidence factors. Every update creates an audited version."
    />

    <div class="grid gap-6 lg:grid-cols-3">
        <x-card title="Active Parameters" class="lg:col-span-1">
            @if(!$canEdit)
                <p class="mb-4 rounded-button bg-surface p-3 text-xs text-muted dark:bg-night-800">
                    Read-only view. Only State Admin, Energy Analyst, or Federal Super Admin can modify calculation parameters.
                </p>
            @endif

            <form wire:submit="save" class="space-y-4">
                <div>
                    <label class="flex justify-between text-xs font-medium">
                        <span>Distribution Loss Margin</span>
                        <span class="font-display font-bold">{{ round($distribution_loss_margin * 100, 1) }}%</span>
                    </label>
                    <input type="range" min="0" max="0.30" step="0.01" wire:model.live="distribution_loss_margin" @disabled(!$canEdit) class="mt-1 w-full accent-power-800">
                </div>

                @foreach([
                    ['field' => 'coincidence_factor_dense', 'label' => 'Coincidence Factor (Dense)'],
                    ['field' => 'coincidence_factor_dispersed', 'label' => 'Coincidence Factor (Dispersed)'],
                    ['field' => 'coincidence_factor_clustered', 'label' => 'Coincidence Factor (Clustered)'],
                    ['field' => 'coincidence_factor_default', 'label' => 'Coincidence Factor (Default)'],
                ] as $slider)
                    <div>
                        <label class="flex justify-between text-xs font-medium">
                            <span>
                                {{ $slider['label'] }}
                                <x-info-tooltip text="Accounts for not all appliances running at once — 0.6 means 60% run at peak." label="Coincidence factor help" />
                            </span>
                            <span class="font-display font-bold">{{ number_format($this->{$slider['field']}, 2) }}</span>
                        </label>
                        <input type="range" min="0.30" max="0.95" step="0.01" wire:model.live="{{ $slider['field'] }}" @disabled(!$canEdit) class="mt-1 w-full accent-power-800">
                    </div>
                @endforeach

                @if($canEdit)
                    <x-textarea label="Change Reason (Required) *" name="change_reason" wire:model="change_reason" placeholder="Document engineering rationale for parameter adjustment..." required />
                    <x-button type="submit" variant="accent" class="w-full">Save New Parameter Version</x-button>
                @endif
            </form>
        </x-card>

        <div class="lg:col-span-2">
            <x-card title="Parameter Change Audit History" :padding="false">
                <x-table class="border-0 shadow-none">
                    <x-slot:head>
                        <tr>
                            <th class="px-4 py-3">Date</th>
                            <th class="px-4 py-3">Loss</th>
                            <th class="px-4 py-3">CF (Dense/Disp/Clust)</th>
                            <th class="px-4 py-3">Changed By</th>
                            <th class="px-4 py-3">Reason</th>
                            <th class="px-4 py-3">Status</th>
                        </tr>
                    </x-slot:head>
                    @forelse($history as $row)
                        <tr>
                            <td class="px-4 py-3 text-xs text-muted">{{ $row->created_at?->format('d M Y') }}</td>
                            <td class="px-4 py-3 font-display text-xs font-semibold">{{ ((float) $row->distribution_loss_margin) * 100 }}%</td>
                            <td class="px-4 py-3 font-display text-xs">{{ $row->coincidence_factor_dense }} / {{ $row->coincidence_factor_dispersed }} / {{ $row->coincidence_factor_clustered }}</td>
                            <td class="px-4 py-3 text-xs">{{ $row->editor?->name ?? 'System' }}</td>
                            <td class="px-4 py-3 text-xs text-muted">{{ $row->change_reason ?? '-' }}</td>
                            <td class="px-4 py-3">
                                <x-badge :variant="$row->is_active ? 'success' : 'neutral'">{{ $row->is_active ? 'Active' : 'Archived' }}</x-badge>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-6 text-center text-xs text-muted">Using federal defaults (Loss 10%, CF Dense 0.75, Dispersed 0.60, Clustered 0.70).</td></tr>
                    @endforelse
                </x-table>
            </x-card>
        </div>
    </div>
</div>
