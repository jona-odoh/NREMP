<?php

namespace App\Livewire\Planning;

use App\Enums\ReportExportFormat;
use App\Enums\ReportExportType;
use App\Models\Community;
use App\Models\Lga;
use App\Models\PrioritisationRun;
use App\Models\ReportExport;
use App\Models\User;
use App\Scopes\TenantScope;
use App\Services\ReportService;
use App\Services\TenantContext;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class ReportsHub extends Component
{
    public ?int $communityId = null;

    public ?int $lgaId = null;

    public string $lgaFormat = 'pdf';

    public ?int $stateRunId = null;

    public string $stateFormat = 'pdf';

    public ?int $nationalRunId = null;

    public string $nationalFormat = 'pdf';

    public ?int $partnerRunId = null;

    public string $partnerFormat = 'xlsx';

    public bool $partnerAnonymisationConfirmed = false;

    public function generateCommunityDossier(ReportService $service, TenantContext $tenantContext): void
    {
        $this->validate(['communityId' => ['required', 'integer']]);

        /** @var User $user */
        $user = Auth::user();
        $export = $service->queueExport(
            $user,
            ReportExportType::CommunityDossier,
            ReportExportFormat::Pdf,
            $this->communityId,
            ['tenant_id' => $tenantContext->get()?->id],
            true,
        );

        session()->flash('status', "Community Dossier generated for {$export->scope_name}.");
    }

    public function generateLgaReport(ReportService $service, TenantContext $tenantContext): void
    {
        $this->validate([
            'lgaId' => ['required', 'integer'],
            'lgaFormat' => ['required', 'in:pdf,xlsx'],
        ]);

        /** @var User $user */
        $user = Auth::user();
        $export = $service->queueExport(
            $user,
            ReportExportType::LgaReport,
            ReportExportFormat::from($this->lgaFormat),
            $this->lgaId,
            ['tenant_id' => $tenantContext->get()?->id],
            true,
        );

        session()->flash('status', "LGA Report generated for {$export->scope_name}.");
    }

    public function generateStateInvestmentReport(ReportService $service, TenantContext $tenantContext): void
    {
        $this->validate(['stateFormat' => ['required', 'in:pdf,xlsx']]);

        /** @var User $user */
        $user = Auth::user();
        $export = $service->queueExport(
            $user,
            ReportExportType::StateInvestmentReport,
            ReportExportFormat::from($this->stateFormat),
            $this->stateRunId,
            ['tenant_id' => $tenantContext->get()?->id],
            true,
        );

        session()->flash('status', "State Investment Report generated ({$export->scope_name}).");
    }

    public function generateNationalReport(ReportService $service): void
    {
        $this->validate(['nationalFormat' => ['required', 'in:pdf,xlsx']]);

        /** @var User $user */
        $user = Auth::user();
        $export = $service->queueExport(
            $user,
            ReportExportType::NationalPriorityReport,
            ReportExportFormat::from($this->nationalFormat),
            $this->nationalRunId,
            [],
            true,
        );

        session()->flash('status', "National Priority Report generated ({$export->scope_name}).");
    }

    public function generatePartnerPipeline(ReportService $service, TenantContext $tenantContext): void
    {
        $this->validate([
            'partnerFormat' => ['required', 'in:xlsx,csv'],
            'partnerAnonymisationConfirmed' => ['accepted'],
        ]);

        /** @var User $user */
        $user = Auth::user();
        $export = $service->queueExport(
            $user,
            ReportExportType::PartnerPipeline,
            ReportExportFormat::from($this->partnerFormat),
            $this->partnerRunId,
            [
                'tenant_id' => $tenantContext->get()?->id,
                'anonymisation_confirmed' => true,
            ],
            true,
        );

        session()->flash('status', "Anonymised Partner Pipeline exported ({$export->file_format->value}).");
    }

    public function render(ReportService $reportService, TenantContext $tenantContext): View
    {
        /** @var User $user */
        $user = Auth::user();
        $tenant = $tenantContext->get();

        $communities = $tenant !== null
            ? Community::query()->where('tenant_id', $tenant->id)->orderBy('name')->limit(200)->get()
            : Community::withoutGlobalScope(TenantScope::class)->orderBy('name')->limit(200)->get();

        $lgas = $tenant !== null
            ? Lga::query()->where('tenant_id', $tenant->id)->orderBy('name')->get()
            : Lga::withoutGlobalScope(TenantScope::class)->orderBy('name')->limit(200)->get();

        $stateRuns = $tenant !== null
            ? PrioritisationRun::query()->where('tenant_id', $tenant->id)->latest('id')->get()
            : PrioritisationRun::withoutGlobalScope(TenantScope::class)->where('scope', '!=', 'national')->latest('id')->limit(50)->get();

        $nationalRuns = $user->isSuperAdmin()
            ? PrioritisationRun::withoutGlobalScope(TenantScope::class)->where('scope', 'national')->latest('id')->get()
            : collect();

        $recentExports = ($tenant !== null
            ? ReportExport::query()->where('tenant_id', $tenant->id)
            : ReportExport::withoutGlobalScope(TenantScope::class)->when(! $user->isSuperAdmin(), fn ($q) => $q->where('tenant_id', $user->tenant_id)))
            ->with('generator')
            ->latest('id')
            ->limit(25)
            ->get();

        $downloadUrls = [];
        foreach ($recentExports as $exp) {
            if ($exp->file_path !== null) {
                $downloadUrls[$exp->id] = $reportService->signedDownloadUrl($exp);
            }
        }

        return view('livewire.planning.reports-hub', [
            'communities' => $communities,
            'lgas' => $lgas,
            'stateRuns' => $stateRuns,
            'nationalRuns' => $nationalRuns,
            'recentExports' => $recentExports,
            'downloadUrls' => $downloadUrls,
            'isSuperAdmin' => $user->isSuperAdmin(),
            'currentTenant' => $tenant,
        ]);
    }
}
