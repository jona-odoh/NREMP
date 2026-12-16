<?php

namespace App\Livewire\Gis;

use App\Enums\UserRole;
use App\Models\GeoBoundary;
use App\Models\Lga;
use App\Models\User;
use App\Models\Ward;
use App\Services\GeographyLookupService;
use App\Services\GisService;
use App\Services\TenantContext;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

// Map filter geography data shape: plain arrays with keys id, name (and code for states).
#[Layout('layouts.app')]
#[Title('National GIS Map — Rural Electrification Decision Support System')]
class MapPage extends Component
{
    public ?int $state_id = null;

    public ?int $lga_id = null;

    public ?int $ward_id = null;

    public string $status = 'all';

    public string $frd = 'all';

    public string $source = 'all';

    public string $search = '';

    public string $date_from = '';

    public string $date_to = '';

    public function mount(TenantContext $tenantContext): void
    {
        $tenant = $tenantContext->get();
        if ($tenant?->state_id !== null) {
            $this->state_id = $tenant->state_id;
        }
    }

    public function updatedStateId(): void
    {
        $this->lga_id = null;
        $this->ward_id = null;
        $this->broadcastFilters();
    }

    public function updatedLgaId(): void
    {
        $this->ward_id = null;
        $this->broadcastFilters();
    }

    public function updated(): void
    {
        $this->broadcastFilters();
    }

    public function clearFilters(TenantContext $tenantContext): void
    {
        $tenant = $tenantContext->get();
        $this->state_id = $tenant?->state_id;
        $this->lga_id = null;
        $this->ward_id = null;
        $this->status = 'all';
        $this->frd = 'all';
        $this->source = 'all';
        $this->search = '';
        $this->date_from = '';
        $this->date_to = '';
        $this->broadcastFilters();
    }

    private function broadcastFilters(): void
    {
        $this->dispatch('remp-map-filters-updated',
            state_id: $this->state_id,
            lga_id: $this->lga_id,
            ward_id: $this->ward_id,
            status: $this->status,
            frd: $this->frd,
            source: $this->source,
            search: $this->search,
            date_from: $this->date_from,
            date_to: $this->date_to,
        );
    }

    public function render(
        GisService $gisService,
        GeographyLookupService $lookupService,
        TenantContext $tenantContext,
    ): View {
        /** @var User $user */
        $user = Auth::user();
        $tenant = $tenantContext->get();

        $isRestricted = ! $user->isSuperAdmin()
            && ! $user->hasRoleInTenant(UserRole::StateAdmin)
            && ($user->hasRoleInTenant(UserRole::LgaOfficer) || $user->hasRoleInTenant(UserRole::FieldCollector));

        $states = $lookupService->getStates($tenant)
            ->map(static fn (mixed $s): array => [
                'id' => (int) data_get($s, 'id'),
                'name' => (string) data_get($s, 'name', 'Unknown'),
                'code' => (string) data_get($s, 'code', ''),
            ]);

        $lgas = $this->state_id !== null
            ? Lga::query()
                ->where('state_id', $this->state_id)
                ->when($isRestricted, fn (Builder $q) => $q->whereIn('id', $user->effectiveLgaIds()))
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(static fn (Lga $l): array => [
                    'id' => $l->id,
                    'name' => $l->name,
                ])
            : collect();

        $wards = $this->lga_id !== null
            ? Ward::query()
                ->where('lga_id', $this->lga_id)
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(static fn (Ward $w): array => [
                    'id' => $w->id,
                    'name' => $w->name,
                ])
            : collect();

        $stats = $gisService->summaryStats([
            'state_id' => $this->state_id,
            'lga_id' => $this->lga_id,
            'ward_id' => $this->ward_id,
        ], $user);

        $initialLat = 9.08;
        $initialLng = 8.68;
        if ($this->state_id !== null) {
            $boundary = GeoBoundary::query()
                ->where('level', 'state')
                ->where('state_id', $this->state_id)
                ->first();
            if ($boundary !== null) {
                $initialLat = (float) $boundary->centroid_lat;
                $initialLng = (float) $boundary->centroid_lng;
            }
        }

        return view('livewire.gis.map-page', [
            'tenant' => $tenant,
            'states' => $states,
            'lgas' => $lgas,
            'wards' => $wards,
            'stats' => $stats,
            'initialLat' => $initialLat,
            'initialLng' => $initialLng,
        ]);
    }
}
