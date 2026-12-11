<?php

namespace App\Services;

use App\Actions\CreateTenant;
use App\Actions\InviteTenantUser;
use App\Enums\TenantPlan;
use App\Enums\TenantStatus;
use App\Enums\UserRole;
use App\Models\Community;
use App\Models\Lga;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Ward;
use App\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Collection;

class TenantService
{
    public function __construct(
        private readonly CreateTenant $createTenantAction,
        private readonly InviteTenantUser $inviteTenantUserAction,
    ) {}

    /**
     * @return Collection<int, Tenant>
     */
    public function listTenants(?string $search = null, ?string $status = null): Collection
    {
        return Tenant::query()
            ->with('state')
            ->withCount([
                'lgas' => fn ($q) => $q->withoutGlobalScope(TenantScope::class),
                'wards' => fn ($q) => $q->withoutGlobalScope(TenantScope::class),
                'communities' => fn ($q) => $q->withoutGlobalScope(TenantScope::class),
                'users' => fn ($q) => $q->withoutGlobalScope(TenantScope::class),
            ])
            ->when($search, function ($query, string $term): void {
                $query->where(function ($sub) use ($term): void {
                    $sub->where('name', 'like', "%{$term}%")
                        ->orWhere('slug', 'like', "%{$term}%")
                        ->orWhere('contact_email', 'like', "%{$term}%");
                });
            })
            ->when($status, fn ($query, string $s) => $query->where('status', $s))
            ->orderBy('name')
            ->get();
    }

    /**
     * @param  array{
     *     name: string,
     *     state_id: int|null,
     *     slug?: string|null,
     *     admin_email: string,
     *     admin_name?: string|null,
     *     plan?: TenantPlan|string,
     *     contact_phone?: string|null,
     *     created_by?: int|null,
     * }  $data
     * @return array{tenant: Tenant, admin: User, seeded: array{lgas: int, wards: int}}
     */
    public function createTenant(array $data): array
    {
        return $this->createTenantAction->execute($data);
    }

    /**
     * @param  array{
     *     name: string,
     *     email: string,
     *     role: UserRole|string,
     *     phone?: string|null,
     *     lga_id?: int|null,
     *     assigned_lga_ids?: list<int>|null,
     *     assigned_ward_ids?: list<int>|null,
     * }  $data
     */
    public function inviteUser(Tenant $tenant, array $data): User
    {
        return $this->inviteTenantUserAction->execute($tenant, $data);
    }

    /**
     * @return array{
     *     lgas_count: int,
     *     wards_count: int,
     *     communities_count: int,
     *     users_count: int,
     * }
     */
    public function tenantMetrics(Tenant $tenant): array
    {
        return [
            'lgas_count' => Lga::withoutGlobalScope(TenantScope::class)->where('tenant_id', $tenant->id)->count(),
            'wards_count' => Ward::withoutGlobalScope(TenantScope::class)->where('tenant_id', $tenant->id)->count(),
            'communities_count' => Community::withoutGlobalScope(TenantScope::class)->where('tenant_id', $tenant->id)->count(),
            'users_count' => User::withoutGlobalScope(TenantScope::class)->where('tenant_id', $tenant->id)->count(),
        ];
    }

    /**
     * @return array{total: int, active: int, onboarding: int, suspended: int}
     */
    public function platformSummary(): array
    {
        return [
            'total' => Tenant::query()->count(),
            'active' => Tenant::query()->where('status', TenantStatus::Active)->count(),
            'onboarding' => Tenant::query()->where('status', TenantStatus::Onboarding)->count(),
            'suspended' => Tenant::query()->where('status', TenantStatus::Suspended)->count(),
        ];
    }
}
