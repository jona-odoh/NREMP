<?php

namespace App\Livewire\Planning;

use App\Enums\AssessmentStatus;
use App\Enums\RecommendationStatus;
use App\Models\Lga;
use App\Models\PrioritisationRun;
use App\Models\Recommendation;
use App\Models\State;
use App\Models\User;
use App\Scopes\TenantScope;
use App\Services\PrioritisationService;
use App\Services\TenantContext;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class CreatePrioritisationRun extends Component
{
    public string $name = '';

    public string $scope = 'state';

    public ?int $stateId = null;

    public ?int $lgaId = null;

    public int $weightNeed = 30;

    public int $weightPopulation = 25;

    public int $weightInstitutions = 20;

    public int $weightCostEffectiveness = 15;

    public int $weightFeasibility = 10;

    public bool $equityModifierEnabled = false;

    public float $equityBoostValue = 5.0;

    public string $notes = '';

    public function mount(TenantContext $tenantContext): void
    {
        /** @var User $user */
        $user = Auth::user();
        $tenant = $tenantContext->get();

        if ($tenant !== null) {
            $this->scope = 'state';
            $this->stateId = $tenant->state_id;
            $this->name = ($tenant->state->name ?? $tenant->name).' Q'.now()->quarter.' '.now()->year.' Prioritisation';
        } else {
            $this->scope = $user->isSuperAdmin() ? 'national' : 'state';
            $this->stateId = $user->state_id;
            $this->name = $this->scope === 'national'
                ? 'National Top 500 — '.now()->year
                : 'State Q'.now()->quarter.' '.now()->year.' Prioritisation';
        }

        abort_unless(
            Gate::forUser($user)->allows('create', [PrioritisationRun::class, $this->scope, $this->stateId]),
            403,
        );
    }

    public function updatedScope(): void
    {
        if ($this->scope !== 'national') {
            $this->equityModifierEnabled = false;
        }
        if ($this->scope !== 'lga') {
            $this->lgaId = null;
        }
    }

    public function getWeightSumProperty(): int
    {
        return $this->weightNeed
            + $this->weightPopulation
            + $this->weightInstitutions
            + $this->weightCostEffectiveness
            + $this->weightFeasibility;
    }

    public function submit(PrioritisationService $service, TenantContext $tenantContext): mixed
    {
        $this->validate([
            'name' => ['required', 'string', 'max:200'],
            'scope' => ['required', 'in:state,lga,national'],
            'stateId' => ['nullable', 'integer'],
            'lgaId' => ['nullable', 'integer'],
            'weightNeed' => ['required', 'integer', 'min:0', 'max:100'],
            'weightPopulation' => ['required', 'integer', 'min:0', 'max:100'],
            'weightInstitutions' => ['required', 'integer', 'min:0', 'max:100'],
            'weightCostEffectiveness' => ['required', 'integer', 'min:0', 'max:100'],
            'weightFeasibility' => ['required', 'integer', 'min:0', 'max:100'],
            'equityBoostValue' => ['numeric', 'min:0', 'max:10'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        /** @var User $user */
        $user = Auth::user();
        $tenant = $tenantContext->get();

        $run = $service->createRun($user, [
            'name' => $this->name,
            'scope' => $this->scope,
            'tenant_id' => $tenant?->id,
            'state_id' => $this->scope === 'national' ? null : $this->stateId,
            'lga_id' => $this->scope === 'lga' ? $this->lgaId : null,
            'weights' => [
                'need' => $this->weightNeed,
                'population' => $this->weightPopulation,
                'institutions' => $this->weightInstitutions,
                'cost_effectiveness' => $this->weightCostEffectiveness,
                'feasibility' => $this->weightFeasibility,
            ],
            'equity_modifier_enabled' => $this->scope === 'national' && $this->equityModifierEnabled,
            'equity_boost_value' => $this->equityBoostValue,
            'notes' => $this->notes !== '' ? $this->notes : null,
        ]);

        session()->flash('status', "Prioritisation run \"{$run->name}\" completed with {$run->total_communities_ranked} communities ranked.");

        if ($tenant !== null) {
            return $this->redirectRoute('tenant.path.prioritisation.show', [
                'tenantSlug' => $tenant->slug,
                'run' => $run->id,
            ]);
        }

        return $this->redirectRoute('prioritisation.show', ['run' => $run->id]);
    }

    public function render(TenantContext $tenantContext): View
    {
        /** @var User $user */
        $user = Auth::user();
        $tenant = $tenantContext->get();

        $eligibleQuery = Recommendation::withoutGlobalScope(TenantScope::class)
            ->whereIn('status', [RecommendationStatus::Generated->value, RecommendationStatus::Approved->value])
            ->whereHas('assessment', fn ($q) => $q->whereIn('status', [AssessmentStatus::Calculated->value, AssessmentStatus::Approved->value]))
            ->whereHas('activeCostEstimate');

        if ($this->scope !== 'national' && $tenant !== null) {
            $eligibleQuery->where('tenant_id', $tenant->id);
        }
        if ($this->scope === 'state' && $this->stateId !== null) {
            $eligibleQuery->where('state_id', $this->stateId);
        }
        if ($this->scope === 'lga' && $this->lgaId !== null) {
            $eligibleQuery->where('lga_id', $this->lgaId);
        }

        $eligibleCount = $eligibleQuery->distinct('community_id')->count('community_id');

        $states = $tenant !== null
            ? State::query()->where('id', $tenant->state_id)->get()
            : State::query()->orderBy('name')->get();

        $lgas = $this->stateId !== null
            ? Lga::withoutGlobalScope(TenantScope::class)->where('state_id', $this->stateId)->orderBy('name')->get()
            : collect();

        return view('livewire.planning.create-prioritisation-run', [
            'currentTenant' => $tenant,
            'isSuperAdmin' => $user->isSuperAdmin(),
            'states' => $states,
            'lgas' => $lgas,
            'eligibleCount' => $eligibleCount,
        ]);
    }
}
