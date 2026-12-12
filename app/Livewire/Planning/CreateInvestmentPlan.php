<?php

namespace App\Livewire\Planning;

use App\Enums\FundingSource;
use App\Enums\PrioritisationStatus;
use App\Models\InvestmentPlan;
use App\Models\PrioritisationRun;
use App\Models\User;
use App\Scopes\TenantScope;
use App\Services\InvestmentPlanService;
use App\Services\TenantContext;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class CreateInvestmentPlan extends Component
{
    public string $name = '';

    public int $planYear;

    public ?int $runId = null;

    public string $budgetCap = '';

    public string $fundingSource = 'TBD';

    public string $notes = '';

    public function mount(TenantContext $tenantContext): void
    {
        /** @var User $user */
        $user = Auth::user();
        abort_unless(Gate::forUser($user)->allows('create', InvestmentPlan::class), 403);

        $this->planYear = now()->year + 1;
        $requestedRun = request()->query('run_id');
        if (is_numeric($requestedRun)) {
            $this->runId = (int) $requestedRun;
        }

        $tenant = $tenantContext->get();
        $prefix = $tenant !== null ? ($tenant->state->name ?? $tenant->name) : 'National';
        $this->name = "{$prefix} {$this->planYear} Investment Plan — Phase 1";
    }

    public function submit(InvestmentPlanService $service, TenantContext $tenantContext): mixed
    {
        $this->validate([
            'name' => ['required', 'string', 'max:200'],
            'planYear' => ['required', 'integer', 'min:2024', 'max:2050'],
            'runId' => ['required', 'integer'],
            'budgetCap' => ['nullable', 'numeric', 'min:1'],
            'fundingSource' => ['required', 'in:government,donor,private,blended,TBD'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        /** @var User $user */
        $user = Auth::user();
        $run = PrioritisationRun::withoutGlobalScope(TenantScope::class)->findOrFail($this->runId);
        abort_unless(Gate::forUser($user)->allows('view', $run), 403);

        $plan = $service->createPlanFromRun($user, $run, [
            'name' => $this->name,
            'plan_year' => $this->planYear,
            'budget_cap' => $this->budgetCap !== '' ? (float) $this->budgetCap : null,
            'funding_source' => $this->fundingSource,
            'notes' => $this->notes !== '' ? $this->notes : null,
        ]);

        session()->flash('status', "Investment plan \"{$plan->name}\" created with {$plan->total_selected} communities.");

        $tenant = $tenantContext->get();
        if ($tenant !== null) {
            return $this->redirectRoute('tenant.path.plans.show', [
                'tenantSlug' => $tenant->slug,
                'plan' => $plan->id,
            ]);
        }

        return $this->redirectRoute('plans.show', ['plan' => $plan->id]);
    }

    public function render(TenantContext $tenantContext): View
    {
        /** @var User $user */
        $user = Auth::user();
        $tenant = $tenantContext->get();

        $runsQuery = $tenant !== null
            ? PrioritisationRun::query()->where('tenant_id', $tenant->id)
            : PrioritisationRun::withoutGlobalScope(TenantScope::class)->when(
                ! $user->isSuperAdmin(),
                fn ($q) => $q->where('tenant_id', $user->tenant_id),
            );

        $runs = $runsQuery
            ->whereIn('status', [PrioritisationStatus::Published->value, PrioritisationStatus::Draft->value])
            ->latest('id')
            ->get();

        $previewCount = 0;
        $previewCapex = 0.0;

        if ($this->runId !== null) {
            $selectedRun = $runs->firstWhere('id', $this->runId);
            if ($selectedRun !== null) {
                $cap = $this->budgetCap !== '' && is_numeric($this->budgetCap) ? (float) $this->budgetCap : null;
                foreach ($selectedRun->entries()->orderBy('rank')->get() as $entry) {
                    $cost = (float) $entry->grand_total;
                    if ($cap !== null && ($previewCapex + $cost) > $cap) {
                        continue;
                    }
                    $previewCount++;
                    $previewCapex += $cost;
                }
            }
        }

        return view('livewire.planning.create-investment-plan', [
            'runs' => $runs,
            'fundingSources' => FundingSource::cases(),
            'previewCount' => $previewCount,
            'previewCapex' => $previewCapex,
            'currentTenant' => $tenant,
        ]);
    }
}
