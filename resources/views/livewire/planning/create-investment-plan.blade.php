<div class="space-y-6">
    <x-page-header
        title="Create Investment Plan"
        subtitle="Select a prioritisation run and optional budget cap to generate a phased electrification plan."
    />

    <form wire:submit="submit" class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <x-card class="lg:col-span-2 space-y-4">
            <div>
                <label class="mb-1 block text-sm font-medium text-ink dark:text-white">Plan Name</label>
                <x-input type="text" wire:model="name" required />
                @error('name') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-sm font-medium text-ink dark:text-white">Plan Year</label>
                    <x-input type="number" wire:model="planYear" min="2024" max="2050" required />
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-ink dark:text-white">Default Funding Source</label>
                    <x-select wire:model="fundingSource">
                        @foreach($fundingSources as $src)
                            <option value="{{ $src->value }}">{{ $src->label() }}</option>
                        @endforeach
                    </x-select>
                </div>
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium text-ink dark:text-white">Source Prioritisation Run</label>
                <x-select wire:model.live="runId" required>
                    <option value="">Select a run...</option>
                    @foreach($runs as $run)
                        <option value="{{ $run->id }}">
                            {{ $run->name }} ({{ $run->total_communities_ranked }} communities · {{ \App\Support\Money::formatNaira((float) $run->total_capex) }})
                        </option>
                    @endforeach
                </x-select>
                @error('runId') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium text-ink dark:text-white">Budget Cap (NGN, Optional)</label>
                <x-input type="number" step="1000" wire:model.live.debounce.300ms="budgetCap" placeholder="Leave empty to include all ranked communities" />
                <p class="mt-1 text-xs text-muted">If set, communities are selected in priority rank order until the budget cap is exhausted.</p>
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium text-ink dark:text-white">Notes (Optional)</label>
                <x-textarea wire:model="notes" rows="3" />
            </div>
        </x-card>

        <x-card class="space-y-4 h-fit">
            <h3 class="font-display text-base font-semibold text-ink dark:text-white">Selection Preview</h3>
            <div class="rounded-card bg-power-50 p-4 space-y-2 dark:bg-night-800">
                <div>
                    <p class="text-xs uppercase tracking-wider text-muted">Communities Selected</p>
                    <p class="font-display text-3xl font-bold text-power-800 dark:text-power-100">{{ number_format($previewCount) }}</p>
                </div>
                <div class="pt-2 border-t border-border">
                    <p class="text-xs uppercase tracking-wider text-muted">Projected CAPEX</p>
                    <p class="font-display text-xl font-bold text-ink dark:text-white">{{ \App\Support\Money::formatNaira($previewCapex) }}</p>
                </div>
            </div>
            <button type="submit"
                    class="w-full rounded-button bg-power-800 px-4 py-2.5 text-sm font-semibold text-white hover:bg-power-700 transition-colors">
                Create Investment Plan
            </button>
        </x-card>
    </form>
</div>
