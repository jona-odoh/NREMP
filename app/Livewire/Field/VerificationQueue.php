<?php

namespace App\Livewire\Field;

use App\Enums\ReportSource;
use App\Enums\ReportStatus;
use App\Enums\UserRole;
use App\Exports\PublicReportsExport;
use App\Models\Lga;
use App\Models\PublicReport;
use App\Models\User;
use App\Models\Ward;
use App\Services\TenantContext;
use App\Services\VerificationService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

#[Layout('layouts.app')]
#[Title('Verification Queue — REMP')]
class VerificationQueue extends Component
{
    use WithPagination;

    public string $search = '';

    public string $status = '';

    public ?int $lga_id = null;

    public ?int $ward_id = null;

    public string $source = '';

    public string $date_from = '';

    public string $date_to = '';

    /** @var list<int> */
    public array $selectedIds = [];

    public ?int $bulkAssigneeId = null;

    public function mount(): void
    {
        $this->authorize('viewAny', PublicReport::class);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function updatedLgaId(): void
    {
        $this->ward_id = null;
        $this->resetPage();
    }

    public function bulkAssign(VerificationService $verificationService): void
    {
        /** @var User $actor */
        $actor = Auth::user();

        if ($this->bulkAssigneeId === null || $this->selectedIds === []) {
            return;
        }

        $reports = $verificationService->scopedReportsQuery($actor)
            ->whereIn('id', $this->selectedIds)
            ->get();

        foreach ($reports as $report) {
            $verificationService->assignReport($actor, $report, $this->bulkAssigneeId);
        }

        $count = $reports->count();
        $this->selectedIds = [];
        $this->bulkAssigneeId = null;
        session()->flash('status', "Assigned {$count} report(s) to selected LGA Officer.");
    }

    public function exportExcel(VerificationService $verificationService): BinaryFileResponse
    {
        /** @var User $actor */
        $actor = Auth::user();
        $reports = $this->filteredQuery($verificationService, $actor)
            ->with(['state', 'lga', 'ward', 'community'])
            ->get();

        return Excel::download(
            new PublicReportsExport($reports),
            'remp-verification-queue-'.now()->format('Ymd-His').'.xlsx',
        );
    }

    /**
     * @return Builder<PublicReport>
     */
    private function filteredQuery(VerificationService $verificationService, User $user): Builder
    {
        return $verificationService->scopedReportsQuery($user)
            ->when($this->search !== '', function (Builder $q): void {
                $term = trim($this->search);
                $q->where(function (Builder $sub) use ($term): void {
                    $sub->where('tracking_code', 'like', "%{$term}%")
                        ->orWhere('community_name', 'like', "%{$term}%")
                        ->orWhereHas('community', fn (Builder $c) => $c->where('name', 'like', "%{$term}%"));
                });
            })
            ->when($this->status !== '', fn (Builder $q) => $q->where('status', $this->status))
            ->when($this->lga_id !== null, fn (Builder $q) => $q->where('lga_id', $this->lga_id))
            ->when($this->ward_id !== null, fn (Builder $q) => $q->where('ward_id', $this->ward_id))
            ->when($this->source !== '', fn (Builder $q) => $q->where('source', $this->source))
            ->when($this->date_from !== '', fn (Builder $q) => $q->whereDate('created_at', '>=', $this->date_from))
            ->when($this->date_to !== '', fn (Builder $q) => $q->whereDate('created_at', '<=', $this->date_to))
            ->latest();
    }

    public function render(VerificationService $verificationService, TenantContext $tenantContext): View
    {
        /** @var User $user */
        $user = Auth::user();
        $tenant = $tenantContext->get();

        $isUnassignedOfficer = $user->hasRoleInTenant(UserRole::LgaOfficer)
            && ! $user->hasRoleInTenant(UserRole::StateAdmin)
            && ! $user->isSuperAdmin()
            && $user->effectiveLgaIds() === [];

        $lgas = Lga::query()
            ->when(
                $user->hasRoleInTenant(UserRole::LgaOfficer) && ! $user->hasRoleInTenant(UserRole::StateAdmin) && ! $user->isSuperAdmin(),
                fn (Builder $q) => $q->whereIn('id', $user->effectiveLgaIds()),
            )
            ->orderBy('name')
            ->get(['id', 'name']);

        $wards = $this->lga_id !== null
            ? Ward::query()->where('lga_id', $this->lga_id)->orderBy('name')->get(['id', 'name'])
            : collect();

        $officers = User::query()->orderBy('name')->get(['id', 'name']);

        return view('livewire.field.verification-queue', [
            'tenant' => $tenant,
            'reports' => $this->filteredQuery($verificationService, $user)
                ->with(['lga', 'ward', 'community', 'assignee'])
                ->paginate(20),
            'stats' => $verificationService->queueStats($user),
            'lgas' => $lgas,
            'wards' => $wards,
            'officers' => $officers,
            'statuses' => ReportStatus::cases(),
            'sources' => ReportSource::cases(),
            'isUnassignedOfficer' => $isUnassignedOfficer,
            'canAssign' => $user->isSuperAdmin() || $user->hasRoleInTenant(UserRole::StateAdmin),
        ]);
    }
}
