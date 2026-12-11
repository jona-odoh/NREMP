<div>
    <x-page-header
        title="Cost Templates &amp; Unit Pricing"
        subtitle="Manage state unit prices (NGN), price year, and inflation index. Every save creates a new audited version."
    />

    <div class="grid gap-6 lg:grid-cols-3">
        <x-card title="Active Template Pricing" class="lg:col-span-2">
            @if(!$canEdit)
                <p class="mb-4 rounded-button bg-surface p-3 text-xs text-muted dark:bg-night-800">
                    Read-only view. Only State Admin, Energy Analyst, or Federal Super Admin can update cost templates.
                </p>
            @endif

            <form wire:submit="save" class="space-y-5">
                <div class="grid gap-4 sm:grid-cols-3">
                    <x-input label="Template Name *" name="name" wire:model="name" :disabled="!$canEdit" required />
                    <x-input label="Price Year *" name="price_year" type="number" wire:model="price_year" :disabled="!$canEdit" required />
                    <x-input label="Inflation Index *" name="inflation_index" type="number" step="0.001" wire:model="inflation_index" :disabled="!$canEdit" required />
                </div>

                <x-table>
                    <x-slot:head>
                        <tr>
                            <th class="px-3 py-2.5">Component</th>
                            <th class="px-3 py-2.5">Unit</th>
                            <th class="px-3 py-2.5">Unit Price (NGN)</th>
                        </tr>
                    </x-slot:head>
                    @foreach($items as $idx => $item)
                        <tr>
                            <td class="px-3 py-2.5 text-xs font-semibold text-ink dark:text-white">{{ $item['label'] }}</td>
                            <td class="px-3 py-2.5 text-xs text-muted">{{ $item['unit'] }}</td>
                            <td class="px-3 py-2.5">
                                <input type="number" step="1000" min="0" wire:model="items.{{ $idx }}.unit_price" @disabled(!$canEdit) class="w-36 rounded-button border border-border bg-card px-2.5 py-1 text-xs font-display dark:border-night-700 dark:bg-night-800">
                            </td>
                        </tr>
                    @endforeach
                </x-table>

                @if($canEdit)
                    <x-textarea label="Change Reason (Required) *" name="change_reason" wire:model="change_reason" placeholder="Document market price update or FX adjustment..." required />
                    <x-button type="submit" variant="accent">Save New Template Version</x-button>
                @endif
            </form>
        </x-card>

        <x-card title="Version History" :padding="false">
            <ul class="divide-y divide-border p-4 text-xs dark:divide-night-800">
                @forelse($history as $row)
                    <li class="py-3">
                        <div class="flex items-center justify-between">
                            <span class="font-semibold text-ink dark:text-white">{{ $row->name }} ({{ $row->price_year }})</span>
                            <x-badge :variant="$row->is_active ? 'success' : 'neutral'">{{ $row->is_active ? 'Active' : 'Archived' }}</x-badge>
                        </div>
                        <p class="mt-1 text-muted">Index: {{ $row->inflation_index }} · {{ $row->editor?->name ?? 'System' }}</p>
                        @if($row->change_reason)
                            <p class="mt-0.5 text-muted">{{ $row->change_reason }}</p>
                        @endif
                    </li>
                @empty
                    <li class="py-4 text-muted">Using Federal 2026 baseline template.</li>
                @endforelse
            </ul>
        </x-card>
    </div>
</div>
