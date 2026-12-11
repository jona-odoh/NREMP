<?php

namespace App\Livewire\Field;

use App\Actions\RejectPublicReport;
use App\Actions\VerifyPublicReport;
use App\Models\PublicReport;
use App\Models\User;
use App\Services\TenantContext;
use App\Services\VerificationService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Report Review — REMP')]
class ReportDetail extends Component
{
    public PublicReport $report;

    public string $verification_note = '';

    public string $rejection_reason = '';

    public string $changes_note = '';

    public string $reopen_note = '';

    public ?int $assigned_to = null;

    public function mount(PublicReport $report): void
    {
        $this->authorize('view', $report);
        $this->report = $report->load(['state', 'lga', 'ward', 'community', 'assignee', 'verifier', 'verificationLogs.actor']);
        $this->assigned_to = $report->assigned_to;
    }

    public function verify(VerifyPublicReport $action, TenantContext $tenantContext): mixed
    {
        $this->validate([
            'verification_note' => ['required', 'string', 'min:3', 'max:1000'],
        ]);

        /** @var User $actor */
        $actor = Auth::user();
        $action->execute($actor, $this->report, $this->verification_note);

        session()->flash('status', "Report {$this->report->tracking_code} verified successfully.");

        return $this->redirectToQueue($tenantContext);
    }

    public function reject(RejectPublicReport $action, TenantContext $tenantContext): mixed
    {
        $this->validate([
            'rejection_reason' => ['required', 'string', 'min:3', 'max:1000'],
        ]);

        /** @var User $actor */
        $actor = Auth::user();
        $action->execute($actor, $this->report, $this->rejection_reason);

        session()->flash('status', "Report {$this->report->tracking_code} marked as rejected.");

        return $this->redirectToQueue($tenantContext);
    }

    public function requestChanges(VerificationService $verificationService, TenantContext $tenantContext): mixed
    {
        $this->validate([
            'changes_note' => ['required', 'string', 'min:3', 'max:1000'],
        ]);

        /** @var User $actor */
        $actor = Auth::user();
        $verificationService->requestChanges($actor, $this->report, $this->changes_note);

        session()->flash('status', "Clarification requested on report {$this->report->tracking_code}.");

        return $this->redirectToQueue($tenantContext);
    }

    public function assign(VerificationService $verificationService): void
    {
        $this->validate([
            'assigned_to' => ['required', 'integer', 'exists:users,id'],
        ]);

        /** @var User $actor */
        $actor = Auth::user();
        $this->report = $verificationService->assignReport($actor, $this->report, (int) $this->assigned_to)
            ->load(['state', 'lga', 'ward', 'community', 'assignee', 'verifier', 'verificationLogs.actor']);

        session()->flash('status', 'Report officer assignment updated.');
    }

    public function reopen(VerificationService $verificationService, TenantContext $tenantContext): mixed
    {
        $this->validate([
            'reopen_note' => ['required', 'string', 'min:3', 'max:1000'],
        ]);

        /** @var User $actor */
        $actor = Auth::user();
        $verificationService->reopenReport($actor, $this->report, $this->reopen_note);

        session()->flash('status', "Report {$this->report->tracking_code} reopened to pending.");

        return $this->redirectToQueue($tenantContext);
    }

    private function redirectToQueue(TenantContext $tenantContext): mixed
    {
        $tenant = $tenantContext->get();
        if ($tenant !== null && request()->route('tenantSlug') !== null) {
            return redirect()->route('tenant.path.field.queue', ['tenantSlug' => $tenant->slug]);
        }

        if ($tenant !== null) {
            return redirect()->route('tenant.path.field.queue', ['tenantSlug' => $tenant->slug]);
        }

        return redirect()->route('platform.dashboard');
    }

    public function render(TenantContext $tenantContext): View
    {
        return view('livewire.field.report-detail', [
            'tenant' => $tenantContext->get(),
            'officers' => User::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }
}
