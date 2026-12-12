<?php

namespace App\Livewire\Dashboard;

use App\Models\User;
use App\Services\DashboardService;
use App\Services\TenantContext;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class CollectorDashboard extends Component
{
    public function render(DashboardService $dashboardService, TenantContext $tenantContext): View
    {
        /** @var User $user */
        $user = Auth::user();
        $data = $dashboardService->getCollectorDashboard($user->id);

        return view('livewire.dashboard.collector-dashboard', [
            'data' => $data,
            'currentTenant' => $tenantContext->get(),
        ]);
    }
}
