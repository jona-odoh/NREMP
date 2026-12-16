<?php

namespace App\Livewire\Billing;

use App\Models\User;
use App\Services\DeletionService;
use App\Services\TenantContext;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Billing information page.
 * Standard billing disabled.
 */
#[Layout('layouts.app')]
#[Title('Billing — Rural Electrification Decision Support System')]
class BillingPage extends Component
{
    public string $refundReason = '';

    public string $deletionReason = '';

    public function requestRefund(TenantContext $tenantContext): void
    {
        $this->validate([
            'refundReason' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        /** @var User $user */
        $user = Auth::user();
        $tenant = $tenantContext->get() ?? $user->tenant;
        abort_if($tenant === null, 404);

        activity('billing')
            ->causedBy($user)
            ->performedOn($tenant)
            ->withProperties([
                'tenant_id' => $tenant->id,
                'reason' => trim($this->refundReason),
                'requested_by_email' => $user->email,
            ])
            ->log('Tenant submitted refund enquiry');

        $this->refundReason = '';
        session()->flash('status', 'Refund enquiry submitted. Our team will review your request and respond shortly.');
    }

    public function requestDataDeletion(DeletionService $deletionService): void
    {
        $this->validate([
            'deletionReason' => ['nullable', 'string', 'max:500'],
        ]);

        /** @var User $user */
        $user = Auth::user();
        $deletionService->requestDeletion($user, $this->deletionReason);
        $this->deletionReason = '';

        session()->flash('status', 'Data deletion request submitted. Super Admin will review and anonymise your personal data.');
    }

    public function render(TenantContext $tenantContext): View
    {
        /** @var User $user */
        $user = Auth::user();
        $tenant = $tenantContext->get() ?? $user->tenant;
        abort_if($tenant === null, 404);

        return view('livewire.billing.billing-page', [
            'tenant' => $tenant,
        ]);
    }
}
