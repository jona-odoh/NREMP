<?php

namespace App\Livewire\SuperAdmin;

use App\Models\Tenant;
use App\Services\PermissionCatalog;
use App\Services\TenantContext;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

#[Layout('layouts.app')]
class RoleBuilder extends Component
{
    public ?int $editingRoleId = null;

    public string $roleName = '';

    public int $targetTenantId = TenantContext::FEDERAL_TEAM_ID;

    /** @var list<string> */
    public array $selectedPermissions = [];

    public function editRole(int $roleId): void
    {
        $role = Role::query()->findOrFail($roleId);
        $this->editingRoleId = $role->id;
        $this->roleName = $role->name;
        $this->targetTenantId = (int) ($role->tenant_id ?? TenantContext::FEDERAL_TEAM_ID);
        $this->selectedPermissions = $role->permissions()->pluck('name')->map(static fn (mixed $n): string => (string) $n)->all();
    }

    public function resetForm(): void
    {
        $this->editingRoleId = null;
        $this->roleName = '';
        $this->targetTenantId = TenantContext::FEDERAL_TEAM_ID;
        $this->selectedPermissions = [];
    }

    public function saveRole(): void
    {
        $this->validate([
            'roleName' => ['required', 'string', 'min:2', 'max:100'],
            'selectedPermissions' => ['array'],
        ]);

        foreach ($this->selectedPermissions as $perm) {
            Permission::findOrCreate($perm, 'web');
        }

        $previousTeamId = getPermissionsTeamId();
        setPermissionsTeamId($this->targetTenantId);

        try {
            if ($this->editingRoleId !== null) {
                $role = Role::query()->findOrFail($this->editingRoleId);
                $role->update(['name' => trim($this->roleName)]);
            } else {
                $role = Role::firstOrCreate([
                    'tenant_id' => $this->targetTenantId,
                    'name' => trim($this->roleName),
                    'guard_name' => 'web',
                ]);
            }

            $role->syncPermissions($this->selectedPermissions);
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        } finally {
            setPermissionsTeamId($previousTeamId);
        }

        session()->flash('status', "Role \"{$role->name}\" saved with ".count($this->selectedPermissions).' permissions.');
        $this->resetForm();
    }

    public function deleteRole(int $roleId): void
    {
        $role = Role::query()->findOrFail($roleId);
        $assignedCount = DB::table('model_has_roles')->where('role_id', $role->id)->count();

        if ($assignedCount > 0) {
            session()->flash('error', "Cannot delete role \"{$role->name}\" — {$assignedCount} user(s) are currently assigned.");

            return;
        }

        $role->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        session()->flash('status', "Role \"{$role->name}\" deleted.");
    }

    public function render(): View
    {
        $roles = Role::query()
            ->withCount('permissions')
            ->orderBy('tenant_id')
            ->orderBy('name')
            ->get();

        $userCounts = DB::table('model_has_roles')
            ->selectRaw('role_id, COUNT(*) as cnt')
            ->groupBy('role_id')
            ->pluck('cnt', 'role_id');

        return view('livewire.super-admin.role-builder', [
            'modules' => PermissionCatalog::modules(),
            'roles' => $roles,
            'userCounts' => $userCounts,
            'tenants' => Tenant::query()->orderBy('name')->get(['id', 'name', 'slug']),
        ]);
    }
}
