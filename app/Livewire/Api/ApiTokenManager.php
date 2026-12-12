<?php

namespace App\Livewire\Api;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\PartnerApiService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class ApiTokenManager extends Component
{
    public string $tokenName = '';

    /** @var list<string> */
    public array $selectedScopes = ['read:communities'];

    public ?string $plainTextToken = null;

    public function mount(): void
    {
        /** @var User $user */
        $user = Auth::user();
        $allowed = $user->isSuperAdmin()
            || $user->hasRoleInTenant(UserRole::StateAdmin)
            || ($user->tenant !== null && $user->tenant->tenant_type->value === 'partner');

        abort_unless($allowed, 403);
    }

    public function createToken(): void
    {
        $validScopes = array_keys(PartnerApiService::SCOPES);
        $this->validate([
            'tokenName' => ['required', 'string', 'min:2', 'max:100'],
            'selectedScopes' => ['required', 'array', 'min:1'],
            'selectedScopes.*' => ['in:'.implode(',', $validScopes)],
        ]);

        /** @var User $user */
        $user = Auth::user();
        $token = $user->createToken(trim($this->tokenName), $this->selectedScopes);

        $this->plainTextToken = $token->plainTextToken;
        $this->tokenName = '';
        session()->flash('status', 'API token created. Copy it now — it will not be shown again.');
    }

    public function revokeToken(int $tokenId): void
    {
        /** @var User $user */
        $user = Auth::user();
        $user->tokens()->where('id', $tokenId)->delete();
        session()->flash('status', 'API token revoked.');
    }

    public function render(): View
    {
        /** @var User $user */
        $user = Auth::user();

        return view('livewire.api.api-token-manager', [
            'tokens' => $user->tokens()->latest('id')->get(),
            'scopes' => PartnerApiService::SCOPES,
        ]);
    }
}
