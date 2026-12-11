<div>
    <x-page-header
        :title="'Field Visit: ' . ($visit->community?->name ?? 'Community')"
        :subtitle="($visit->state?->name ?? '') . ' > ' . ($visit->lga?->name ?? '') . ' · Visited ' . $visit->visit_date->format('d M Y')"
    >
        <x-slot:actions>
            @if($tenant)
                <x-button variant="secondary" :href="route('tenant.path.field.visits', ['tenantSlug' => $tenant->slug])">
                    All Visits
                </x-button>
                @can('update', $visit)
                    <x-button variant="secondary" :href="route('tenant.path.field.visits.edit', ['tenantSlug' => $tenant->slug, 'visit' => $visit->id])">
                        Edit Visit
                    </x-button>
                @endcan
            @endif
            <x-badge :variant="$visit->visit_status->badgeVariant()" class="px-3 py-1 text-sm">
                {{ $visit->visit_status->label() }}
            </x-badge>
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <x-card title="Field Assessment Findings">
                <dl class="grid gap-4 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-xs text-muted">Collector</dt>
                        <dd class="mt-0.5 font-medium text-ink dark:text-white">{{ $visit->collector?->name }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-muted">Households Counted</dt>
                        <dd class="mt-0.5 font-display text-lg font-bold text-ink dark:text-white">{{ number_format($visit->households_counted ?? 0) }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-muted">Settlement Density / Terrain</dt>
                        <dd class="mt-0.5 text-ink dark:text-white">{{ $visit->settlement_density->label() }} · {{ $visit->terrain->label() }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-muted">Security &amp; Access Road</dt>
                        <dd class="mt-0.5 flex items-center gap-2">
                            <x-badge :variant="$visit->security_status->badgeVariant()">{{ $visit->security_status->label() }}</x-badge>
                            <span class="text-xs text-muted">{{ $visit->access_road->label() }}</span>
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs text-muted">Grid Proximity</dt>
                        <dd class="mt-0.5 text-ink dark:text-white">
                            {{ $visit->has_grid_nearby ? 'Yes (' . ($visit->grid_distance_km ?? '?') . ' km)' : 'No nearby grid' }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs text-muted">Linked Public Report</dt>
                        <dd class="mt-0.5 font-mono text-xs text-ink dark:text-white">
                            {{ $visit->publicReport?->tracking_code ?? 'Proactive Visit' }}
                        </dd>
                    </div>
                    @if($visit->notes)
                        <div class="sm:col-span-2">
                            <dt class="text-xs text-muted">Notes</dt>
                            <dd class="mt-1 rounded-button bg-surface p-3 text-sm text-ink dark:bg-night-800 dark:text-white">{{ $visit->notes }}</dd>
                        </div>
                    @endif
                </dl>
            </x-card>

            @if(!empty($visit->evidence_photos))
                <x-card title="Evidence Photos">
                    <div class="grid gap-3 sm:grid-cols-3">
                        @foreach($visit->evidence_photos as $photoPath)
                            <img src="{{ asset('storage/' . $photoPath) }}" alt="Field evidence" class="h-40 w-full rounded-button object-cover">
                        @endforeach
                    </div>
                </x-card>
            @endif

            <x-card title="Verification History">
                <ul class="space-y-3 text-sm">
                    @forelse($visit->verificationLogs as $log)
                        <li class="flex items-center justify-between border-b border-border pb-2.5 last:border-0 dark:border-night-800">
                            <div>
                                <p class="font-semibold text-ink dark:text-white">{{ $log->action->label() }} ({{ $log->from_status }} to {{ $log->to_status }})</p>
                                @if($log->note)
                                    <p class="text-xs text-muted">{{ $log->note }}</p>
                                @endif
                            </div>
                            <span class="text-xs text-muted">{{ $log->actor?->name }} · {{ $log->created_at?->format('d M Y') }}</span>
                        </li>
                    @empty
                        <li class="text-xs text-muted">No verification logs yet.</li>
                    @endforelse
                </ul>
            </x-card>
        </div>

        <div class="space-y-6">
            <x-card title="Workflow Actions">
                <div class="space-y-3">
                    @if($visit->visit_status->value === 'submitted')
                        @can('verify', $visit)
                            <x-button type="button" class="w-full" x-on:click="$dispatch('open-modal', 'verify-visit-modal')">
                                Verify Visit
                            </x-button>
                            <x-button type="button" variant="danger" class="w-full" x-on:click="$dispatch('open-modal', 'reject-visit-modal')">
                                Reject Visit
                            </x-button>
                        @endcan

                        @if($visit->collector_id === auth()->id())
                            <x-button type="button" variant="secondary" class="w-full" wire:click="recall">
                                Recall to Draft
                            </x-button>
                        @endif
                    @else
                        <p class="text-xs text-muted">Current status: {{ $visit->visit_status->label() }}</p>
                    @endif
                </div>
            </x-card>
        </div>
    </div>

    <x-modal name="verify-visit-modal" title="Verify Field Visit">
        <form wire:submit="verify" class="space-y-4">
            <x-textarea label="Verification Note *" name="verification_note" wire:model="verification_note" required />
            <div class="flex justify-end gap-2">
                <x-button type="button" variant="secondary" x-on:click="$dispatch('close-modal', 'verify-visit-modal')">Cancel</x-button>
                <x-button type="submit">Confirm Verification</x-button>
            </div>
        </form>
    </x-modal>

    <x-modal name="reject-visit-modal" title="Reject Field Visit">
        <form wire:submit="reject" class="space-y-4">
            <x-textarea label="Rejection Reason *" name="rejection_reason" wire:model="rejection_reason" required />
            <div class="flex justify-end gap-2">
                <x-button type="button" variant="secondary" x-on:click="$dispatch('close-modal', 'reject-visit-modal')">Cancel</x-button>
                <x-button type="submit" variant="danger">Confirm Rejection</x-button>
            </div>
        </form>
    </x-modal>
</div>
