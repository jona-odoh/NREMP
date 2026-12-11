<?php

namespace App\Livewire\Public;

use App\Services\TenantContext;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.public')]
#[Title('Track Your Report — REMP v2.0')]
class TrackReport extends Component
{
    public string $tracking_code = '';

    public bool $isPathTenant = false;

    public ?string $tenantSlug = null;

    public function mount(TenantContext $tenantContext): void
    {
        $tenant = $tenantContext->get();
        if ($tenant !== null) {
            $this->tenantSlug = $tenant->slug;
            $this->isPathTenant = request()->route('tenantSlug') !== null;
        }
    }

    public function lookup(): mixed
    {
        $validated = $this->validate([
            'tracking_code' => ['required', 'string', 'min:4', 'max:40'],
        ]);

        $code = strtoupper(trim($validated['tracking_code']));

        if ($this->isPathTenant && $this->tenantSlug !== null) {
            return redirect()->route('tenant.path.track.show', [
                'tenantSlug' => $this->tenantSlug,
                'tracking_code' => $code,
            ]);
        }

        return redirect()->route('public.track.show', ['tracking_code' => $code]);
    }

    public function render(): View
    {
        return view('livewire.public.track-report');
    }
}
