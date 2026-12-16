<?php

namespace App\Livewire\Recommendation;

use App\Enums\CostUnit;
use App\Models\CostTemplate;
use App\Models\User;
use App\Services\CostingService;
use App\Services\TenantContext;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Cost Templates — Rural Electrification Decision Support System')]
class CostTemplates extends Component
{
    public string $name = '';

    public int $price_year = 2026;

    public float $inflation_index = 1.000;

    public string $change_reason = '';

    /** @var list<array{component: string, label: string, unit: string, unit_price: float, unit_description: string}> */
    public array $items = [];

    public function mount(CostingService $costingService, TenantContext $tenantContext): void
    {
        $tenant = $tenantContext->get();
        $template = $costingService->resolveTemplate($tenant?->id, $tenant?->state_id);

        $this->name = $template->name;
        $this->price_year = $template->price_year;
        $this->inflation_index = (float) $template->inflation_index;

        foreach ($template->items as $item) {
            $this->items[] = [
                'component' => $item->component->value,
                'label' => $item->component->label(),
                'unit' => $item->unit->value,
                'unit_price' => (float) $item->unit_price,
                'unit_description' => $item->unit_description ?? '',
            ];
        }
    }

    public function save(CostingService $costingService, TenantContext $tenantContext): void
    {
        $this->validate([
            'name' => ['required', 'string', 'max:160'],
            'price_year' => ['required', 'integer', 'min:2024', 'max:2050'],
            'inflation_index' => ['required', 'numeric', 'min:0.5', 'max:5.0'],
            'change_reason' => ['required', 'string', 'min:5', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
        ]);

        /** @var User $actor */
        $actor = Auth::user();
        $tenant = $tenantContext->get();

        $costingService->updateTemplateVersion(
            $actor,
            $tenant?->id,
            $tenant?->state_id,
            [
                'name' => $this->name,
                'price_year' => $this->price_year,
                'inflation_index' => $this->inflation_index,
            ],
            $this->items,
            $this->change_reason,
        );

        $this->change_reason = '';
        session()->flash('status', 'New cost template version saved. Historical cost estimates remain unchanged.');
    }

    public function render(TenantContext $tenantContext): View
    {
        /** @var User $user */
        $user = Auth::user();
        $tenant = $tenantContext->get();

        $history = CostTemplate::query()
            ->with('editor:id,name')
            ->latest()
            ->limit(20)
            ->get();

        return view('livewire.recommendation.cost-templates', [
            'tenant' => $tenant,
            'history' => $history,
            'units' => CostUnit::cases(),
            'canEdit' => Gate::forUser($user)->allows('manage', [CostTemplate::class, $tenant?->id, $tenant?->state_id]),
        ]);
    }
}
