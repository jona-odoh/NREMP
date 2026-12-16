<?php

namespace App\Livewire\Auth;

use App\Models\User;
use App\Scopes\TenantScope;
use App\Services\TenantContext;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.public')]
#[Title('Sign In â€” Rural Electrification Decision Support System')]
class Login extends Component
{
    public string $email = '';

    public string $password = '';

    public bool $remember = false;

    public function authenticate(): mixed
    {
        $this->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $throttleKey = Str::transliterate(Str::lower($this->email).'|'.request()->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages([
                'email' => "Too many sign-in attempts. Please try again in {$seconds} seconds.",
            ]);
        }

        $user = User::withoutGlobalScope(TenantScope::class)
            ->where('email', strtolower(trim($this->email)))
            ->first();

        if (! $user || ! Hash::check($this->password, $user->password)) {
            RateLimiter::hit($throttleKey);

            throw ValidationException::withMessages([
                'email' => 'The provided credentials do not match our records.',
            ]);
        }

        $activeTenant = app(TenantContext::class)->get();
        if ($activeTenant !== null && ! $user->isSuperAdmin() && $user->tenant_id !== $activeTenant->id) {
            throw ValidationException::withMessages([
                'email' => 'This account is not authorized for the selected state portal.',
            ]);
        }

        RateLimiter::clear($throttleKey);
        Auth::login($user, $this->remember);
        session()->regenerate();

        if ($user->isSuperAdmin()) {
            return redirect()->intended(route('platform.dashboard'));
        }

        if ($user->tenant) {
            return redirect()->intended(route('tenant.path.dashboard', ['tenantSlug' => $user->tenant->slug]));
        }

        return redirect()->intended(route('dashboard'));
    }

    public function render(): View
    {
        return view('livewire.auth.login');
    }
}
