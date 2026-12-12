<div class="space-y-6">
    <x-page-header
        title="Investment Plans"
        subtitle="Phased electrification investment plans generated from prioritisation runs."
    >
        @if($canCreate)
            <x-slot:actions>
                <a href="{{ $currentTenant ? route('tenant.path.plans.create', ['tenantSlug' => $currentTenant->slug]) : route('plans.create') }}"
                   class="inline-flex items-center justify-center rounded-button bg-power-800 px-4 py-2 text-sm font-medium text-white hover:bg-power-700 transition-colors">
                    Create Investment Plan
                </a>
            </x-slot:actions>
        @endif
    </x-page-header>

    <x-card>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <x-input type="text" wire:model.live.debounce.300ms="search" placeholder="Search plan name..." />
            <x-select wire:model.live="statusFilter">
                <option value="">All Statuses</option>
                <option value="draft">Draft</option>
                <option value="approved">Approved</option>
                <option value="published">Published</option>
                <option value="archived">Archived</option>
            </x-select>
        </div>
    </x-card>

    @if($plans->isEmpty())
        <x-empty-state
            title="No investment plans yet"
            description="Create a phased investment plan from a completed prioritisation run with an optional budget cap."
        />
    @else
        <x-card class="overflow-hidden p-0">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-border text-sm">
                    <thead class="bg-power-50 text-left text-xs font-semibold uppercase tracking-wider text-power-800 dark:bg-night-800 dark:text-power-100">
                        <tr>
                            <th class="px-4 py-3">Plan Name</th>
                            <th class="px-4 py-3">Year</th>
                            <th class="px-4 py-3 text-right">Selected</th>
                            <th class="px-4 py-3 text-right">Households</th>
                            <th class="px-4 py-3 text-right">Total CAPEX</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border bg-card dark:bg-night-900">
                        @foreach($plans as $plan)
                            <tr class="hover:bg-surface/60 dark:hover:bg-night-800/60">
                                <td class="px-4 py-3 font-medium text-ink dark:text-white">{{ $plan->name }}</td>
                                <td class="px-4 py-3 font-display">{{ $plan->plan_year }}</td>
                                <td class="px-4 py-3 text-right font-display">{{ number_format($plan->total_selected) }}</td>
                                <td class="px-4 py-3 text-right font-display">{{ number_format($plan->total_households) }}</td>
                                <td class="px-4 py-3 text-right font-display font-semibold">{{ \App\Support\Money::formatNaira((float) $plan->total_capex) }}</td>
                                <td class="px-4 py-3"><x-badge :variant="$plan->status->badgeVariant()">{{ $plan->status->label() }}</x-badge></td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ $currentTenant ? route('tenant.path.plans.show', ['tenantSlug' => $currentTenant->slug, 'plan' => $plan->id]) : route('plans.show', ['plan' => $plan->id]) }}"
                                       class="font-medium text-power-700 hover:text-power-800 dark:text-power-100">
                                        View Plan
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-border px-4 py-3">
                {{ $plans->links() }}
            </div>
        </x-card>
    @endif
</div>
