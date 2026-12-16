<?php

namespace App\Livewire\Platform;

use App\Models\Lga;
use App\Models\Tenant;
use App\Models\User;
use App\Scopes\TenantScope;
use App\Services\TenantService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Tenant Detail — Rural Electrification Decision Support System')]
class TenantDetail extends Component
{
    public Tenant $tenant;

    public function mount(Tenant $tenant): void
    {
        $this->authorize('view', $tenant);
        $this->tenant = $tenant->load('state');
    }

    public function render(TenantService $tenantService): View
    {
        $metrics = $tenantService->tenantMetrics($this->tenant);

        $lgas = Lga::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $this->tenant->id)
            ->withCount([
                'wards' => fn ($q) => $q->withoutGlobalScope(TenantScope::class),
                'communities' => fn ($q) => $q->withoutGlobalScope(TenantScope::class),
            ])
            ->orderBy('name')
            ->get();

        $users = User::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $this->tenant->id)
            ->orderBy('name')
            ->get();

        return view('livewire.platform.tenant-detail', [
            'metrics' => $metrics,
            'lgas' => $lgas,
            'users' => $users,
        ]);
    }
}
