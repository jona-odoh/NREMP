<?php

namespace App\Livewire\SuperAdmin;

use App\Models\SubscriptionPlan;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class PlanList extends Component
{
    public function toggleActive(int $planId): void
    {
        $plan = SubscriptionPlan::query()->findOrFail($planId);
        $plan->update(['is_active' => ! $plan->is_active]);
        session()->flash('status', "Plan \"{$plan->name}\" updated.");
    }

    public function render(): View
    {
        return view('livewire.super-admin.plan-list', [
            'plans' => SubscriptionPlan::query()->withCount('subscriptions')->orderBy('sort_order')->get(),
        ]);
    }
}
