<?php

namespace App\Livewire\SuperAdmin;

use App\Enums\UserStatus;
use App\Models\Tenant;
use App\Models\User;
use App\Scopes\TenantScope;
use App\Services\TenantContext;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

#[Layout('layouts.app')]
class UserRoles extends Component
{
    use WithPagination;

    public ?int $selectedTenantId = null;

    public ?int $selectedUserId = null;

    /** @var list<string> */
    public array $selectedRoleNames = [];

    public string $search = '';

    public function assignRoles(): void
    {
        $this->validate([
            'selectedUserId' => ['required', 'integer'],
            'selectedRoleNames' => ['required', 'array', 'min:1'],
        ]);

        $user = User::withoutGlobalScope(TenantScope::class)->findOrFail($this->selectedUserId);
        $teamId = $user->tenant_id ?? TenantContext::FEDERAL_TEAM_ID;

        $previousTeamId = getPermissionsTeamId();
        setPermissionsTeamId($teamId);

        try {
            $user->syncRoles($this->selectedRoleNames);
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        } finally {
            setPermissionsTeamId($previousTeamId);
        }

        session()->flash('status', "Updated roles for {$user->name}.");
        $this->selectedRoleNames = [];
    }

    public function deactivateUser(int $userId): void
    {
        $user = User::withoutGlobalScope(TenantScope::class)->findOrFail($userId);
        $user->update(['status' => UserStatus::Suspended]);
        session()->flash('status', "User {$user->name} deactivated.");
    }

    public function render(): View
    {
        $teamId = $this->selectedTenantId ?? TenantContext::FEDERAL_TEAM_ID;

        $availableRoles = Role::query()
            ->where('tenant_id', $teamId)
            ->orderBy('name')
            ->pluck('name')
            ->all();

        $users = User::withoutGlobalScope(TenantScope::class)
            ->with(['tenant:id,name,slug', 'roles'])
            ->when($this->selectedTenantId !== null, fn ($q) => $q->where('tenant_id', $this->selectedTenantId))
            ->when($this->search !== '', fn ($q) => $q->where('name', 'like', '%'.trim($this->search).'%')->orWhere('email', 'like', '%'.trim($this->search).'%'))
            ->latest('id')
            ->paginate(20);

        $tenantUsers = User::withoutGlobalScope(TenantScope::class)
            ->when($this->selectedTenantId !== null, fn ($q) => $q->where('tenant_id', $this->selectedTenantId))
            ->orderBy('name')
            ->limit(100)
            ->get(['id', 'name', 'email']);

        return view('livewire.super-admin.user-roles', [
            'tenants' => Tenant::query()->orderBy('name')->get(['id', 'name', 'slug']),
            'tenantUsers' => $tenantUsers,
            'availableRoles' => $availableRoles,
            'users' => $users,
        ]);
    }
}
