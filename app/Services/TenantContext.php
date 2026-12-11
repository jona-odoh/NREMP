<?php

namespace App\Services;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class TenantContext
{
    public const int FEDERAL_TEAM_ID = 0;

    private ?Tenant $tenant = null;

    public function set(?Tenant $tenant): void
    {
        $this->tenant = $tenant;

        if ($tenant !== null) {
            app()->instance('currentTenant', $tenant);
            setPermissionsTeamId($tenant->id);
        } else {
            app()->forgetInstance('currentTenant');
            setPermissionsTeamId(self::FEDERAL_TEAM_ID);
        }
    }

    public function get(): ?Tenant
    {
        return $this->tenant;
    }

    public function id(): ?int
    {
        if ($this->tenant !== null) {
            return $this->tenant->id;
        }

        if (Auth::hasUser()) {
            /** @var User|null $user */
            $user = Auth::user();

            return $user?->tenant_id;
        }

        return null;
    }

    public function hasTenant(): bool
    {
        return $this->id() !== null;
    }

    public function clear(): void
    {
        $this->set(null);
    }
}
