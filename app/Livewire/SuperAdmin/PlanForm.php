<?php

namespace App\Livewire\SuperAdmin;

use App\Models\SubscriptionPlan;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class PlanForm extends Component
{
    public ?SubscriptionPlan $plan = null;

    public string $name = '';

    public string $slug = '';

    public string $priceNgn = '0';

    public string $billingCycle = 'monthly';

    public int $trialDays = 0;

    public int $maxUsers = 20;

    public int $maxCommunities = 5000;

    public int $maxStates = 1;

    public bool $featGis = true;

    public bool $featPrioritisation = true;

    public bool $featReports = true;

    public bool $featComparison = false;

    public bool $featApi = false;

    public bool $isActive = true;

    public int $sortOrder = 10;

    public function mount(SubscriptionPlan|int|string|null $plan = null): void
    {
        if ($plan !== null) {
            $resolved = $plan instanceof SubscriptionPlan ? $plan : SubscriptionPlan::query()->findOrFail((int) $plan);
            $this->plan = $resolved;
            $this->name = $resolved->name;
            $this->slug = $resolved->slug;
            $this->priceNgn = (string) $resolved->price_ngn;
            $this->billingCycle = $resolved->billing_cycle;
            $this->trialDays = $resolved->trial_days;
            $this->maxUsers = $resolved->max_users;
            $this->maxCommunities = $resolved->max_communities;
            $this->maxStates = $resolved->max_states;
            $this->featGis = (bool) ($resolved->features['gis'] ?? true);
            $this->featPrioritisation = (bool) ($resolved->features['prioritisation'] ?? true);
            $this->featReports = (bool) ($resolved->features['reports'] ?? true);
            $this->featComparison = (bool) ($resolved->features['comparison'] ?? false);
            $this->featApi = (bool) ($resolved->features['api'] ?? false);
            $this->isActive = $resolved->is_active;
            $this->sortOrder = $resolved->sort_order;
        }
    }

    public function updatedName(): void
    {
        if ($this->plan === null) {
            $this->slug = Str::slug($this->name);
        }
    }

    public function save(): mixed
    {
        $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['required', 'string', 'max:120', Rule::unique('subscription_plans', 'slug')->ignore($this->plan?->id)],
            'priceNgn' => ['required', 'numeric', 'min:0'],
            'billingCycle' => ['required', 'in:monthly,termly,yearly'],
            'trialDays' => ['integer', 'min:0', 'max:365'],
            'maxUsers' => ['integer', 'min:1'],
            'maxCommunities' => ['integer', 'min:0'],
            'maxStates' => ['integer', 'min:1'],
        ]);

        $payload = [
            'name' => trim($this->name),
            'slug' => Str::slug($this->slug),
            'price_ngn' => (float) $this->priceNgn,
            'billing_cycle' => $this->billingCycle,
            'trial_days' => $this->trialDays,
            'max_users' => $this->maxUsers,
            'max_communities' => $this->maxCommunities,
            'max_states' => $this->maxStates,
            'features' => [
                'gis' => $this->featGis,
                'prioritisation' => $this->featPrioritisation,
                'reports' => $this->featReports,
                'comparison' => $this->featComparison,
                'api' => $this->featApi,
            ],
            'is_active' => $this->isActive,
            'sort_order' => $this->sortOrder,
        ];

        if ($this->plan !== null) {
            $this->plan->update($payload);
        } else {
            SubscriptionPlan::query()->create($payload);
        }

        session()->flash('status', 'Subscription plan saved.');

        return $this->redirectRoute('super-admin.plans.index');
    }

    public function render(): View
    {
        return view('livewire.super-admin.plan-form');
    }
}
