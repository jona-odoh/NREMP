<?php

namespace App\Livewire\Recommendation;

use App\Enums\FrdLevel;
use App\Enums\RecommendationStatus;
use App\Enums\SolutionType;
use App\Models\CostEstimate;
use App\Models\Lga;
use App\Models\Recommendation;
use App\Models\User;
use App\Services\RecommendationService;
use App\Services\TenantContext;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Electrification Recommendations — Rural Electrification Decision Support System')]
class RecommendationList extends Component
{
    use WithPagination;

    public string $search = '';

    public string $solution_type = '';

    public string $status = '';

    public string $frd_level = '';

    public ?int $lga_id = null;

    public function mount(): void
    {
        $this->authorize('viewAny', Recommendation::class);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function regenerate(int $recommendationId, RecommendationService $service, TenantContext $tenantContext): mixed
    {
        /** @var User $actor */
        $actor = Auth::user();
        $rec = Recommendation::query()->with('assessment')->findOrFail($recommendationId);

        $result = $service->generate($actor, $rec->assessment);
        session()->flash('status', 'Recommendation and cost estimate regenerated with latest parameters and cost template.');

        $tenant = $tenantContext->get();
        if ($tenant !== null) {
            return redirect()->route('tenant.path.recommendations.show', [
                'tenantSlug' => $tenant->slug,
                'recommendation' => $result['recommendation']->id,
            ]);
        }

        return null;
    }

    public function render(TenantContext $tenantContext): View
    {
        $query = Recommendation::query()
            ->when($this->search !== '', function (Builder $q): void {
                $term = trim($this->search);
                $q->whereHas('community', fn (Builder $c) => $c->where('name', 'like', "%{$term}%"));
            })
            ->when($this->solution_type !== '', fn (Builder $q) => $q->where('solution_type', $this->solution_type))
            ->when($this->status !== '', fn (Builder $q) => $q->where('status', $this->status))
            ->when($this->frd_level !== '', function (Builder $q): void {
                $q->whereHas('assessment', fn (Builder $a) => $a->where('frd_level', $this->frd_level));
            })
            ->when($this->lga_id !== null, fn (Builder $q) => $q->where('lga_id', $this->lga_id));

        $activeRecs = Recommendation::query()
            ->whereIn('status', [RecommendationStatus::Generated->value, RecommendationStatus::Approved->value]);

        $bySolution = [];
        foreach (SolutionType::cases() as $type) {
            $bySolution[$type->value] = [
                'label' => $type->label(),
                'count' => (clone $activeRecs)->where('solution_type', $type->value)->count(),
            ];
        }

        $activeEstimates = CostEstimate::query()
            ->whereIn('status', [RecommendationStatus::Generated->value, RecommendationStatus::Approved->value]);

        $stats = [
            'total' => (clone $activeRecs)->count(),
            'total_capex' => (float) (clone $activeEstimates)->sum('grand_total'),
            'avg_cost_per_hh' => (float) ((clone $activeEstimates)->avg('cost_per_household') ?? 0),
            'by_solution' => $bySolution,
        ];

        return view('livewire.recommendation.recommendation-list', [
            'tenant' => $tenantContext->get(),
            'recommendations' => $query->with(['community', 'lga', 'assessment', 'activeCostEstimate'])->latest()->paginate(20),
            'stats' => $stats,
            'lgas' => Lga::query()->orderBy('name')->get(['id', 'name']),
            'solutionTypes' => SolutionType::cases(),
            'statuses' => RecommendationStatus::cases(),
            'frdLevels' => FrdLevel::cases(),
        ]);
    }
}
