<?php

namespace App\Services;

use App\Enums\AssessmentStatus;
use App\Enums\RecommendationStatus;
use App\Enums\ReportExportFormat;
use App\Enums\ReportExportStatus;
use App\Enums\ReportExportType;
use App\Enums\VisitStatus;
use App\Exports\LgaReportExport;
use App\Exports\NationalPriorityExport;
use App\Exports\PartnerPipelineExport;
use App\Exports\StateInvestmentExport;
use App\Jobs\GenerateReport;
use App\Models\Assessment;
use App\Models\Community;
use App\Models\FieldVisit;
use App\Models\InvestmentPlan;
use App\Models\Lga;
use App\Models\PrioritisationEntry;
use App\Models\PrioritisationRun;
use App\Models\Recommendation;
use App\Models\ReportExport;
use App\Models\State;
use App\Models\Tenant;
use App\Models\User;
use App\Scopes\TenantScope;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;
use Throwable;

class ReportService
{
    /**
     * Queues (or synchronously generates) a ReportExport record.
     *
     * @param  array<string, mixed>  $params
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function queueExport(
        User $actor,
        ReportExportType $type,
        ReportExportFormat $format,
        ?int $scopeId = null,
        array $params = [],
        bool $sync = false,
    ): ReportExport {
        if (! Gate::forUser($actor)->allows('generate', [ReportExport::class, $type])) {
            throw new AuthorizationException('You are not authorized to generate this report type.');
        }

        if ($type === ReportExportType::PartnerPipeline) {
            if ($format === ReportExportFormat::Pdf) {
                throw ValidationException::withMessages([
                    'file_format' => 'Partner Pipeline export is available in Excel (xlsx) or CSV format only.',
                ]);
            }
            if (empty($params['anonymisation_confirmed'])) {
                throw ValidationException::withMessages([
                    'anonymisation_confirmed' => 'You must confirm that the Partner Pipeline export contains no personal data.',
                ]);
            }
        }

        $tenantId = $type === ReportExportType::NationalPriorityReport
            ? null
            : ($actor->tenant_id ?? (isset($params['tenant_id']) ? (int) $params['tenant_id'] : null));

        $scopeName = $this->resolveScopeName($type, $scopeId, $tenantId);

        $export = ReportExport::withoutGlobalScope(TenantScope::class)->create([
            'tenant_id' => $tenantId,
            'report_type' => $type,
            'scope_id' => $scopeId,
            'scope_name' => $scopeName,
            'file_format' => $format,
            'parameters_snapshot' => $params,
            'generated_by' => $actor->id,
            'status' => ReportExportStatus::Queued,
        ]);

        activity('report_exports')
            ->causedBy($actor)
            ->performedOn($export)
            ->withProperties([
                'tenant_id' => $export->tenant_id,
                'report_type' => $type->value,
                'file_format' => $format->value,
                'scope_id' => $scopeId,
            ])
            ->log('Report export requested');

        if ($sync || config('queue.default') === 'sync') {
            return $this->processExport($export);
        }

        GenerateReport::dispatch($export->id);

        return $export;
    }

    /**
     * Generates the actual PDF, XLSX, or CSV file on the public disk and updates ReportExport status.
     */
    public function processExport(ReportExport $export): ReportExport
    {
        try {
            $tenantSlug = 'national';
            $tenantName = 'Federal Energy Planning Portal';

            if ($export->tenant_id !== null) {
                $tenant = Tenant::query()->find($export->tenant_id);
                if ($tenant !== null) {
                    $tenantSlug = $tenant->slug;
                    $tenantName = $tenant->name;
                }
            }

            $timestamp = now()->format('Ymd-His');
            $slugName = Str::slug($export->report_type->value.'-'.$export->scope_name);
            $ext = $export->file_format->value;
            $relativePath = "{$tenantSlug}/reports/{$slugName}-{$timestamp}-{$export->id}.{$ext}";

            match ($export->report_type) {
                ReportExportType::CommunityDossier => $this->generateCommunityDossier($export, $relativePath, $tenantName),
                ReportExportType::LgaReport => $this->generateLgaReport($export, $relativePath, $tenantName),
                ReportExportType::StateInvestmentReport => $this->generateStateInvestmentReport($export, $relativePath, $tenantName),
                ReportExportType::NationalPriorityReport => $this->generateNationalPriorityReport($export, $relativePath),
                ReportExportType::PartnerPipeline => $this->generatePartnerPipeline($export, $relativePath),
            };

            $export->update([
                'file_path' => $relativePath,
                'status' => ReportExportStatus::Completed,
                'error_message' => null,
            ]);
        } catch (Throwable $e) {
            $export->update([
                'status' => ReportExportStatus::Failed,
                'error_message' => Str::limit($e->getMessage(), 500),
            ]);
        }

        return $export->fresh() ?? $export;
    }

