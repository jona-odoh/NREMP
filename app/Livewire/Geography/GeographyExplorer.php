<?php

namespace App\Livewire\Geography;

use App\Services\GeographyService;
use App\Services\TenantContext;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Geography Explorer — Rural Electrification Decision Support System')]
class GeographyExplorer extends Component
{
    public ?int $selectedStateId = null;

    public ?int $selectedLgaId = null;

    public ?int $selectedWardId = null;

    public function mount(TenantContext $tenantContext): void
    {
        $tenant = $tenantContext->get();
        if ($tenant?->state_id !== null) {
            $this->selectedStateId = $tenant->state_id;
        }
    }

    public function updatedSelectedStateId(): void
    {
        $this->selectedLgaId = null;
        $this->selectedWardId = null;
    }

    public function updatedSelectedLgaId(): void
    {
        $this->selectedWardId = null;
    }

    public function render(GeographyService $geographyService, TenantContext $tenantContext): View
    {
        $tenant = $tenantContext->get();
        $isFederal = $tenant === null;

        $states = $isFederal
            ? $geographyService->allStates()
            : $geographyService->allStates()->where('id', $tenant->state_id)->values();

        $lgas = $this->selectedStateId !== null
            ? $geographyService->lgasForState($this->selectedStateId, $isFederal)
            : collect();

        $wards = $this->selectedLgaId !== null
            ? $geographyService->wardsForLga($this->selectedLgaId, $isFederal)
            : collect();

        $communities = $this->selectedWardId !== null
            ? $geographyService->communitiesForWard($this->selectedWardId, $isFederal)
            : collect();

        return view('livewire.geography.geography-explorer', [
            'isFederal' => $isFederal,
            'states' => $states,
            'lgas' => $lgas,
            'wards' => $wards,
            'communities' => $communities,
        ]);
    }
}
