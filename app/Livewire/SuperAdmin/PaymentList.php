<?php

namespace App\Livewire\SuperAdmin;

use App\Models\Payment;
use App\Models\Tenant;
use App\Scopes\TenantScope;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class PaymentList extends Component
{
    use WithPagination;

    public string $statusFilter = '';

    public string $providerFilter = '';

    public string $tenantFilter = '';

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatingProviderFilter(): void
    {
        $this->resetPage();
    }

    public function updatingTenantFilter(): void
    {
        $this->resetPage();
    }

    public function render(): View
    {
        $payments = Payment::withoutGlobalScope(TenantScope::class)
            ->with(['tenant:id,name,slug', 'subscription.plan'])
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
            ->when($this->providerFilter !== '', fn ($q) => $q->where('provider', $this->providerFilter))
            ->when($this->tenantFilter !== '', fn ($q) => $q->where('tenant_id', (int) $this->tenantFilter))
            ->latest('id')
            ->paginate(25);

        return view('livewire.super-admin.payment-list', [
            'payments' => $payments,
            'tenants' => Tenant::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }
}