    /**
     * Generates a 1-hour signed download URL for a completed ReportExport.
     */
    public function signedDownloadUrl(ReportExport $export): string
    {
        return URL::temporarySignedRoute(
            'reports.exports.download',
            now()->addHour(),
            ['export' => $export->id],
        );
    }

    private function generateCommunityDossier(ReportExport $export, string $relativePath, string $tenantName): void
    {
        $community = Community::withoutGlobalScope(TenantScope::class)
            ->with(['state', 'lga', 'ward'])
            ->findOrFail($export->scope_id);

        $assessment = Assessment::withoutGlobalScope(TenantScope::class)
            ->where('community_id', $community->id)
            ->whereIn('status', [AssessmentStatus::Approved->value, AssessmentStatus::Calculated->value])
            ->latest('id')
            ->first();

        $recommendation = Recommendation::withoutGlobalScope(TenantScope::class)
            ->where('community_id', $community->id)
            ->whereIn('status', [RecommendationStatus::Approved->value, RecommendationStatus::Generated->value])
            ->with('activeCostEstimate')
            ->latest('id')
            ->first();

        $costEstimate = $recommendation?->activeCostEstimate;

        $latestVisit = FieldVisit::withoutGlobalScope(TenantScope::class)
            ->where('community_id', $community->id)
            ->where('visit_status', VisitStatus::Verified->value)
            ->latest('visit_date')
            ->first();

        $latestEntry = PrioritisationEntry::query()
            ->where('community_id', $community->id)
            ->latest('id')
            ->first();

        $pdf = Pdf::loadView('reports.pdf.community-dossier', [
            'community' => $community,
            'assessment' => $assessment,
            'recommendation' => $recommendation,
            'costEstimate' => $costEstimate,
            'latestVisit' => $latestVisit,
            'latestEntry' => $latestEntry,
            'tenantName' => $tenantName,
            'generatedAt' => now()->format('Y-m-d H:i'),
        ])->setPaper('a4');

        Storage::disk('public')->put($relativePath, $pdf->output());
    }

