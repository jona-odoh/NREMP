<?php

namespace App\Livewire\Assessment;

use App\Models\AssessmentParameter;
use App\Models\User;
use App\Services\AssessmentService;
use App\Services\TenantContext;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Assessment Parameters — Rural Electrification Decision Support System')]
class AssessmentParameters extends Component
{
    public float $distribution_loss_margin = 0.10;

    public float $coincidence_factor_dense = 0.75;

    public float $coincidence_factor_dispersed = 0.60;

    public float $coincidence_factor_clustered = 0.70;

    public float $coincidence_factor_default = 0.70;

    public string $change_reason = '';

    public function mount(AssessmentService $assessmentService, TenantContext $tenantContext): void
    {
        $tenant = $tenantContext->get();
        $resolved = $assessmentService->resolveParameters($tenant?->id, $tenant?->state_id);

        $this->distribution_loss_margin = $resolved['distribution_loss_margin'];
        $this->coincidence_factor_dense = $resolved['coincidence_factor_dense'];
        $this->coincidence_factor_dispersed = $resolved['coincidence_factor_dispersed'];
        $this->coincidence_factor_clustered = $resolved['coincidence_factor_clustered'];
        $this->coincidence_factor_default = $resolved['coincidence_factor_default'];
    }

    public function save(AssessmentService $assessmentService, TenantContext $tenantContext): void
    {
        $this->validate([
            'distribution_loss_margin' => ['required', 'numeric', 'min:0', 'max:0.30'],
            'coincidence_factor_dense' => ['required', 'numeric', 'min:0.30', 'max:0.95'],
            'coincidence_factor_dispersed' => ['required', 'numeric', 'min:0.30', 'max:0.95'],
            'coincidence_factor_clustered' => ['required', 'numeric', 'min:0.30', 'max:0.95'],
            'coincidence_factor_default' => ['required', 'numeric', 'min:0.30', 'max:0.95'],
            'change_reason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        /** @var User $actor */
        $actor = Auth::user();
        $tenant = $tenantContext->get();

        $assessmentService->updateParameters(
            $actor,
            $tenant?->id,
            $tenant?->state_id,
            [
                'distribution_loss_margin' => $this->distribution_loss_margin,
                'coincidence_factor_dense' => $this->coincidence_factor_dense,
                'coincidence_factor_dispersed' => $this->coincidence_factor_dispersed,
                'coincidence_factor_clustered' => $this->coincidence_factor_clustered,
                'coincidence_factor_default' => $this->coincidence_factor_default,
            ],
            $this->change_reason,
        );

        $this->change_reason = '';
        session()->flash('status', 'Assessment parameters updated. New version recorded in audit history.');
    }

    public function render(TenantContext $tenantContext): View
    {
        /** @var User $user */
        $user = Auth::user();
        $tenant = $tenantContext->get();

        $history = AssessmentParameter::query()
            ->with('editor:id,name')
            ->latest()
            ->limit(25)
            ->get();

        return view('livewire.assessment.assessment-parameters', [
            'tenant' => $tenant,
            'history' => $history,
            'canEdit' => Gate::forUser($user)->allows('manage', [AssessmentParameter::class, $tenant?->id, $tenant?->state_id]),
        ]);
    }
}
