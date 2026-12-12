<?php

namespace App\Livewire\Onboarding;

use App\Enums\TenantType;
use App\Models\State;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Models\User;
use App\Services\OnboardingService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.public')]
class TenantOnboarding extends Component
{
    use WithFileUploads;

    public int $step = 1;

    // Step 1: Organisation
    public string $organisationName = '';

    public string $slugPreview = '';

    public string $tenantType = 'state';

    public string $contactName = '';

    public string $contactEmail = '';

    public string $contactPhone = '';

    public string $password = '';

    public string $passwordConfirmation = '';

    public bool $acceptTerms = false;

    // Step 2: Location & Plan
    public ?int $stateId = null;

    public ?int $subscriptionPlanId = null;

    // Step 3: Verification state
    public ?string $createdTenantSlug = null;

    public bool $requiresPayment = false;

    // Step 4: Workspace setup (after verification)
    /** @var mixed */
    public $logo = null;

    /** @var list<array{email: string, role: string}> */
    public array $invites = [
        ['email' => '', 'role' => 'Energy Analyst'],
        ['email' => '', 'role' => 'LGA Officer'],
        ['email' => '', 'role' => 'Field Collector'],
    ];

    public function mount(): void
    {
        if (request()->query('step') === '4' && Auth::check()) {
            $this->step = 4;
            /** @var User $user */
            $user = Auth::user();
            $this->createdTenantSlug = $user->tenant?->slug;
            $this->stateId = $user->state_id;
        }

        $requestedPlan = (string) request()->query('plan', '');
        $planSlug = $requestedPlan === 'trial' ? 'free-trial' : $requestedPlan;

        $selected = $planSlug !== ''
            ? SubscriptionPlan::query()->where('slug', $planSlug)->first()
            : null;

        if ($selected === null) {
            $selected = SubscriptionPlan::query()->where('slug', 'free-trial')->first();
        }

        $this->subscriptionPlanId = $selected?->id;
    }

    public function updatedOrganisationName(OnboardingService $service): void
    {
        $this->slugPreview = $this->organisationName !== '' ? $service->generateUniqueSlug($this->organisationName) : '';
    }

    public function nextFromStep1(): void
    {
        $this->validate([
            'organisationName' => ['required', 'string', 'min:3', 'max:180'],
            'tenantType' => ['required', 'in:state,federal,partner,lga'],
            'contactName' => ['required', 'string', 'min:2', 'max:150'],
            'contactEmail' => ['required', 'email', 'max:160', 'unique:users,email'],
            'contactPhone' => ['required', 'regex:/^(\+234|0)[789][01]\d{8}$/'],
            'password' => ['required', 'string', 'min:8', 'same:passwordConfirmation'],
            'acceptTerms' => ['accepted'],
        ], [
            'contactEmail.unique' => 'An account with this email exists — login instead.',
            'contactPhone.regex' => 'Enter a valid Nigerian phone number (e.g. +2348031234567 or 08031234567).',
        ]);

        $this->step = 2;
    }

    public function submitOnboarding(OnboardingService $service): void
    {
        $this->validate([
            'stateId' => [$this->tenantType === 'state' ? 'required' : 'nullable', 'integer'],
            'subscriptionPlanId' => ['nullable', 'integer'],
        ]);

        $result = $service->createTenantFromOnboarding([
            'organisation_name' => $this->organisationName,
            'tenant_type' => $this->tenantType,
            'state_id' => $this->tenantType === 'state' ? $this->stateId : null,
            'contact_name' => $this->contactName,
            'contact_email' => $this->contactEmail,
            'contact_phone' => $this->contactPhone,
            'password' => $this->password,
            'subscription_plan_id' => $this->subscriptionPlanId,
        ]);

        $this->createdTenantSlug = $result['tenant']->slug;
        $this->requiresPayment = $result['requires_payment'];
        $this->step = 3;
    }

    public function finishWorkspaceSetup(OnboardingService $service): mixed
    {
        $this->validate([
            'logo' => ['nullable', 'image', 'max:2048'],
        ]);

        /** @var User|null $user */
        $user = Auth::user();
        abort_if($user === null || $user->tenant === null, 403);

        $logoPath = null;
        if ($this->logo !== null && method_exists($this->logo, 'store')) {
            $logoPath = (string) $this->logo->store("{$user->tenant->slug}/branding", 'public');
        }

        $service->completeWorkspaceSetup($user->tenant, $user, $logoPath, $this->invites);

        if ($this->requiresPayment) {
            return $this->redirectRoute('tenant.path.billing', ['tenantSlug' => $user->tenant->slug]);
        }

        return $this->redirectRoute('onboarding.success', ['tenant' => $user->tenant->slug]);
    }

    public function render(): View
    {
        $takenStateIds = Tenant::query()
            ->where('tenant_type', TenantType::State->value)
            ->whereNotNull('state_id')
            ->pluck('state_id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();

        $federalExists = Tenant::query()->where('tenant_type', TenantType::Federal->value)->exists();

        return view('livewire.onboarding.tenant-onboarding', [
            'states' => State::query()->orderBy('name')->get(['id', 'name', 'code']),
            'takenStateIds' => $takenStateIds,
            'federalExists' => $federalExists,
            'plans' => SubscriptionPlan::query()->where('is_active', true)->orderBy('sort_order')->get(),
            'previewSlug' => $this->slugPreview !== '' ? $this->slugPreview : Str::slug($this->organisationName),
        ]);
    }
}
