<?php

namespace App\Livewire\Assessment;

use App\Models\Assessment;
use App\Models\User;
use App\Services\AssessmentService;
use App\Services\TenantContext;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Assessment Dossier — Rural Electrification Decision Support System')]
class AssessmentDetail extends Component
{
    public Assessment $assessment;

    public function mount(Assessment $assessment): void
    {
        $this->authorize('view', $assessment);
        $this->assessment = $assessment->load(['state', 'lga', 'ward', 'community', 'assessor', 'institutions', 'supersededBy']);
    }

    public function recalculate(AssessmentService $assessmentService, TenantContext $tenantContext): mixed
    {
        /** @var User $actor */
        $actor = Auth::user();
        $newAssessment = $assessmentService->recalculateAssessment($actor, $this->assessment);

        session()->flash('status', 'New assessment calculated with current parameters. Previous record marked as superseded.');

        $tenant = $tenantContext->get();
        if ($tenant !== null) {
            return redirect()->route('tenant.path.assessments.show', [
                'tenantSlug' => $tenant->slug,
                'assessment' => $newAssessment->id,
            ]);
        }

        return null;
    }

    public function exportPdfStub(): void
    {
        // Step 5 stub: real PDF dossier generation implemented in Step 7.
        Log::info('Assessment PDF dossier export requested (Step 5 stub).', [
            'assessment_id' => $this->assessment->id,
            'tenant_id' => $this->assessment->tenant_id,
            'user_id' => Auth::id(),
        ]);

        session()->flash('status', 'PDF dossier export queued (stub â€” full PDF engine ships in Step 7).');
    }

    public function render(TenantContext $tenantContext): View
    {
        $snapshot = $this->assessment->parameters_snapshot;
        $breakdown = is_array($snapshot['frd_breakdown'] ?? null)
            ? $snapshot['frd_breakdown']
            : ['base' => 0, 'households' => 0, 'institutions' => 0, 'demand' => 0, 'outage' => 0];

        return view('livewire.assessment.assessment-detail', [
            'tenant' => $tenantContext->get(),
            'breakdown' => $breakdown,
        ]);
    }
}
