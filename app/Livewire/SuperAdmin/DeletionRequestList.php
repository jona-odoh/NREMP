<?php

namespace App\Livewire\SuperAdmin;

use App\Models\DeletionRequest;
use App\Models\User;
use App\Services\DeletionService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class DeletionRequestList extends Component
{
    public function approveRequest(int $requestId, DeletionService $deletionService): void
    {
        /** @var User $actor */
        $actor = Auth::user();
        abort_unless($actor->isSuperAdmin(), 403);

        $request = DeletionRequest::query()->findOrFail($requestId);
        $deletionService->approveAndAnonymise($request, $actor);

        session()->flash('status', "Deletion request #{$request->id} completed and user personal data anonymised.");
    }

    public function render(): View
    {
        /** @var User $actor */
        $actor = Auth::user();
        abort_unless($actor->isSuperAdmin(), 403);

        $requests = DeletionRequest::query()
            ->with(['user', 'tenant', 'processor'])
            ->latest('requested_at')
            ->limit(100)
            ->get();

        return view('livewire.super-admin.deletion-request-list', [
            'requests' => $requests,
        ]);
    }
}
