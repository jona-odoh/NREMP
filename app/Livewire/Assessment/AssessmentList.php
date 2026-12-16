<?php

namespace App\Livewire\Assessment;

use App\Enums\AssessmentStatus;
use App\Enums\FrdLevel;
use App\Models\Assessment;
use App\Models\Lga;
use App\Models\User;
use App\Models\Ward;
use App\Services\AssessmentService;
use App\Services\TenantContext;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Energy Needs Assessments — Rural Electrification Decision Support System')]
class AssessmentList extends Component
{
    use WithPagination;

    public string $search = '';

    public ?int $lga_id = null;

    public ?int $ward_id = null;

    public string $frd_level = '';

    public string $status = '';

    public string $date_from = '';

    public string $date_to = '';

    public function mount(): void
    {
        $this->authorize('viewAny', Assessment::class);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedLgaId(): void
    {
        $this->ward_id = null;
        $this->resetPage();
    }

    public function recalculate(int $assessmentId, AssessmentService $assessmentService, TenantContext $tenantContext): mixed
    {
        /** @var User $actor */
        $actor = Auth::user();
        $assessment = Assessment::query()->findOrFail($assessmentId);

        $newAssessment = $assessmentService->recalculateAssessment($actor, $assessment);
        session()->flash('status', 'Assessment recalculated with current parameters. Previous record marked as superseded.');

        $tenant = $tenantContext->get();
        if ($tenant !== null) {
            return redirect()->route('tenant.path.assessments.show', [
                'tenantSlug' => $tenant->slug,
                'assessment' => $newAssessment->id,
            ]);
        }

        return null;
    }

    public function render(TenantContext $tenantContext): View
    {
        $baseQuery = Assessment::query()
            ->when($this->search !== '', function (Builder $q): void {
                $term = trim($this->search);
                $q->whereHas('community', fn (Builder $c) => $c->where('name', 'like', "%{$term}%"));
            })
            ->when($this->lga_id !== null, fn (Builder $q) => $q->where('lga_id', $this->lga_id))
            ->when($this->ward_id !== null, fn (Builder $q) => $q->where('ward_id', $this->ward_id))
            ->when($this->frd_level !== '', fn (Builder $q) => $q->where('frd_level', $this->frd_level))
            ->when($this->status !== '', fn (Builder $q) => $q->where('status', $this->status))
            ->when($this->date_from !== '', fn (Builder $q) => $q->whereDate('created_at', '>=', $this->date_from))
            ->when($this->date_to !== '', fn (Builder $q) => $q->whereDate('created_at', '<=', $this->date_to));

        $activeQuery = Assessment::query()->whereIn('status', [AssessmentStatus::Calculated->value, AssessmentStatus::Approved->value]);

        $stats = [
            'total_assessed' => (clone $activeQuery)->count(),
            'avg_demand_kw' => round((float) ((clone $activeQuery)->avg('total_demand_kw') ?? 0), 2),
            'critical_count' => (clone $activeQuery)->where('frd_level', FrdLevel::Critical)->count(),
            'total_demand_kw' => round((float) (clone $activeQuery)->sum('total_demand_kw'), 2),
        ];

        $lgas = Lga::query()->orderBy('name')->get(['id', 'name']);
        $wards = $this->lga_id !== null
            ? Ward::query()->where('lga_id', $this->lga_id)->orderBy('name')->get(['id', 'name'])
            : collect();

        return view('livewire.assessment.assessment-list', [
            'tenant' => $tenantContext->get(),
            'assessments' => $baseQuery->with(['community', 'lga', 'assessor'])->latest()->paginate(20),
            'stats' => $stats,
            'lgas' => $lgas,
            'wards' => $wards,
            'frdLevels' => FrdLevel::cases(),
            'statuses' => AssessmentStatus::cases(),
        ]);
    }
}
