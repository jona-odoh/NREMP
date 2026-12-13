<?php

namespace App\Services;

use App\Enums\TenantPlan;
use App\Enums\TenantStatus;
use App\Enums\TenantType;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Models\TenantSubscription;
use App\Models\User;
use App\Notifications\InviteUserNotification;
use App\Notifications\OnboardingEmailVerificationNotification;
use App\Scopes\TenantScope;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OnboardingService
{
    public function __construct(
        private readonly SubscriptionService $subscriptionService,
    ) {}

    /**
     * Generates a unique kebab-case slug, appending -2, -3 on collision.
     */
    public function generateUniqueSlug(string $name): string
    {
        $base = Str::slug($name);
        if ($base === '') {
            $base = 'workspace';
        }

        $candidate = $base;
        $counter = 2;
        while (Tenant::query()->where('slug', $candidate)->exists()) {
            $candidate = "{$base}-{$counter}";
            $counter++;
        }

        return $candidate;
    }

    /**
     * Self-serve tenant signup inside a single DB transaction.
     *
     * @param  array{
     *     organisation_name: string,
     *     tenant_type: string,
     *     state_id?: int|null,
     *     contact_name: string,
     *     contact_email: string,
     *     contact_phone: string,
     *     password: string,
     *     subscription_plan_id?: int|null,
     * }  $data
     * @return array{tenant: Tenant, user: User, subscription: TenantSubscription, verification_url: string, requires_payment: bool}
     *
     * @throws ValidationException
     */
    public function createTenantFromOnboarding(array $data): array
    {
        $type = TenantType::from($data['tenant_type']);
        $email = strtolower(trim($data['contact_email']));
        $stateId = isset($data['state_id']) ? (int) $data['state_id'] : null;

        if (User::withoutGlobalScope(TenantScope::class)->where('email', $email)->exists()) {
            throw ValidationException::withMessages([
                'contact_email' => 'An account with this email exists — login instead.',
            ]);
        }

        if ($type === TenantType::Federal && Tenant::query()->where('tenant_type', TenantType::Federal->value)->exists()) {
            throw ValidationException::withMessages([
                'tenant_type' => 'Federal tenant already exists — contact Super Admin.',
            ]);
        }

        if ($type === TenantType::State) {
            if ($stateId === null) {
                throw ValidationException::withMessages([
                    'state_id' => 'Please select a State for a State tenant.',
                ]);
            }
            if (Tenant::query()->where('tenant_type', TenantType::State->value)->where('state_id', $stateId)->exists()) {
                throw ValidationException::withMessages([
                    'state_id' => 'This State already has an active tenant — contact Super Admin.',
                ]);
            }
        }

        $slug = $this->generateUniqueSlug($data['organisation_name']);

        $platformTenant = Tenant::query()->where('tenant_type', TenantType::Platform->value)->first();
        $federalTenant = Tenant::query()->where('tenant_type', TenantType::Federal->value)->first();

        $parentId = match ($type) {
            TenantType::State, TenantType::Lga => $federalTenant->id ?? $platformTenant?->id,
            default => $platformTenant?->id,
        };

        $this->subscriptionService->seedDefaultPlans();
        $selectedPlan = ! empty($data['subscription_plan_id'])
            ? SubscriptionPlan::query()->find((int) $data['subscription_plan_id'])
            : SubscriptionPlan::query()->where('slug', 'free-trial')->first();

        $requiresPayment = $selectedPlan !== null && (float) $selectedPlan->price_ngn > 0.0;

        /** @var array{tenant: Tenant, user: User, subscription: TenantSubscription} $created */
        $created = DB::transaction(function () use ($data, $type, $slug, $parentId, $stateId, $email, $selectedPlan): array {
            $tenant = Tenant::query()->create([
                'name' => trim($data['organisation_name']),
                'slug' => $slug,
                'tenant_type' => $type,
                'parent_tenant_id' => $parentId,
                'state_id' => $type === TenantType::State ? $stateId : null,
                'domain' => "{$slug}.".config('app.domain', 'remp.com.ng'),
                'status' => TenantStatus::Trial,
                'plan' => match ($type) {
                    TenantType::Federal => TenantPlan::Federal,
                    TenantType::Partner => TenantPlan::Partner,
                    default => TenantPlan::State,
                },
                'contact_email' => $email,
                'contact_phone' => trim($data['contact_phone']),
            ]);

            RoleSeeder::seedRolesForTenant($tenant->id);

            $user = User::withoutGlobalScope(TenantScope::class)->create([
                'tenant_id' => $tenant->id,
                'state_id' => $type === TenantType::State ? $stateId : null,
                'name' => trim($data['contact_name']),
                'email' => $email,
                'phone' => trim($data['contact_phone']),
                'password' => Hash::make($data['password']),
                'status' => UserStatus::Active,
                'email_verified_at' => null,
                'consent_at' => now(),
            ]);

            $roleName = match ($type) {
                TenantType::Partner => UserRole::StakeholderViewer->value,
                default => UserRole::StateAdmin->value,
            };

            $previousTeamId = getPermissionsTeamId();
            setPermissionsTeamId($tenant->id);
            try {
                $user->assignRole($roleName);
            } finally {
                setPermissionsTeamId($previousTeamId);
            }

            $subscription = $this->subscriptionService->createTrial($tenant, $selectedPlan, 14);

            return [
                'tenant' => $tenant,
                'user' => $user,
                'subscription' => $subscription,
            ];
        });

        $verificationUrl = URL::temporarySignedRoute(
            'onboarding.verify-email',
            now()->addHours(24),
            [
                'id' => $created['user']->id,
                'hash' => sha1($created['user']->email),
            ],
        );

        $created['user']->notify(new OnboardingEmailVerificationNotification(
            $created['tenant']->name,
            $verificationUrl,
        ));

        activity('onboarding')
            ->causedBy($created['user'])
            ->performedOn($created['tenant'])
            ->withProperties([
                'tenant_id' => $created['tenant']->id,
                'slug' => $created['tenant']->slug,
                'tenant_type' => $type->value,
            ])
            ->log('Self-serve tenant registered via onboarding wizard');

        return [
            'tenant' => $created['tenant'],
            'user' => $created['user'],
            'subscription' => $created['subscription'],
            'verification_url' => $verificationUrl,
            'requires_payment' => $requiresPayment,
        ];
    }

    public function verifyEmail(User $user): void
    {
        if ($user->email_verified_at === null) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }
    }

    /**
     * Completes Step 4 workspace setup: optional logo + up to 3 team invitations.
     *
     * @param  list<array{email: string, role: string}>  $invites
     */
    public function completeWorkspaceSetup(Tenant $tenant, User $actor, ?string $logoPath = null, array $invites = []): void
    {
        if ($logoPath !== null) {
            $tenant->update(['logo_path' => $logoPath]);
        }

        foreach (array_slice($invites, 0, 3) as $invite) {
            $email = strtolower(trim($invite['email']));
            if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                continue;
            }

            $roleName = trim($invite['role']) !== '' ? trim($invite['role']) : UserRole::EnergyAnalyst->value;
            $signedUrl = URL::temporarySignedRoute('login', now()->addHours(24));

            Notification::route('mail', $email)->notify(new InviteUserNotification(
                $tenant->name,
                $roleName,
                $signedUrl,
            ));
        }

        activity('onboarding')
            ->causedBy($actor)
            ->performedOn($tenant)
            ->withProperties(['tenant_id' => $tenant->id, 'invites_count' => count($invites)])
            ->log('Workspace setup completed');
    }
}
