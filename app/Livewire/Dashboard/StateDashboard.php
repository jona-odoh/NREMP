<?php

namespace App\Livewire\Dashboard;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\DashboardService;
use App\Services\TenantContext;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class StateDashboard extends Component
{
    public int $stateId;

    public string $period = 'all';

    public function mount(int|string $stateId): void
    {
        $resolvedStateId = (int) $stateId;
        /** @var User $user */
        $user = Auth::user();
        $allowed = $user->isSuperAdmin()
            || ($user->state_id === $resolvedStateId && (
                $user->hasRoleInTenant(UserRole::StateAdmin)
                || $user->hasRoleInTenant(UserRole::EnergyAnalyst)
                || $user->hasRoleInTenant(UserRole::StakeholderViewer)
            ));

        abort_unless($allowed, 403);
        $this->stateId = $resolvedStateId;
    }

    public function render(DashboardService $dashboardService, TenantContext $tenantContext): View
    {
        /** @var User $user */
        $user = Auth::user();
        $data = $dashboardService->getStateDashboard($this->stateId, $this->period);
        $readOnly = $user->hasRoleInTenant(UserRole::StakeholderViewer) && ! $user->isSuperAdmin();

        return view('livewire.dashboard.state-dashboard', [
            'data' => $data,
            'readOnly' => $readOnly,
            'currentTenant' => $tenantContext->get(),
        ]);
    }
}
