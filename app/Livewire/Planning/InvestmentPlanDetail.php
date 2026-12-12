<?php

namespace App\Livewire\Planning;

use App\Enums\FundingSource;
use App\Enums\PlanItemStatus;
use App\Enums\ReportExportFormat;
use App\Enums\ReportExportType;
use App\Models\InvestmentPlan;
use App\Models\InvestmentPlanItem;
use App\Models\User;
use App\Scopes\TenantScope;
use App\Services\InvestmentPlanService;
use App\Services\ReportService;
use App\Services\TenantContext;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class InvestmentPlanDetail extends Component
{
    public InvestmentPlan $plan;

    public int $planId;

    public function mount(InvestmentPlan|int|string $plan): void
    {
        /** @var User $user */
        $user = Auth::user();
        $resolved = $plan instanceof InvestmentPlan
            ? $plan->load(['state', 'creator', 'approver'])
            : InvestmentPlan::withoutGlobalScope(TenantScope::class)
                ->with(['state', 'creator', 'approver'])
                ->findOrFail((int) $plan);

        $this->plan = $resolved;
        $this->planId = $resolved->id;

        abort_unless(Gate::forUser($user)->allows('view', $this->plan), 403);
    }

    public function approve(InvestmentPlanService $service): void
    {
        /** @var User $user */
        $user = Auth::user();
        $this->plan = $service->approvePlan($user, $this->plan)->load(['state', 'creator', 'approver']);
        session()->flash('status', 'Investment plan approved.');
    }

    public function publish(InvestmentPlanService $service): void
    {
        /** @var User $user */
        $user = Auth::user();
        $this->plan = $service->publishPlan($user, $this->plan)->load(['state', 'creator', 'approver']);
        session()->flash('status', 'Investment plan published.');
    }

    public function updateItemField(int $itemId, string $field, string $value, InvestmentPlanService $service): void
    {
        if (! in_array($field, ['phase', 'funding_source', 'status'], true)) {
            return;
        }

        /** @var User $user */
        $user = Auth::user();
        $item = InvestmentPlanItem::query()
            ->where('investment_plan_id', $this->plan->id)
            ->findOrFail($itemId);

        $payload = $field === 'phase' ? ['phase' => (int) $value] : [$field => $value];
        $service->updatePlanItem($user, $item, $payload);
        session()->flash('status', 'Plan item updated.');
    }

    public function exportPlan(string $format, ReportService $reportService): void
    {
        /** @var User $user */
        $user = Auth::user();
        $export = $reportService->queueExport(
            $user,
            ReportExportType::StateInvestmentReport,
            ReportExportFormat::from($format),
            $this->plan->id,
            ['tenant_id' => $this->plan->tenant_id],
            true,
        );

        session()->flash('status', 'Plan export ready.');
        session()->flash('export_download_url', $reportService->signedDownloadUrl($export));
    }

    public function render(InvestmentPlanService $service, TenantContext $tenantContext): View
    {
        /** @var User $user */
        $user = Auth::user();

        return view('livewire.planning.investment-plan-detail', [
            'summary' => $service->getPlanSummary($this->plan),
            'items' => $this->plan->items()
                ->with(['community.lga', 'recommendation', 'costEstimate'])
                ->orderBy('rank')
                ->get(),
            'fundingSources' => FundingSource::cases(),
            'itemStatuses' => PlanItemStatus::cases(),
            'canApprove' => Gate::forUser($user)->allows('approve', $this->plan),
            'canEdit' => Gate::forUser($user)->allows('update', $this->plan),
            'currentTenant' => $tenantContext->get(),
        ]);
    }
}
