<div class="space-y-6">
    <x-page-header
        title="Prioritisation Runs"
        subtitle="Rank assessed communities across 5 transparent criteria for investment planning."
    >
        @if($canCreate)
            <x-slot:actions>
                <a href="{{ $currentTenant ? route('tenant.path.prioritisation.create', ['tenantSlug' => $currentTenant->slug]) : route('prioritisation.create') }}"
                   class="inline-flex items-center justify-center rounded-button bg-power-800 px-4 py-2 text-sm font-medium text-white hover:bg-power-700 transition-colors">
                    New Prioritisation Run
                </a>
            </x-slot:actions>
        @endif
    </x-page-header>

    @if(session('status'))
        <div class="rounded-card border border-power-500/30 bg-power-50 px-4 py-3 text-sm text-power-800 dark:bg-night-800 dark:text-power-100">
            {{ session('status') }}
        </div>
    @endif

    <x-card>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div>
                <label class="mb-1 block text-xs font-medium uppercase tracking-wide text-muted">Search</label>
                <x-input type="text" wire:model.live.debounce.300ms="search" placeholder="Search run name..." />
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium uppercase tracking-wide text-muted">Scope</label>
                <x-select wire:model.live="scopeFilter">
                    <option value="">All Scopes</option>
                    <option value="state">State</option>
                    <option value="lga">LGA</option>
                    <option value="national">National</option>
                </x-select>
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium uppercase tracking-wide text-muted">Status</label>
                <x-select wire:model.live="statusFilter">
                    <option value="">All Statuses</option>
                    <option value="draft">Draft</option>
                    <option value="published">Published</option>
                    <option value="archived">Archived</option>
                </x-select>
            </div>
        </div>
    </x-card>

    @if($runs->isEmpty())
        <x-empty-state
            title="No prioritisation runs yet"
            description="Run a prioritisation to rank communities that have completed assessments, recommendations, and cost estimates."
        />
    @else
        <x-card class="overflow-hidden p-0">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-border text-sm">
                    <thead class="bg-power-50 text-left text-xs font-semibold uppercase tracking-wider text-power-800 dark:bg-night-800 dark:text-power-100">
                        <tr>
                            <th class="px-4 py-3">Run Name</th>
                            <th class="px-4 py-3">Scope</th>
                            <th class="px-4 py-3 text-right">Ranked</th>
                            <th class="px-4 py-3 text-right">Total CAPEX</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Created</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border bg-card dark:bg-night-900">
                        @foreach($runs as $run)
                            <tr class="hover:bg-surface/60 dark:hover:bg-night-800/60">
                                <td class="px-4 py-3 font-medium text-ink dark:text-white">
                                    {{ $run->name }}
                                    @if($run->equity_modifier_enabled)
                                        <span class="ml-1 inline-flex rounded bg-sun-100 px-1.5 py-0.5 text-[11px] font-medium text-sun-600">Equity +{{ number_format((float) $run->equity_boost_value, 1) }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-muted">{{ $run->scope->label() }}</td>
                                <td class="px-4 py-3 text-right font-display font-semibold">{{ number_format($run->total_communities_ranked) }}</td>
                                <td class="px-4 py-3 text-right font-display font-semibold">{{ \App\Support\Money::formatNaira((float) $run->total_capex) }}</td>
                                <td class="px-4 py-3">
                                    <x-badge :variant="$run->status->badgeVariant()">{{ $run->status->label() }}</x-badge>
                                </td>
                                <td class="px-4 py-3 text-xs text-muted">
                                    {{ $run->created_at?->format('Y-m-d') }}
                                </td>
                                <td class="px-4 py-3 text-right space-x-2">
                                    <a href="{{ $currentTenant ? route('tenant.path.prioritisation.show', ['tenantSlug' => $currentTenant->slug, 'run' => $run->id]) : route('prioritisation.show', ['run' => $run->id]) }}"
                                       class="font-medium text-power-700 hover:text-power-800 dark:text-power-100">
                                        View
                                    </a>
                                    @if($run->status === \App\Enums\PrioritisationStatus::Draft && auth()->user()?->can('publish', $run))
                                        <button type="button" wire:click="publishRun({{ $run->id }})" class="font-medium text-sky hover:underline">
                                            Publish
                                        </button>
                                    @endif
                                    @if($run->status !== \App\Enums\PrioritisationStatus::Archived && auth()->user()?->can('publish', $run))
                                        <button type="button" wire:click="archiveRun({{ $run->id }})" class="font-medium text-muted hover:text-danger">
                                            Archive
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-border px-4 py-3">
                {{ $runs->links() }}
            </div>
        </x-card>
    @endif
</div>
