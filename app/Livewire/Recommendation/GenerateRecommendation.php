<?php

namespace App\Livewire\Recommendation;

use App\Enums\AssessmentStatus;
use App\Enums\SolutionType;
use App\Models\Assessment;
use App\Models\Recommendation;
use App\Models\User;
use App\Services\RecommendationService;
use App\Services\TenantContext;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Generate Recommendation — REMP')]
class GenerateRecommendation extends Component
{
    public int $step = 1;

    public string $search = '';

    public ?int $assessment_id = null;

    public string $override_solution_type = '';

    public string $override_reason = '';

    public function mount(): void
    {
        $this->authorize('create', Recommendation::class);

        $preId = request()->query('assessment_id');
        if (is_numeric($preId)) {
            $assessment = Assessment::query()
                ->whereIn('status', [AssessmentStatus::Calculated->value, AssessmentStatus::Approved->value])
                ->find((int) $preId);
            if ($assessment !== null) {
                $this->assessment_id = $assessment->id;
                $this->step = 2;
            }
        }
    }

    public function selectAssessment(int $id): void
    {
        $this->assessment_id = $id;
        $this->step = 2;
    }

    public function confirm(RecommendationService $service, TenantContext $tenantContext): mixed
    {
        $this->validate([
            'assessment_id' => ['required', 'integer', 'exists:assessments,id'],
            'override_reason' => [$this->override_solution_type !== '' ? 'required' : 'nullable', 'string', 'min:5', 'max:1000'],
        ]);

        $assessment = Assessment::query()->findOrFail((int) $this->assessment_id);
        $override = $this->override_solution_type !== '' ? SolutionType::from($this->override_solution_type) : null;

        /** @var User $actor */
        $actor = Auth::user();
        $result = $service->generate($actor, $assessment, $override, $this->override_reason ?: null);

        session()->flash('status', 'Recommendation and cost estimate generated successfully.');

        $tenant = $tenantContext->get();
        if ($tenant !== null) {
            return redirect()->route('tenant.path.recommendations.show', [
                'tenantSlug' => $tenant->slug,
                'recommendation' => $result['recommendation']->id,
            ]);
        }

        return redirect()->route('platform.dashboard');
    }

    public function render(RecommendationService $service, TenantContext $tenantContext): View
    {
        $assessments = Assessment::query()
            ->with(['community', 'lga'])
            ->whereIn('status', [AssessmentStatus::Calculated->value, AssessmentStatus::Approved->value])
            ->when($this->search !== '', function ($q): void {
                $term = trim($this->search);
                $q->whereHas('community', fn ($c) => $c->where('name', 'like', "%{$term}%"));
            })
            ->latest()
            ->limit(25)
            ->get();

        $selectedAssessment = $this->assessment_id !== null
            ? Assessment::query()->with(['community', 'lga', 'fieldVisit', 'publicReport', 'institutions'])->find($this->assessment_id)
            : null;

        $preview = null;
        if ($selectedAssessment !== null) {
            $override = $this->override_solution_type !== '' ? SolutionType::tryFrom($this->override_solution_type) : null;
            $preview = $service->evaluate($selectedAssessment, $selectedAssessment->fieldVisit, $selectedAssessment->publicReport, $override);
        }

        return view('livewire.recommendation.generate-recommendation', [
            'tenant' => $tenantContext->get(),
            'assessments' => $assessments,
            'selectedAssessment' => $selectedAssessment,
            'preview' => $preview,
            'solutionTypes' => SolutionType::cases(),
        ]);
    }
}