    private function generateLgaReport(ReportExport $export, string $relativePath, string $tenantName): void
    {
        $lga = Lga::withoutGlobalScope(TenantScope::class)->with('state')->findOrFail($export->scope_id);

        $entries = $this->resolveLatestEntriesQuery($export->tenant_id)
            ->where('lga_id', $lga->id)
            ->orderBy('rank')
            ->get();

        $rankedRows = [];
        $totalHh = 0;
        $totalBen = 0;
        $totalDemand = 0.0;
        $totalCapex = 0.0;

        foreach ($entries as $idx => $entry) {
            $totalHh += $entry->households;
            $totalBen += $entry->beneficiaries;
            $totalDemand += (float) $entry->demand_kw;
            $totalCapex += (float) $entry->grand_total;

            $rankedRows[] = [
                $idx + 1,
                $entry->community->name ?? 'Unknown',
                $entry->ward->name ?? 'Unknown',
                $entry->households,
                $entry->beneficiaries,
                $entry->frd_level,
                (float) $entry->frd_score,
                (float) $entry->demand_kw,
                $entry->solution_type,
                (float) $entry->grand_total,
                (float) $entry->cost_per_household,
                (float) $entry->total_score,
            ];
        }

        $summary = [
            'lga_name' => $lga->name,
            'state_name' => $lga->state->name ?? 'N/A',
            'total_communities' => count($rankedRows),
            'total_households' => $totalHh,
            'total_beneficiaries' => $totalBen,
            'total_demand_kw' => round($totalDemand, 2),
            'total_capex' => round($totalCapex, 2),
            'generated_at' => now()->format('Y-m-d H:i'),
        ];

        if ($export->file_format === ReportExportFormat::Pdf) {
            $pdf = Pdf::loadView('reports.pdf.lga-report', [
                'summary' => $summary,
                'rankedRows' => $rankedRows,
                'tenantName' => $tenantName,
            ])->setPaper('a4', 'landscape');
            Storage::disk('public')->put($relativePath, $pdf->output());

            return;
        }

        $writerType = $export->file_format === ReportExportFormat::Csv ? ExcelFormat::CSV : ExcelFormat::XLSX;
        Excel::store(new LgaReportExport($summary, $rankedRows), $relativePath, 'public', $writerType);
    }

    private function generateStateInvestmentReport(ReportExport $export, string $relativePath, string $tenantName): void
    {
        $run = null;
        $plan = null;
        $stateName = $tenantName;
        $title = "{$tenantName} Investment Report";

        if ($export->scope_id !== null) {
            $run = PrioritisationRun::withoutGlobalScope(TenantScope::class)->with('state')->find($export->scope_id);
            if ($run !== null) {
                $title = $run->name;
                $stateName = $run->state->name ?? $tenantName;
            } else {
                $plan = InvestmentPlan::withoutGlobalScope(TenantScope::class)->with('state')->find($export->scope_id);
                if ($plan !== null) {
                    $title = $plan->name;
                    $stateName = $plan->state->name ?? $tenantName;
                }
            }
        }

        if ($run !== null) {
            $entries = $run->entries()->with(['community', 'lga', 'ward'])->orderBy('rank')->get();
        } else {
            $entries = $this->resolveLatestEntriesQuery($export->tenant_id)->orderBy('rank')->get();
        }

        $rankedRows = [];
        $lgaMap = [];
        $totalHh = 0;
        $totalBen = 0;
        $totalDemand = 0.0;
        $totalCapex = 0.0;

        foreach ($entries as $entry) {
            $lgaName = $entry->lga->name ?? 'Unknown';
            $totalHh += $entry->households;
            $totalBen += $entry->beneficiaries;
            $totalDemand += (float) $entry->demand_kw;
            $totalCapex += (float) $entry->grand_total;

            $lgaMap[$lgaName] ??= ['count' => 0, 'hh' => 0, 'demand' => 0.0, 'capex' => 0.0];
            $lgaMap[$lgaName]['count']++;
            $lgaMap[$lgaName]['hh'] += $entry->households;
            $lgaMap[$lgaName]['demand'] += (float) $entry->demand_kw;
            $lgaMap[$lgaName]['capex'] += (float) $entry->grand_total;

            $rankedRows[] = [
                $entry->rank,
                $entry->community->name ?? 'Unknown',
                $lgaName,
                $entry->ward->name ?? 'Unknown',
                $entry->households,
                $entry->beneficiaries,
                $entry->frd_level,
                (float) $entry->frd_score,
                (float) $entry->demand_kw,
                $entry->solution_type,
                (float) $entry->grand_total,
                (float) $entry->cost_per_household,
                (float) $entry->total_score,
            ];
        }

        $lgaRows = [];
        foreach ($lgaMap as $name => $stats) {
            $lgaRows[] = [
                $name,
                $stats['count'],
                $stats['hh'],
                round($stats['demand'], 2),
                round($stats['capex'], 2),
            ];
        }

        $summary = [
            'title' => $title,
            'state_name' => $stateName,
            'total_communities' => count($rankedRows),
            'total_households' => $totalHh,
            'total_beneficiaries' => $totalBen,
            'total_demand_kw' => round($totalDemand, 2),
            'total_capex' => round($totalCapex, 2),
            'generated_at' => now()->format('Y-m-d H:i'),
        ];

        if ($export->file_format === ReportExportFormat::Pdf) {
            $pdf = Pdf::loadView('reports.pdf.state-investment', [
                'summary' => $summary,
                'rankedRows' => $rankedRows,
                'lgaRows' => $lgaRows,
                'tenantName' => $tenantName,
            ])->setPaper('a4', 'landscape');
            Storage::disk('public')->put($relativePath, $pdf->output());

            return;
        }

        $writerType = $export->file_format === ReportExportFormat::Csv ? ExcelFormat::CSV : ExcelFormat::XLSX;
        Excel::store(new StateInvestmentExport($summary, $rankedRows, $lgaRows), $relativePath, 'public', $writerType);
    }

