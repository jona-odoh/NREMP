<?php

namespace App\Livewire\Planning;

use App\Enums\PrioritisationStatus;
use App\Enums\UserRole;
use App\Models\PrioritisationRun;
use App\Models\User;
use App\Scopes\TenantScope;
use App\Services\PrioritisationService;
use App\Services\TenantContext;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class PrioritisationList extends Component
{
    use WithPagination;

    public string $scopeFilter = '';

    public string $statusFilter = '';

    public string $search = '';

    public function updatingScopeFilter(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function publishRun(int $runId, PrioritisationService $service): void
    {
        /** @var User $user */
        $user = Auth::user();
        $run = PrioritisationRun::withoutGlobalScope(TenantScope::class)->findOrFail($runId);
        $service->publishRun($user, $run);

        session()->flash('status', "Prioritisation run \"{$run->name}\" published.");
    }

    public function archiveRun(int $runId): void
    {
        /** @var User $user */
        $user = Auth::user();
        $run = PrioritisationRun::withoutGlobalScope(TenantScope::class)->findOrFail($runId);
        abort_unless(Gate::forUser($user)->allows('publish', $run), 403);

        $run->update(['status' => PrioritisationStatus::Archived]);
        session()->flash('status', "Prioritisation run \"{$run->name}\" archived.");
    }

    public function render(TenantContext $tenantContext): View
    {
        /** @var User $user */
        $user = Auth::user();
        $tenant = $tenantContext->get();

        $query = $tenant !== null
            ? PrioritisationRun::query()->where('tenant_id', $tenant->id)
            : PrioritisationRun::withoutGlobalScope(TenantScope::class)->when(
                ! $user->isSuperAdmin(),
                fn ($q) => $q->where('tenant_id', $user->tenant_id),
            );

        if ($user->hasRoleInTenant(UserRole::StakeholderViewer) && ! $user->isSuperAdmin()) {
            $query->where('status', PrioritisationStatus::Published->value);
        }

        $runs = $query
            ->with(['state', 'creator'])
            ->when($this->scopeFilter !== '', fn ($q) => $q->where('scope', $this->scopeFilter))
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
            ->when($this->search !== '', fn ($q) => $q->where('name', 'like', '%'.trim($this->search).'%'))
            ->latest('id')
            ->paginate(20);

        return view('livewire.planning.prioritisation-list', [
            'runs' => $runs,
            'currentTenant' => $tenant,
            'canCreate' => Gate::forUser($user)->allows('create', [PrioritisationRun::class, $tenant !== null ? 'state' : 'national', $tenant?->state_id]),
        ]);
    }
}
