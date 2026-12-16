<?php

namespace App\Livewire\Assessment;

use App\Enums\ApplianceCategory;
use App\Models\Appliance;
use App\Services\AssessmentService;
use App\Services\TenantContext;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Appliance Library — Rural Electrification Decision Support System')]
class ApplianceLibrary extends Component
{
    public ?int $editingId = null;

    public string $name = '';

    public string $category = 'lighting';

    public int $wattage = 10;

    public float $typical_hours_per_day = 5.0;

    public bool $is_essential = false;

    public bool $is_productive = false;

    public function save(TenantContext $tenantContext): void
    {
        $this->authorize('manage', Appliance::class);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:150'],
            'category' => ['required', Rule::in(array_map(static fn (ApplianceCategory $c): string => $c->value, ApplianceCategory::cases()))],
            'wattage' => ['required', 'integer', 'min:1', 'max:100000'],
            'typical_hours_per_day' => ['required', 'numeric', 'min:0', 'max:24'],
            'is_essential' => ['boolean'],
            'is_productive' => ['boolean'],
        ]);

        $tenant = $tenantContext->get();

        $payload = [
            'tenant_id' => $tenant?->id,
            'state_id' => $tenant?->state_id,
            'name' => trim($validated['name']),
            'category' => $validated['category'],
            'wattage' => (int) $validated['wattage'],
            'typical_hours_per_day' => (float) $validated['typical_hours_per_day'],
            'is_essential' => (bool) $validated['is_essential'],
            'is_productive' => (bool) $validated['is_productive'],
            'is_active' => true,
            'rated_watts' => (int) $validated['wattage'],
            'daily_hours' => (float) $validated['typical_hours_per_day'],
        ];

        if ($this->editingId !== null) {
            Appliance::query()->findOrFail($this->editingId)->update($payload);
            session()->flash('status', 'Appliance updated.');
        } else {
            Appliance::query()->create($payload);
            session()->flash('status', 'Appliance added to tenant library.');
        }

        $this->reset(['editingId', 'name', 'category', 'wattage', 'typical_hours_per_day', 'is_essential', 'is_productive']);
    }

    public function edit(int $id): void
    {
        $this->authorize('manage', Appliance::class);
        $app = Appliance::query()->findOrFail($id);
        $this->editingId = $app->id;
        $this->name = $app->name;
        $this->category = $app->category->value;
        $this->wattage = $app->wattage ?: $app->rated_watts;
        $this->typical_hours_per_day = (float) $app->typical_hours_per_day;
        $this->is_essential = $app->is_essential;
        $this->is_productive = $app->is_productive;
    }

    public function deactivate(int $id): void
    {
        $this->authorize('manage', Appliance::class);
        Appliance::query()->findOrFail($id)->update(['is_active' => false]);
        session()->flash('status', 'Appliance removed from active library.');
    }

    public function resetToFederalDefaults(AssessmentService $assessmentService, TenantContext $tenantContext): void
    {
        $this->authorize('manage', Appliance::class);
        $tenant = $tenantContext->get();
        if ($tenant !== null) {
            $count = $assessmentService->copyFederalAppliancesToTenant($tenant);
            session()->flash('status', "Restored {$count} federal default appliances.");
        }
    }

    public function render(): View
    {
        return view('livewire.assessment.appliance-library', [
            'appliances' => Appliance::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(),
            'categories' => ApplianceCategory::cases(),
        ]);
    }
}