    private function generateNationalPriorityReport(ReportExport $export, string $relativePath): void
    {
        $run = $export->scope_id !== null
            ? PrioritisationRun::withoutGlobalScope(TenantScope::class)->find($export->scope_id)
            : PrioritisationRun::withoutGlobalScope(TenantScope::class)->where('scope', 'national')->latest('id')->first();

        $title = $run !== null ? $run->name : 'National Priority Electrification Report';

        $entries = $run !== null
            ? $run->entries()->with(['state', 'lga', 'community'])->orderBy('rank')->limit(500)->get()
            : collect();

        $topRows = [];
        $stateMap = [];

        foreach ($entries as $entry) {
            $stateName = $entry->state->name ?? 'Unknown';
            $stateMap[$stateName] ??= ['count' => 0, 'hh' => 0, 'demand' => 0.0, 'capex' => 0.0, 'score_sum' => 0.0];
            $stateMap[$stateName]['count']++;
            $stateMap[$stateName]['hh'] += $entry->households;
            $stateMap[$stateName]['demand'] += (float) $entry->demand_kw;
            $stateMap[$stateName]['capex'] += (float) $entry->grand_total;
            $stateMap[$stateName]['score_sum'] += (float) $entry->total_score;

            $topRows[] = [
                $entry->rank,
                $entry->rank_within_state ?? $entry->rank,
                $stateName,
                $entry->lga->name ?? 'Unknown',
                $entry->community->name ?? 'Unknown',
                $entry->households,
                $entry->frd_level,
                (float) $entry->frd_score,
                (float) $entry->demand_kw,
                $entry->solution_type,
                (float) $entry->grand_total,
                (float) $entry->cost_per_household,
                (float) $entry->equity_bonus,
                (float) $entry->total_score,
            ];
        }

        $stateRows = [];
        foreach ($stateMap as $name => $stats) {
            $avgScore = round($stats['score_sum'] / $stats['count'], 2);
            $stateRows[] = [
                $name,
                $stats['count'],
                $stats['hh'],
                round($stats['demand'], 2),
                round($stats['capex'], 2),
                $avgScore,
            ];
        }

        if ($export->file_format === ReportExportFormat::Pdf) {
            $pdf = Pdf::loadView('reports.pdf.national-priority', [
                'title' => $title,
                'topRows' => $topRows,
                'stateRows' => $stateRows,
                'generatedAt' => now()->format('Y-m-d H:i'),
            ])->setPaper('a4', 'landscape');
            Storage::disk('public')->put($relativePath, $pdf->output());

            return;
        }

        $writerType = $export->file_format === ReportExportFormat::Csv ? ExcelFormat::CSV : ExcelFormat::XLSX;
        Excel::store(new NationalPriorityExport($topRows, $stateRows), $relativePath, 'public', $writerType);
    }

