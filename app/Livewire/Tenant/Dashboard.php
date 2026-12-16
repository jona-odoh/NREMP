<?php

namespace App\Livewire\Tenant;

use App\Models\Lga;
use App\Models\Tenant;
use App\Services\TenantContext;
use App\Services\TenantService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('State Portal Dashboard — Rural Electrification Decision Support System')]
class Dashboard extends Component
{
    public Tenant $tenant;

    public function mount(TenantContext $tenantContext): void
    {
        $tenant = $tenantContext->get();
        abort_if($tenant === null, 404);

        $this->authorize('view', $tenant);
        $this->tenant = $tenant->load('state');
    }

    public function render(TenantService $tenantService): View
    {
        return view('livewire.tenant.dashboard', [
            'metrics' => $tenantService->tenantMetrics($this->tenant),
            'lgas' => Lga::query()
                ->withCount(['wards', 'communities'])
                ->orderBy('name')
                ->get(),
        ]);
    }
}
