<div class="space-y-6">
    <x-page-header
        title="Reports &amp; Exports Hub"
        subtitle="Generate official PDF dossiers, LGA/State/National investment reports, and anonymised partner pipeline spreadsheets."
    />

    @if(session('status'))
        <div class="rounded-card border border-power-500/30 bg-power-50 px-4 py-3 text-sm text-power-800 dark:bg-night-800 dark:text-power-100">
            {{ session('status') }}
        </div>
    @endif

    <div class="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
        <!-- 1. Community Dossier -->
        <x-card class="flex flex-col justify-between space-y-4">
            <div class="space-y-3">
                <span class="text-xs font-semibold uppercase tracking-wider text-power-700">PDF Dossier</span>
                <h3 class="font-display text-lg font-semibold text-ink dark:text-white">Community Dossier</h3>
                <p class="text-xs text-muted">Full community assessment, recommendation, CAPEX estimate, and prioritisation standing.</p>
                <x-select wire:model="communityId">
                    <option value="">Select Community...</option>
                    @foreach($communities as $c)
                        <option value="{{ $c->id }}">{{ $c->name }}</option>
                    @endforeach
                </x-select>
                @error('communityId') <p class="text-xs text-danger">{{ $message }}</p> @enderror
            </div>
            <x-button type="button" wire:click="generateCommunityDossier" variant="primary" class="w-full">
                Generate PDF Dossier
            </x-button>
        </x-card>

        <!-- 2. LGA Report -->
        <x-card class="flex flex-col justify-between space-y-4">
            <div class="space-y-3">
                <span class="text-xs font-semibold uppercase tracking-wider text-power-700">PDF / Excel</span>
                <h3 class="font-display text-lg font-semibold text-ink dark:text-white">LGA Electrification Report</h3>
                <p class="text-xs text-muted">Ranked community summary and total CAPEX requirements for a single LGA.</p>
                <x-select wire:model="lgaId">
                    <option value="">Select LGA...</option>
                    @foreach($lgas as $lga)
                        <option value="{{ $lga->id }}">{{ $lga->name }}</option>
                    @endforeach
                </x-select>
                <x-select wire:model="lgaFormat">
                    <option value="pdf">PDF Document</option>
                    <option value="xlsx">Excel Workbook (.xlsx)</option>
                </x-select>
                @error('lgaId') <p class="text-xs text-danger">{{ $message }}</p> @enderror
            </div>
            <x-button type="button" wire:click="generateLgaReport" variant="primary" class="w-full">
                Generate LGA Report
            </x-button>
        </x-card>

        <!-- 3. State Investment Report -->
        <x-card class="flex flex-col justify-between space-y-4">
            <div class="space-y-3">
                <span class="text-xs font-semibold uppercase tracking-wider text-power-700">PDF / Excel</span>
                <h3 class="font-display text-lg font-semibold text-ink dark:text-white">State Investment Report</h3>
                <p class="text-xs text-muted">Executive summary, LGA breakdown, and ranked priority list for state-level investment.</p>
                <x-select wire:model="stateRunId">
                    <option value="">Latest State Run</option>
                    @foreach($stateRuns as $run)
                        <option value="{{ $run->id }}">{{ $run->name }}</option>
                    @endforeach
                </x-select>
                <x-select wire:model="stateFormat">
                    <option value="pdf">PDF Document</option>
                    <option value="xlsx">Excel Workbook (.xlsx)</option>
                </x-select>
            </div>
            <x-button type="button" wire:click="generateStateInvestmentReport" variant="primary" class="w-full">
                Generate State Report
            </x-button>
        </x-card>

        <!-- 4. National Priority Report (Federal Only) -->
        @if($isSuperAdmin)
            <x-card class="flex flex-col justify-between space-y-4 border-sun-500/40">
                <div class="space-y-3">
                    <span class="text-xs font-semibold uppercase tracking-wider text-sun-600">Federal Only · PDF / Excel</span>
                    <h3 class="font-display text-lg font-semibold text-ink dark:text-white">National Priority Report</h3>
                    <p class="text-xs text-muted">National Top 500 ranked communities and 37-State ranking summary.</p>
                    <x-select wire:model="nationalRunId">
                        <option value="">Latest National Run</option>
                        @foreach($nationalRuns as $run)
                            <option value="{{ $run->id }}">{{ $run->name }}</option>
                        @endforeach
                    </x-select>
                    <x-select wire:model="nationalFormat">
                        <option value="pdf">PDF Document</option>
                        <option value="xlsx">Excel Workbook (.xlsx)</option>
                    </x-select>
                </div>
                <x-button type="button" wire:click="generateNationalReport" variant="primary" class="w-full">
                    Generate National Report
                </x-button>
            </x-card>
        @endif

        <!-- 5. Anonymised Partner Pipeline -->
        <x-card class="flex flex-col justify-between space-y-4">
            <div class="space-y-3">
                <span class="text-xs font-semibold uppercase tracking-wider text-sky">Anonymised · Excel / CSV Only</span>
                <h3 class="font-display text-lg font-semibold text-ink dark:text-white">Partner / Donor Pipeline</h3>
                <p class="text-xs text-muted">
                    Strict anonymised export for development partners and mini-grid developers. Excludes all personal reporter, collector, and verifier data.
                </p>
                <x-select wire:model="partnerRunId">
                    <option value="">Latest Run</option>
                    @foreach($stateRuns as $run)
                        <option value="{{ $run->id }}">{{ $run->name }}</option>
                    @endforeach
                </x-select>
                <x-select wire:model="partnerFormat">
                    <option value="xlsx">Excel Workbook (.xlsx)</option>
                    <option value="csv">CSV File (.csv)</option>
                </x-select>
                <label class="flex items-start gap-2 text-xs text-ink dark:text-white">
                    <input type="checkbox" wire:model="partnerAnonymisationConfirmed" class="mt-0.5 rounded border-border text-power-800" />
                    <span>I confirm this export is for external partners and contains no personal contact data.</span>
                </label>
                @error('partnerAnonymisationConfirmed') <p class="text-xs text-danger">{{ $message }}</p> @enderror
            </div>
            <x-button type="button" wire:click="generatePartnerPipeline" variant="primary" class="w-full">
                Export Anonymised Pipeline
            </x-button>
        </x-card>
    </div>

    <x-card class="overflow-hidden p-0">
        <div class="border-b border-border px-4 py-3">
            <h3 class="font-display text-base font-semibold text-ink dark:text-white">Recent Report Exports</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-border text-sm">
                <thead class="bg-power-50 text-left text-xs font-semibold uppercase tracking-wider text-power-800 dark:bg-night-800 dark:text-power-100">
                    <tr>
                        <th class="px-4 py-3">Report Type</th>
                        <th class="px-4 py-3">Scope</th>
                        <th class="px-4 py-3">Format</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Generated</th>
                        <th class="px-4 py-3 text-right">Download</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border bg-card dark:bg-night-900">
                    @forelse($recentExports as $exp)
                        <tr>
                            <td class="px-4 py-3 font-medium text-ink dark:text-white">{{ $exp->report_type->label() }}</td>
                            <td class="px-4 py-3 text-muted">{{ $exp->scope_name }}</td>
                            <td class="px-4 py-3 uppercase text-xs font-semibold">{{ $exp->file_format->value }}</td>
                            <td class="px-4 py-3">
                                <x-badge :variant="$exp->status === \App\Enums\ReportExportStatus::Completed ? 'success' : ($exp->status === \App\Enums\ReportExportStatus::Failed ? 'danger' : 'warning')">
                                    {{ $exp->status->label() }}
                                </x-badge>
                            </td>
                            <td class="px-4 py-3 text-xs text-muted">{{ $exp->created_at?->format('Y-m-d H:i') }}</td>
                            <td class="px-4 py-3 text-right">
                                @if($exp->status === \App\Enums\ReportExportStatus::Completed && isset($downloadUrls[$exp->id]))
                                    <a href="{{ $downloadUrls[$exp->id] }}" class="font-medium text-power-700 hover:underline dark:text-power-100">
                                        Download (Signed)
                                    </a>
                                @else
                                    <span class="text-xs text-muted">{{ $exp->error_message ? 'Failed' : 'Pending' }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-6 text-center text-muted">No reports generated yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-card>
</div>