    private function generatePartnerPipeline(ReportExport $export, string $relativePath): void
    {
        $entries = $export->scope_id !== null
            ? PrioritisationEntry::query()
                ->where('prioritisation_run_id', $export->scope_id)
                ->with(['community', 'ward', 'lga', 'state', 'assessment', 'recommendation'])
                ->orderBy('rank')
                ->get()
            : $this->resolveLatestEntriesQuery($export->tenant_id)
                ->with(['assessment', 'recommendation'])
                ->orderBy('rank')
                ->get();

        /** @var Collection<int, array<string, mixed>> $rows */
        $rows = $entries->map(static function (PrioritisationEntry $entry): array {
            return [
                'community' => $entry->community->name ?? '',
                'ward' => $entry->ward->name ?? '',
                'lga' => $entry->lga->name ?? '',
                'state' => $entry->state->name ?? '',
                'latitude' => $entry->community->latitude ?? '',
                'longitude' => $entry->community->longitude ?? '',
                'households' => $entry->households,
                'beneficiaries' => $entry->beneficiaries,
                'frd_level' => $entry->frd_level,
                'frd_score' => (float) $entry->frd_score,
                'demand_kw' => (float) $entry->demand_kw,
                'daily_energy_kwh' => (float) ($entry->assessment->daily_energy_kwh ?? 0),
                'solution_type' => $entry->solution_type,
                'system_size_kw' => $entry->recommendation->system_size_kw ?? '',
                'grand_total' => (float) $entry->grand_total,
                'cost_per_household' => (float) $entry->cost_per_household,
                'feasibility_score' => (float) ($entry->recommendation->feasibility_score ?? 0),
                'rank' => $entry->rank,
            ];
        });

        $writerType = $export->file_format === ReportExportFormat::Csv ? ExcelFormat::CSV : ExcelFormat::XLSX;
        Excel::store(
            new PartnerPipelineExport($rows, now()->format('Y-m-d')),
            $relativePath,
            'public',
            $writerType,
        );
    }

    /**
     * @return Builder<PrioritisationEntry>
     */
    private function resolveLatestEntriesQuery(?int $tenantId): Builder
    {
        $runQuery = PrioritisationRun::withoutGlobalScope(TenantScope::class)->latest('id');
        if ($tenantId !== null) {
            $runQuery->where('tenant_id', $tenantId);
        }
        $latestRun = $runQuery->first();

        return PrioritisationEntry::query()
            ->with(['community', 'ward', 'lga', 'state'])
            ->when($latestRun !== null, fn ($q) => $q->where('prioritisation_run_id', $latestRun->id))
            ->when($latestRun === null && $tenantId !== null, fn ($q) => $q->where('tenant_id', $tenantId));
    }

    private function resolveScopeName(ReportExportType $type, ?int $scopeId, ?int $tenantId): string
    {
        if ($scopeId === null) {
            if ($tenantId !== null) {
                $tenant = Tenant::query()->find($tenantId);

                return $tenant->name ?? 'State Scope';
            }

            return 'National';
        }

        return match ($type) {
            ReportExportType::CommunityDossier => Community::withoutGlobalScope(TenantScope::class)->find($scopeId)->name ?? "Community #{$scopeId}",
            ReportExportType::LgaReport => Lga::withoutGlobalScope(TenantScope::class)->find($scopeId)->name ?? "LGA #{$scopeId}",
            ReportExportType::StateInvestmentReport => PrioritisationRun::withoutGlobalScope(TenantScope::class)->find($scopeId)->name
                ?? State::query()->find($scopeId)->name
                ?? "State #{$scopeId}",
            ReportExportType::NationalPriorityReport => PrioritisationRun::withoutGlobalScope(TenantScope::class)->find($scopeId)->name ?? 'National Run',
            ReportExportType::PartnerPipeline => PrioritisationRun::withoutGlobalScope(TenantScope::class)->find($scopeId)->name ?? 'Partner Pipeline',
        };
    }
}
