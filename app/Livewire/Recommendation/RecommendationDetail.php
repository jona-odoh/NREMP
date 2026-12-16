<?php

namespace App\Livewire\Recommendation;

use App\Models\Recommendation;
use App\Models\User;
use App\Services\RecommendationService;
use App\Services\TenantContext;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Recommendation & Cost Estimate — Rural Electrification Decision Support System')]
class RecommendationDetail extends Component
{
    public Recommendation $recommendation;

    public string $approval_note = '';

    public function mount(Recommendation $recommendation): void
    {
        $this->authorize('view', $recommendation);
        $this->recommendation = $recommendation->load([
            'state', 'lga', 'ward', 'community', 'assessment', 'recommender', 'approver', 'activeCostEstimate.costTemplate',
        ]);
    }

    public function regenerate(RecommendationService $service, TenantContext $tenantContext): mixed
    {
        /** @var User $actor */
        $actor = Auth::user();
        $result = $service->generate($actor, $this->recommendation->assessment);

        session()->flash('status', 'Recommendation and cost estimate regenerated. Previous version superseded.');

        $tenant = $tenantContext->get();
        if ($tenant !== null) {
            return redirect()->route('tenant.path.recommendations.show', [
                'tenantSlug' => $tenant->slug,
                'recommendation' => $result['recommendation']->id,
            ]);
        }

        return null;
    }

    public function approve(RecommendationService $service): void
    {
        /** @var User $actor */
        $actor = Auth::user();
        $this->recommendation = $service->approve($actor, $this->recommendation, $this->approval_note ?: null)
            ->load(['state', 'lga', 'ward', 'community', 'assessment', 'recommender', 'approver', 'activeCostEstimate.costTemplate']);

        $this->approval_note = '';
        session()->flash('status', 'Recommendation and cost estimate approved.');
    }

    public function exportPdfStub(): void
    {
        // Step 6 stub: full PDF dossier ships in Step 7.
        Log::info('Recommendation & cost PDF export requested (Step 6 stub).', [
            'recommendation_id' => $this->recommendation->id,
            'tenant_id' => $this->recommendation->tenant_id,
            'user_id' => Auth::id(),
        ]);

        session()->flash('status', 'PDF export logged (stub â€” full PDF dossier ships in Step 7).');
    }

    public function render(TenantContext $tenantContext): View
    {
        return view('livewire.recommendation.recommendation-detail', [
            'tenant' => $tenantContext->get(),
            'estimate' => $this->recommendation->activeCostEstimate,
        ]);
    }
}
