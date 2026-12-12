<?php

namespace App\Livewire\SuperAdmin;

use App\Enums\TenantStatus;
use App\Enums\TenantType;
use App\Models\State;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Models\User;
use App\Services\SuperAdminService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class TenantForm extends Component
{
    public ?Tenant $tenant = null;

    public string $name = '';

    public string $slug = '';

    public string $tenantType = 'state';

    public ?int $parentTenantId = null;

    public ?int $stateId = null;

    public string $status = 'trial';

    public string $contactEmail = '';

    public string $contactPhone = '';

    public ?int $subscriptionPlanId = null;

    public int $trialDays = 14;

    public function mount(Tenant|int|string|null $tenant = null): void
    {
        if ($tenant !== null) {
            $resolved = $tenant instanceof Tenant ? $tenant : Tenant::query()->findOrFail((int) $tenant);
            $this->tenant = $resolved;
            $this->name = $resolved->name;
            $this->slug = $resolved->slug;
            $this->tenantType = $resolved->tenant_type->value;
            $this->parentTenantId = $resolved->parent_tenant_id;
            $this->stateId = $resolved->state_id;
            $this->status = $resolved->status->value;
            $this->contactEmail = $resolved->contact_email;
            $this->contactPhone = $resolved->contact_phone ?? '';
            $this->subscriptionPlanId = $resolved->activeSubscription?->subscription_plan_id;
        }
    }

    public function updatedName(): void
    {
        if ($this->tenant === null) {
            $this->slug = Str::slug($this->name);
        }
    }

    public function save(SuperAdminService $service): mixed
    {
        $this->validate([
            'name' => ['required', 'string', 'max:180'],
            'slug' => ['required', 'string', 'max:80', Rule::unique('tenants', 'slug')->ignore($this->tenant?->id)],
            'tenantType' => ['required', 'in:platform,federal,state,lga,partner'],
            'status' => ['required', 'in:active,trial,suspended,onboarding,cancelled'],
            'contactEmail' => ['required', 'email', 'max:160'],
            'trialDays' => ['integer', 'min:0', 'max:365'],
        ]);

        /** @var User $user */
        $user = Auth::user();
        $saved = $service->saveTenant($user, [
            'name' => $this->name,
            'slug' => $this->slug,
            'tenant_type' => $this->tenantType,
            'parent_tenant_id' => $this->parentTenantId,
            'state_id' => $this->tenantType === 'state' ? $this->stateId : null,
            'status' => $this->status,
            'contact_email' => $this->contactEmail,
            'contact_phone' => $this->contactPhone,
            'subscription_plan_id' => $this->subscriptionPlanId,
            'trial_days' => $this->trialDays,
        ], $this->tenant);

        session()->flash('status', "Tenant \"{$saved->name}\" saved.");

        return $this->redirectRoute('super-admin.tenants.index');
    }

    public function render(): View
    {
        return view('livewire.super-admin.tenant-form', [
            'types' => TenantType::cases(),
            'statuses' => TenantStatus::cases(),
            'parents' => Tenant::query()->whereIn('tenant_type', ['platform', 'federal'])->orderBy('name')->get(['id', 'name', 'tenant_type']),
            'states' => State::query()->orderBy('name')->get(['id', 'name', 'code']),
            'plans' => SubscriptionPlan::query()->where('is_active', true)->orderBy('sort_order')->get(),
        ]);
    }
}
