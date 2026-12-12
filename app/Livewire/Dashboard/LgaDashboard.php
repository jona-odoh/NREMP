<?php

namespace App\Livewire\Dashboard;

use App\Enums\UserRole;
use App\Models\Lga;
use App\Models\User;
use App\Scopes\TenantScope;
use App\Services\DashboardService;
use App\Services\TenantContext;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class LgaDashboard extends Component
{
    public int $lgaId;

    public string $period = 'all';

    public function mount(int|string $lgaId): void
    {
        /** @var User $user */
        $user = Auth::user();
        $lga = Lga::withoutGlobalScope(TenantScope::class)->findOrFail((int) $lgaId);

        $assignedIds = is_array($user->assigned_lga_ids) ? array_map('intval', $user->assigned_lga_ids) : [];
        $allowed = $user->isSuperAdmin()
            || ($user->state_id === $lga->state_id && ($user->hasRoleInTenant(UserRole::StateAdmin) || $user->hasRoleInTenant(UserRole::EnergyAnalyst)))
            || ($user->hasRoleInTenant(UserRole::LgaOfficer) && in_array($lga->id, $assignedIds, true));

        abort_unless($allowed, 403);
        $this->lgaId = $lga->id;
    }

    public function render(DashboardService $dashboardService, TenantContext $tenantContext): View
    {
        $data = $dashboardService->getLgaDashboard($this->lgaId, $this->period);

        return view('livewire.dashboard.lga-dashboard', [
            'data' => $data,
            'currentTenant' => $tenantContext->get(),
        ]);
    }
}
