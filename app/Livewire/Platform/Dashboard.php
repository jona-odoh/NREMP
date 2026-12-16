<?php

namespace App\Livewire\Platform;

use App\Services\GeographyService;
use App\Services\TenantService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Federal Platform Dashboard — Rural Electrification Decision Support System')]
class Dashboard extends Component
{
    public string $search = '';

    public string $statusFilter = '';

    public function render(TenantService $tenantService, GeographyService $geographyService): View
    {
        return view('livewire.platform.dashboard', [
            'tenants' => $tenantService->listTenants(
                $this->search !== '' ? $this->search : null,
                $this->statusFilter !== '' ? $this->statusFilter : null,
            ),
            'summary' => $tenantService->platformSummary(),
            'national' => $geographyService->nationalSummary(),
        ]);
    }
}
