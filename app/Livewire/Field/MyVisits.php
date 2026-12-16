<?php

namespace App\Livewire\Field;

use App\Actions\SubmitFieldVisit;
use App\Enums\VisitStatus;
use App\Models\FieldDraft;
use App\Models\FieldVisit;
use App\Models\User;
use App\Services\FieldCollectionService;
use App\Services\TenantContext;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Field Visits — Rural Electrification Decision Support System')]
class MyVisits extends Component
{
    use WithPagination;

    public string $status = '';

    public string $date_from = '';

    public string $date_to = '';

    public function mount(): void
    {
        $this->authorize('viewAny', FieldVisit::class);
    }

    public function submitDraftVisit(int $visitId, SubmitFieldVisit $submitAction): void
    {
        /** @var User $actor */
        $actor = Auth::user();
        $visit = FieldVisit::query()->findOrFail($visitId);

        $submitAction->execute($actor, $visit);
        session()->flash('status', 'Field visit submitted for verification.');
    }

    public function discardDraft(int $draftId): void
    {
        $draft = FieldDraft::query()->where('user_id', Auth::id())->findOrFail($draftId);
        $draft->delete();
        session()->flash('status', 'Draft discarded.');
    }

    public function render(FieldCollectionService $fieldService, TenantContext $tenantContext): View
    {
        /** @var User $user */
        $user = Auth::user();

        $visits = $fieldService->scopedVisitsQuery($user)
            ->with(['community', 'lga', 'collector'])
            ->when($this->status !== '', fn (Builder $q) => $q->where('visit_status', $this->status))
            ->when($this->date_from !== '', fn (Builder $q) => $q->whereDate('visit_date', '>=', $this->date_from))
            ->when($this->date_to !== '', fn (Builder $q) => $q->whereDate('visit_date', '<=', $this->date_to))
            ->latest('visit_date')
            ->paginate(20);

        $serverDrafts = FieldDraft::query()
            ->where('user_id', $user->id)
            ->with('community')
            ->latest()
            ->get();

        return view('livewire.field.my-visits', [
            'tenant' => $tenantContext->get(),
            'visits' => $visits,
            'serverDrafts' => $serverDrafts,
            'statuses' => VisitStatus::cases(),
        ]);
    }
}
