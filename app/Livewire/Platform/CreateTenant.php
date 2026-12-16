<?php

namespace App\Livewire\Platform;

use App\Enums\TenantPlan;
use App\Models\Tenant;
use App\Services\GeographyService;
use App\Services\TenantService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Onboard State Tenant — Rural Electrification Decision Support System')]
class CreateTenant extends Component
{
    public string $name = '';

    public ?int $state_id = null;

    public string $slug = '';

    public string $admin_name = '';

    public string $admin_email = '';

    public string $plan = 'state';

    public string $contact_phone = '';

    public bool $slugManuallyEdited = false;

    public function updatedName(string $value): void
    {
        if (! $this->slugManuallyEdited) {
            $this->slug = Str::slug($value);
        }
    }

    public function updatedSlug(): void
    {
        $this->slugManuallyEdited = true;
        $this->slug = Str::slug($this->slug);
    }

    public function save(TenantService $tenantService): mixed
    {
        $this->authorize('create', Tenant::class);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'state_id' => ['required', 'integer', 'exists:states,id'],
            'slug' => ['required', 'string', 'max:80', 'alpha_dash', Rule::unique('tenants', 'slug')],
            'admin_name' => ['required', 'string', 'max:255'],
            'admin_email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'plan' => ['required', Rule::in(array_map(static fn (TenantPlan $p): string => $p->value, TenantPlan::cases()))],
            'contact_phone' => ['nullable', 'string', 'max:40'],
        ]);

        $result = $tenantService->createTenant([
            'name' => $validated['name'],
            'state_id' => (int) $validated['state_id'],
            'slug' => $validated['slug'],
            'admin_name' => $validated['admin_name'],
            'admin_email' => $validated['admin_email'],
            'plan' => $validated['plan'],
            'contact_phone' => $validated['contact_phone'] ?: null,
            'created_by' => auth()->id(),
        ]);

        session()->flash(
            'status',
            "Tenant '{$result['tenant']->name}' onboarded successfully ({$result['seeded']['lgas']} LGAs, {$result['seeded']['wards']} Wards seeded).",
        );

        return redirect()->route('platform.tenants.show', ['tenant' => $result['tenant']->id]);
    }

    public function render(GeographyService $geographyService): View
    {
        return view('livewire.platform.create-tenant', [
            'states' => $geographyService->allStates(),
            'plans' => TenantPlan::cases(),
        ]);
    }
}
