<?php

namespace App\Livewire\Dashboard;

use App\Models\User;
use App\Services\DashboardService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class FederalDashboard extends Component
{
    public string $period = 'all';

    public bool $showAllStates = false;

    public function mount(): void
    {
        /** @var User $user */
        $user = Auth::user();
        abort_unless($user->isSuperAdmin(), 403);
    }

    public function render(DashboardService $dashboardService): View
    {
        $data = $dashboardService->getFederalDashboard($this->period);

        return view('livewire.dashboard.federal-dashboard', [
            'data' => $data,
            'visibleStates' => $this->showAllStates
                ? $data['state_ranking']
                : array_slice($data['state_ranking'], 0, 10),
        ]);
    }
}
