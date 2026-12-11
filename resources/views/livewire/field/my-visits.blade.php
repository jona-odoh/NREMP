<div x-data="{
         tenantSlug: '{{ $tenant?->slug ?? 'national' }}',
         userId: {{ auth()->id() ?? 0 }},
         localDrafts: [],
         syncing: false,
         syncMessage: '',
         syncConflicts: [],
         loadLocal() {
             if (window.rempFieldDrafts) {
                 this.localDrafts = window.rempFieldDrafts.listLocalDrafts(this.tenantSlug, this.userId);
             }
         },
         async syncAll() {
             if (!window.rempFieldDrafts) return;
             this.syncing = true;
             this.syncMessage = '';
             this.syncConflicts = [];
             try {
                 const csrf = document.querySelector('meta[name=csrf-token]')?.content || '';
                 const res = await window.rempFieldDrafts.syncAllLocalDrafts(this.tenantSlug, this.userId, csrf);
                 this.syncMessage = `Synced ${res.synced || 0} draft(s).`;
                 this.syncConflicts = res.conflicts || [];
                 this.loadLocal();
                 $wire.$refresh();
             } catch (e) {
                 this.syncMessage = 'Sync failed. Please check your connection.';
             } finally {
                 this.syncing = false;
             }
         }
     }"
     x-init="loadLocal()">
    <x-page-header
        title="Field Visits &amp; Offline Drafts"
        subtitle="Track on-site community visits, resume local drafts, and sync offline field records."
    >
        <x-slot:actions>
            @if($tenant)
                <x-button variant="secondary" :href="route('tenant.path.field.import', ['tenantSlug' => $tenant->slug])">
                    Bulk Excel Import
                </x-button>
                <x-button variant="accent" :href="route('tenant.path.field.visits.create', ['tenantSlug' => $tenant->slug])">
                    New Field Visit
                </x-button>
            @endif
        </x-slot:actions>
    </x-page-header>

    <!-- My Drafts (Local + Server) -->
    <x-card title="My Drafts &amp; Offline Sync" class="mb-6">
        <x-slot:header>
            <x-button type="button" size="sm" @click="syncAll()" ::disabled="syncing">
                <span x-show="!syncing">Sync All Drafts</span>
                <span x-show="syncing" style="display: none;">Syncing...</span>
            </x-button>
        </x-slot:header>

        <p x-show="syncMessage" x-text="syncMessage" style="display: none;" class="mb-3 rounded-button bg-power-50 px-3 py-2 text-xs font-medium text-power-800 dark:bg-power-900/40 dark:text-power-100"></p>

        <template x-if="syncConflicts.length > 0">
            <div class="mb-4 space-y-2">
                <template x-for="c in syncConflicts" :key="c.draft_key">
                    <div class="rounded-button border border-danger/40 bg-danger/10 px-4 py-3 text-xs text-danger">
                        <p class="font-semibold" x-text="c.message"></p>
                    </div>
                </template>
            </div>
        </template>

        <div class="space-y-3">
            @foreach($serverDrafts as $draft)
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-button border border-border bg-surface px-4 py-3 text-sm dark:border-night-700 dark:bg-night-800">
                    <div>
                        <p class="font-semibold text-ink dark:text-white">
                            {{ $draft->community?->name ?? 'Unselected Community' }}
                            <x-badge :variant="$draft->sync_status->badgeVariant()" class="ml-2">{{ $draft->sync_status->label() }}</x-badge>
                        </p>
                        @if($draft->conflict_data && isset($draft->conflict_data['message']))
                            <p class="mt-1 text-xs font-medium text-danger">{{ $draft->conflict_data['message'] }}</p>
                        @endif
                    </div>
                    <div class="flex flex-wrap gap-2">
                        @if($draft->conflict_data && isset($draft->conflict_data['verified_visit_id']) && $tenant)
                            <x-button size="sm" variant="secondary" :href="route('tenant.path.field.visits.show', ['tenantSlug' => $tenant->slug, 'visit' => $draft->conflict_data['verified_visit_id']])">
                                View Verified Visit
                            </x-button>
                        @endif
                        @if($tenant)
                            <x-button size="sm" :href="route('tenant.path.field.visits.create', ['tenantSlug' => $tenant->slug]) . '?draft=' . $draft->draft_key">
                                Resume
                            </x-button>
                        @endif
                        <x-button size="sm" variant="danger" wire:click="discardDraft({{ $draft->id }})">
                            Discard Draft
                        </x-button>
                    </div>
                </div>
            @endforeach

            <template x-if="localDrafts.length > 0">
                <div class="space-y-2">
                    <p class="text-xs font-semibold uppercase tracking-wider text-muted">Saved in Local Browser Storage</p>
                    <template x-for="ld in localDrafts" :key="ld.draft_key">
                        <div class="flex items-center justify-between rounded-button border border-dashed border-border bg-card px-4 py-2.5 text-xs dark:border-night-700 dark:bg-night-900">
                            <span x-text="'Local Draft ' + ld.draft_key.slice(0, 8) + ' · Updated ' + ld.updated_at"></span>
                            <x-badge variant="warning">Local Only</x-badge>
                        </div>
                    </template>
                </div>
            </template>

            @if($serverDrafts->isEmpty())
                <p x-show="localDrafts.length === 0" class="text-xs text-muted">No pending offline or server drafts.</p>
            @endif
        </div>
    </x-card>

    <!-- Filters -->
    <x-card class="mb-6">
        <div class="grid gap-4 sm:grid-cols-3">
            <x-select label="Visit Status" name="status" wire:model.live="status">
                <option value="">All Statuses</option>
                @foreach($statuses as $st)
                    <option value="{{ $st->value }}">{{ $st->label() }}</option>
                @endforeach
            </x-select>
            <x-input label="From Date" name="date_from" type="date" wire:model.live="date_from" />
            <x-input label="To Date" name="date_to" type="date" wire:model.live="date_to" />
        </div>
    </x-card>

    <!-- Visits Table -->
    @if($visits->isEmpty())
        <x-empty-state
            title="No Field Visits Recorded"
            description="Start a new field visit or bulk-import completed Excel field sheets."
        />
    @else
        <x-table>
            <x-slot:head>
                <tr>
                    <th class="px-5 py-3.5">Community</th>
                    <th class="px-5 py-3.5">LGA</th>
                    <th class="px-5 py-3.5">Visit Date</th>
                    <th class="px-5 py-3.5">Collector</th>
                    <th class="px-5 py-3.5">Status</th>
                    <th class="px-5 py-3.5 text-right">Actions</th>
                </tr>
            </x-slot:head>
            @foreach($visits as $visit)
                <tr class="hover:bg-surface/60 dark:hover:bg-night-800/40">
                    <td class="px-5 py-3.5 font-medium text-ink dark:text-white">{{ $visit->community?->name }}</td>
                    <td class="px-5 py-3.5 text-xs text-muted">{{ $visit->lga?->name }}</td>
                    <td class="px-5 py-3.5 text-xs text-muted">{{ $visit->visit_date->format('d M Y') }}</td>
                    <td class="px-5 py-3.5 text-xs text-ink dark:text-white/80">{{ $visit->collector?->name }}</td>
                    <td class="px-5 py-3.5">
                        <x-badge :variant="$visit->visit_status->badgeVariant()">{{ $visit->visit_status->label() }}</x-badge>
                    </td>
                    <td class="px-5 py-3.5 text-right">
                        <div class="flex justify-end gap-2">
                            @if($tenant)
                                <x-button size="sm" variant="secondary" :href="route('tenant.path.field.visits.show', ['tenantSlug' => $tenant->slug, 'visit' => $visit->id])">
                                    View
                                </x-button>
                                @if($visit->visit_status->value === 'draft' && auth()->user()?->can('update', $visit))
                                    <x-button size="sm" variant="secondary" :href="route('tenant.path.field.visits.edit', ['tenantSlug' => $tenant->slug, 'visit' => $visit->id])">
                                        Edit
                                    </x-button>
                                    <x-button size="sm" wire:click="submitDraftVisit({{ $visit->id }})">
                                        Submit
                                    </x-button>
                                @endif
                            @endif
                        </div>
                    </td>
                </tr>
            @endforeach
        </x-table>

        <div class="mt-4">
            {{ $visits->links() }}
        </div>
    @endif
</div>
