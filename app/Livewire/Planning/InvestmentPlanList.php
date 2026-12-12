<?php

namespace App\Livewire\Planning;

use App\Enums\PlanStatus;
use App\Enums\UserRole;
use App\Models\InvestmentPlan;
use App\Models\User;
use App\Scopes\TenantScope;
use App\Services\TenantContext;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class InvestmentPlanList extends Component
{
    use WithPagination;

    public string $statusFilter = '';

    public string $search = '';

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function render(TenantContext $tenantContext): View
    {
        /** @var User $user */
        $user = Auth::user();
        $tenant = $tenantContext->get();

        $query = $tenant !== null
            ? InvestmentPlan::query()->where('tenant_id', $tenant->id)
            : InvestmentPlan::withoutGlobalScope(TenantScope::class)->when(
                ! $user->isSuperAdmin(),
                fn ($q) => $q->where('tenant_id', $user->tenant_id),
            );

        if ($user->hasRoleInTenant(UserRole::StakeholderViewer) && ! $user->isSuperAdmin()) {
            $query->where('status', PlanStatus::Published->value);
        }

        $plans = $query
            ->with(['state', 'creator'])
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
            ->when($this->search !== '', fn ($q) => $q->where('name', 'like', '%'.trim($this->search).'%'))
            ->latest('id')
            ->paginate(20);

        return view('livewire.planning.investment-plan-list', [
            'plans' => $plans,
            'currentTenant' => $tenant,
            'canCreate' => Gate::forUser($user)->allows('create', InvestmentPlan::class),
        ]);
    }
}
