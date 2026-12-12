<?php

namespace App\Livewire\SuperAdmin;

use App\Models\Tenant;
use App\Models\User;
use App\Services\SuperAdminService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class SuperAdminTenantList extends Component
{
    use WithPagination;

    public string $search = '';

    public string $typeFilter = '';

    public string $statusFilter = '';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function suspend(int $tenantId, SuperAdminService $service): void
    {
        /** @var User $user */
        $user = Auth::user();
        $tenant = Tenant::query()->findOrFail($tenantId);
        $service->suspendTenant($user, $tenant, 'Suspended via Super Admin console');
        session()->flash('status', "Tenant \"{$tenant->name}\" suspended.");
    }

    public function activate(int $tenantId, SuperAdminService $service): void
    {
        /** @var User $user */
        $user = Auth::user();
        $tenant = Tenant::query()->findOrFail($tenantId);
        $service->activateTenant($user, $tenant);
        session()->flash('status', "Tenant \"{$tenant->name}\" activated.");
    }

    public function cancel(int $tenantId, SuperAdminService $service): void
    {
        /** @var User $user */
        $user = Auth::user();
        $tenant = Tenant::query()->findOrFail($tenantId);
        $service->cancelTenant($user, $tenant, 'Cancelled via Super Admin console');
        session()->flash('status', "Tenant \"{$tenant->name}\" cancelled.");
    }

    public function switchToTenant(int $tenantId, SuperAdminService $service): mixed
    {
        /** @var User $user */
        $user = Auth::user();
        $tenant = Tenant::query()->findOrFail($tenantId);
        $service->logTenantSwitch($user, $tenant);

        return $this->redirectRoute('tenant.path.dashboard', ['tenantSlug' => $tenant->slug]);
    }

    public function render(): View
    {
        $tenants = Tenant::query()
            ->with(['state:id,name', 'parent:id,name', 'activeSubscription.plan'])
            ->when($this->search !== '', fn ($q) => $q->where('name', 'like', '%'.trim($this->search).'%')->orWhere('slug', 'like', '%'.trim($this->search).'%'))
            ->when($this->typeFilter !== '', fn ($q) => $q->where('tenant_type', $this->typeFilter))
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
            ->latest('id')
            ->paginate(20);

        return view('livewire.super-admin.tenant-list', [
            'tenants' => $tenants,
        ]);
    }
}
