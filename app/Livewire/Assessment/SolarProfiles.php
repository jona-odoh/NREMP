<?php

namespace App\Livewire\Assessment;

use App\Models\SolarProfile;
use App\Services\TenantContext;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Solar Profiles — Rural Electrification Decision Support System')]
class SolarProfiles extends Component
{
    public ?int $editingId = null;

    public string $name = '';

    public float $peak_sun_hours = 5.5;

    public ?float $avg_temperature_c = 28.0;

    public float $derating_factor = 0.75;

    public bool $is_default = false;

    public function save(TenantContext $tenantContext): void
    {
        $this->authorize('manage', SolarProfile::class);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:150'],
            'peak_sun_hours' => ['required', 'numeric', 'min:3.0', 'max:7.0'],
            'avg_temperature_c' => ['nullable', 'numeric', 'min:10', 'max:55'],
            'derating_factor' => ['required', 'numeric', 'min:0.50', 'max:0.95'],
            'is_default' => ['boolean'],
        ]);

        $tenant = $tenantContext->get();

        if ($validated['is_default']) {
            SolarProfile::query()->update(['is_default' => false]);
        }

        $payload = [
            'tenant_id' => $tenant?->id,
            'state_id' => $tenant?->state_id,
            'name' => trim($validated['name']),
            'peak_sun_hours' => (float) $validated['peak_sun_hours'],
            'avg_temperature_c' => $validated['avg_temperature_c'],
            'derating_factor' => (float) $validated['derating_factor'],
            'is_default' => (bool) $validated['is_default'],
        ];

        if ($this->editingId !== null) {
            SolarProfile::query()->findOrFail($this->editingId)->update($payload);
            session()->flash('status', 'Solar profile updated.');
        } else {
            SolarProfile::query()->create($payload);
            session()->flash('status', 'Solar profile added.');
        }

        $this->reset(['editingId', 'name', 'peak_sun_hours', 'avg_temperature_c', 'derating_factor', 'is_default']);
    }

    public function setDefault(int $id): void
    {
        $this->authorize('manage', SolarProfile::class);
        SolarProfile::query()->update(['is_default' => false]);
        SolarProfile::query()->findOrFail($id)->update(['is_default' => true]);
        session()->flash('status', 'Default solar profile updated.');
    }

    public function render(): View
    {
        return view('livewire.assessment.solar-profiles', [
            'profiles' => SolarProfile::query()->orderByDesc('is_default')->orderBy('name')->get(),
        ]);
    }
}
