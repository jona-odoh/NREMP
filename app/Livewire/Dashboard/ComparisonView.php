<?php

namespace App\Livewire\Dashboard;

use App\Enums\UserRole;
use App\Exports\StateComparisonExport;
use App\Models\State;
use App\Models\User;
use App\Services\DashboardService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

#[Layout('layouts.app')]
class ComparisonView extends Component
{
    /** @var list<int> */
    public array $selectedStateIds = [];

    public function mount(): void
    {
        /** @var User $user */
        $user = Auth::user();
        $allowed = $user->isSuperAdmin()
            || $user->hasRoleInTenant(UserRole::StateAdmin)
            || $user->hasRoleInTenant(UserRole::EnergyAnalyst);

        abort_unless($allowed, 403);

        $defaults = State::query()
            ->whereIn('code', ['KG', 'NG', 'KW', 'NS'])
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();

        $this->selectedStateIds = $defaults !== []
            ? $defaults
            : State::query()->orderBy('name')->limit(4)->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();
    }

    public function toggleState(int $stateId): void
    {
        if (in_array($stateId, $this->selectedStateIds, true)) {
            if (count($this->selectedStateIds) > 2) {
                $this->selectedStateIds = array_values(array_diff($this->selectedStateIds, [$stateId]));
            }

            return;
        }

        if (count($this->selectedStateIds) < 4) {
            $this->selectedStateIds[] = $stateId;
        }
    }

    public function exportExcel(DashboardService $dashboardService): BinaryFileResponse
    {
        $comparison = $dashboardService->getComparisonData($this->selectedStateIds);

        return Excel::download(
            new StateComparisonExport($comparison['rows']),
            'remp-state-comparison-'.now()->format('Y-m-d').'.xlsx',
        );
    }

    public function render(DashboardService $dashboardService): View
    {
        $comparison = $dashboardService->getComparisonData($this->selectedStateIds);

        return view('livewire.dashboard.comparison-view', [
            'allStates' => State::query()->orderBy('name')->get(['id', 'name', 'code']),
            'rows' => $comparison['rows'],
            'insight' => $comparison['insight'],
        ]);
    }
}
