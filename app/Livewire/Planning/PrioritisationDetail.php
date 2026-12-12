<?php

namespace App\Livewire\Planning;

use App\Enums\PrioritisationScope;
use App\Enums\ReportExportFormat;
use App\Enums\ReportExportType;
use App\Models\Lga;
use App\Models\PrioritisationRun;
use App\Models\User;
use App\Scopes\TenantScope;
use App\Services\PrioritisationService;
use App\Services\ReportService;
use App\Services\TenantContext;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class PrioritisationDetail extends Component
{
    use WithPagination;

    public PrioritisationRun $run;

    public int $runId;

    public string $search = '';

    public string $lgaFilter = '';

    public string $solutionFilter = '';

    public string $frdFilter = '';

    public string $sortBy = 'rank';

    public function mount(PrioritisationRun|int|string $run): void
    {
        /** @var User $user */
        $user = Auth::user();
        $resolved = $run instanceof PrioritisationRun
            ? $run->load(['state', 'creator'])
            : PrioritisationRun::withoutGlobalScope(TenantScope::class)
                ->with(['state', 'creator'])
                ->findOrFail((int) $run);

        $this->run = $resolved;
        $this->runId = $resolved->id;

        abort_unless(Gate::forUser($user)->allows('view', $this->run), 403);
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingLgaFilter(): void
    {
        $this->resetPage();
    }

    public function updatingSolutionFilter(): void
    {
        $this->resetPage();
    }

    public function updatingFrdFilter(): void
    {
        $this->resetPage();
    }

    public function publish(PrioritisationService $service): void
    {
        /** @var User $user */
        $user = Auth::user();
        $this->run = $service->publishRun($user, $this->run)->load(['state', 'creator']);
        session()->flash('status', 'Prioritisation run published.');
    }

    public function exportReport(string $format, ReportService $reportService): void
    {
        /** @var User $user */
        $user = Auth::user();
        $type = $this->run->scope === PrioritisationScope::National
            ? ReportExportType::NationalPriorityReport
            : ReportExportType::StateInvestmentReport;

        $export = $reportService->queueExport(
            $user,
            $type,
            ReportExportFormat::from($format),
            $this->run->id,
            ['tenant_id' => $this->run->tenant_id],
            true,
        );

        session()->flash('status', 'Export ready: '.$export->scope_name);
        session()->flash('export_download_url', $reportService->signedDownloadUrl($export));
    }

    public function render(TenantContext $tenantContext): View
    {
        /** @var User $user */
        $user = Auth::user();
        $tenant = $tenantContext->get();

        $query = $this->run->entries()
            ->with(['community', 'lga', 'state'])
            ->when($this->search !== '', fn ($q) => $q->whereHas('community', fn ($cq) => $cq->where('name', 'like', '%'.trim($this->search).'%')))
            ->when($this->lgaFilter !== '', fn ($q) => $q->where('lga_id', (int) $this->lgaFilter))
            ->when($this->solutionFilter !== '', fn ($q) => $q->where('solution_type', $this->solutionFilter))
            ->when($this->frdFilter !== '', fn ($q) => $q->where('frd_level', $this->frdFilter));

        match ($this->sortBy) {
            'total_score' => $query->orderByDesc('total_score'),
            'cost_per_household' => $query->orderBy('cost_per_household'),
            'demand_kw' => $query->orderByDesc('demand_kw'),
            default => $query->orderBy('rank'),
        };

        $entries = $query->paginate(50);

        $lgaIds = $this->run->entries()->distinct()->pluck('lga_id')->all();
        $lgas = Lga::withoutGlobalScope(TenantScope::class)->whereIn('id', $lgaIds)->orderBy('name')->get();

        return view('livewire.planning.prioritisation-detail', [
            'entries' => $entries,
            'lgas' => $lgas,
            'currentTenant' => $tenant,
            'canPublish' => Gate::forUser($user)->allows('publish', $this->run),
        ]);
    }
}
