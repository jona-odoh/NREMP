<?php

namespace App\Livewire\Field;

use App\Enums\VisitStatus;
use App\Models\Lga;
use App\Models\User;
use App\Services\TenantContext;
use App\Services\VerificationService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Field Verification Queue — Rural Electrification Decision Support System')]
class VerificationQueue extends Component
{
    use WithPagination;

    public string $status = 'submitted';

    public string $lgaFilter = '';

    public string $search = '';

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function updatedLgaFilter(): void
    {
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function render(VerificationService $verificationService, TenantContext $tenantContext): View
    {
        /** @var User $user */
        $user = Auth::user();
        $tenant = $tenantContext->get();

        $query = $verificationService->scopedQueueQuery($user)
            ->with(['community:id,name', 'lga:id,name', 'collector:id,name'])
            ->when($this->status !== 'all', fn ($q) => $q->where('visit_status', $this->status))
            ->when($this->lgaFilter !== '', fn ($q) => $q->where('lga_id', (int) $this->lgaFilter))
            ->when($this->search !== '', function ($q): void {
                $term = '%'.trim($this->search).'%';
                $q->whereHas('community', fn ($c) => $c->where('name', 'like', $term));
            })
            ->latest('visit_date');

        $lgas = $tenant?->state_id !== null
            ? Lga::query()->where('state_id', $tenant->state_id)->orderBy('name')->get(['id', 'name'])
            : Lga::query()->orderBy('name')->limit(50)->get(['id', 'name']);

        return view('livewire.field.verification-queue', [
            'visits' => $query->paginate(20),
            'stats' => $verificationService->queueStats($user),
            'lgas' => $lgas,
            'tenant' => $tenant,
            'statuses' => VisitStatus::cases(),
            'isUnassignedLgaOfficer' => $verificationService->isUnassignedLgaOfficer($user),
        ]);
    }
}
