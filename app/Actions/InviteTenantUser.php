<?php

namespace App\Actions;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Tenant;
use App\Models\User;
use App\Notifications\TenantUserInvitation;
use App\Scopes\TenantScope;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class InviteTenantUser
{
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
    public function execute(Tenant $tenant, array $data): User
    {
        $role = $data['role'] instanceof UserRole
            ? $data['role']
            : UserRole::from($data['role']);

        $temporaryPassword = Str::password(14);

        $assignedLgaIds = isset($data['assigned_lga_ids'])
            ? array_values(array_unique(array_map(static fn (mixed $id): int => (int) $id, $data['assigned_lga_ids'])))
            : null;

        $assignedWardIds = isset($data['assigned_ward_ids'])
            ? array_values(array_unique(array_map(static fn (mixed $id): int => (int) $id, $data['assigned_ward_ids'])))
            : null;

        $user = User::withoutGlobalScope(TenantScope::class)->create([
            'tenant_id' => $tenant->id,
            'state_id' => $tenant->state_id,
            'lga_id' => $data['lga_id'] ?? ($assignedLgaIds[0] ?? null),
            'assigned_lga_ids' => $assignedLgaIds,
            'assigned_ward_ids' => $assignedWardIds,
            'name' => $data['name'],
            'email' => strtolower(trim($data['email'])),
            'phone' => $data['phone'] ?? null,
            'status' => UserStatus::Invited,
            'password' => Hash::make($temporaryPassword),
        ]);

        $previousTeamId = getPermissionsTeamId();
        setPermissionsTeamId($tenant->id);
        $user->assignRole($role->value);
        setPermissionsTeamId($previousTeamId);

        $user->notify(new TenantUserInvitation($tenant, $role, $temporaryPassword));

        return $user;
    }
}
