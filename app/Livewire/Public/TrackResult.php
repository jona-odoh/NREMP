<?php

namespace App\Livewire\Public;

use App\Actions\FindReportByTrackingCode;
use App\Models\PublicReport;
use App\Services\TenantContext;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.public')]
#[Title('Report Status — REMP v2.0')]
class TrackResult extends Component
{
    public string $trackingCode;

    public ?PublicReport $report = null;

    public bool $isPathTenant = false;

    public ?string $tenantSlug = null;

    public function mount(string $tracking_code, FindReportByTrackingCode $finder, TenantContext $tenantContext): void
    {
        $this->trackingCode = trim($tracking_code);
        $this->report = $finder->execute($this->trackingCode);

        $tenant = $tenantContext->get();
        if ($tenant !== null) {
            $this->tenantSlug = $tenant->slug;
            $this->isPathTenant = request()->route('tenantSlug') !== null;
        }
    }

    public function render(): View
    {
        return view('livewire.public.track-result');
    }
}
