<?php

namespace App\Livewire\Field;

use App\Actions\VerifyFieldVisit;
use App\Models\FieldVisit;
use App\Models\User;
use App\Services\FieldCollectionService;
use App\Services\TenantContext;
use App\Services\VerificationService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Field Visit Detail — REMP')]
class VisitDetail extends Component
{
    public FieldVisit $visit;

    public string $verification_note = '';

    public string $rejection_reason = '';

    public function mount(FieldVisit $visit): void
    {
        $this->authorize('view', $visit);
        $this->visit = $visit->load(['state', 'lga', 'ward', 'community', 'collector', 'verifier', 'publicReport', 'verificationLogs.actor']);
    }

    public function verify(VerifyFieldVisit $action): void
    {
        $this->validate([
            'verification_note' => ['required', 'string', 'min:3', 'max:1000'],
        ]);

        /** @var User $actor */
        $actor = Auth::user();
        $this->visit = $action->execute($actor, $this->visit, $this->verification_note)
            ->load(['state', 'lga', 'ward', 'community', 'collector', 'verifier', 'publicReport', 'verificationLogs.actor']);

        $this->verification_note = '';
        session()->flash('status', 'Field visit verified successfully.');
    }

    public function reject(VerificationService $verificationService): void
    {
        $this->validate([
            'rejection_reason' => ['required', 'string', 'min:3', 'max:1000'],
        ]);

        /** @var User $actor */
        $actor = Auth::user();
        $this->visit = $verificationService->rejectVisit($actor, $this->visit, $this->rejection_reason)
            ->load(['state', 'lga', 'ward', 'community', 'collector', 'verifier', 'publicReport', 'verificationLogs.actor']);

        $this->rejection_reason = '';
        session()->flash('status', 'Field visit rejected.');
    }

    public function recall(FieldCollectionService $fieldService): void
    {
        /** @var User $actor */
        $actor = Auth::user();
        $this->visit = $fieldService->recallVisit($actor, $this->visit)
            ->load(['state', 'lga', 'ward', 'community', 'collector', 'verifier', 'publicReport', 'verificationLogs.actor']);

        session()->flash('status', 'Field visit recalled to draft.');
    }

    public function render(TenantContext $tenantContext): View
    {
        return view('livewire.field.visit-detail', [
            'tenant' => $tenantContext->get(),
        ]);
    }
}
