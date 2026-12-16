<?php

namespace App\Livewire\Tenant;

use App\Enums\UserRole;
use App\Models\Lga;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantContext;
use App\Services\TenantService;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Team & Invitations — Rural Electrification Decision Support System')]
class InviteUser extends Component
{
    public Tenant $tenant;

    public string $name = '';

    public string $email = '';

    public string $phone = '';

    public string $role = 'LGA Officer';

    /** @var list<int> */
    public array $assigned_lga_ids = [];

    public function mount(TenantContext $tenantContext): void
    {
        $tenant = $tenantContext->get();
        abort_if($tenant === null, 404);

        $this->authorize('create', User::class);
        $this->tenant = $tenant;
    }

    public function invite(TenantService $tenantService): void
    {
        $this->authorize('create', User::class);

        $allowedRoles = array_map(static fn (UserRole $r): string => $r->value, UserRole::tenantRoles());

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'phone' => ['nullable', 'string', 'max:40'],
            'role' => ['required', Rule::in($allowedRoles)],
            'assigned_lga_ids' => ['array'],
            'assigned_lga_ids.*' => ['integer', 'exists:lgas,id'],
        ]);

        $tenantService->inviteUser($this->tenant, [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?: null,
            'role' => $validated['role'],
            'assigned_lga_ids' => array_map(static fn (mixed $id): int => (int) $id, $validated['assigned_lga_ids']),
        ]);

        $this->reset(['name', 'email', 'phone', 'assigned_lga_ids']);
        session()->flash('status', 'Invitation queued and user account created.');
    }

    public function render(): View
    {
        return view('livewire.tenant.invite-user', [
            'roles' => UserRole::tenantRoles(),
            'lgas' => Lga::query()->orderBy('name')->get(['id', 'name']),
            'users' => User::query()->with('roles')->orderBy('name')->get(),
        ]);
    }
}
