<?php

use App\Livewire\Onboarding\TenantOnboarding;
use App\Models\SubscriptionPlan;
use App\Services\SubscriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('GET /pricing returns 200 with 4 plans, 250,000 NGN, Most Popular badge, and ?plan=state-pro pre-selects on onboarding', function () {
    app(SubscriptionService::class)->seedDefaultPlans();

    $this->get('/pricing')
        ->assertOk()
        ->assertSee('Free Trial')
        ->assertSee('State Basic')
        ->assertSee('State Pro')
        ->assertSee('Federal Enterprise')
        ->assertSee('250,000')
        ->assertSee('Most Popular')
        ->assertSee('Save 10%');

    $statePro = SubscriptionPlan::query()->where('slug', 'state-pro')->firstOrFail();

    Livewire::withQueryParams(['plan' => 'state-pro'])
        ->test(TenantOnboarding::class)
        ->assertSet('subscriptionPlanId', $statePro->id);
});
