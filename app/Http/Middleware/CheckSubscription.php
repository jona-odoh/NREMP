<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\SubscriptionService;
use App\Services\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckSubscription
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly SubscriptionService $subscriptionService,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            return $next($request);
        }

        /** @var User $user */
        $user = Auth::user();

        // Super Admin always bypasses paywall for platform routes
        if ($user->isSuperAdmin()) {
            return $next($request);
        }

        $tenant = $this->tenantContext->get() ?? $user->tenant;
        if ($tenant === null || $tenant->isPlatform()) {
            return $next($request);
        }

        // Suspended or cancelled workspace -> 403 dedicated page
        if ($tenant->isSuspended()) {
            return response()->view('errors.suspended', ['tenant' => $tenant], 403);
        }

        // Allow billing & logout routes even when expired
        if ($request->routeIs('*.billing*', 'billing.*', 'logout')) {
            return $next($request);
        }

        if (! $this->subscriptionService->checkAccess($tenant)) {
            session()->flash('error', 'Your subscription has expired. Please renew or upgrade your plan to continue.');

            if ($this->tenantContext->get() !== null) {
                return redirect()->route('tenant.path.billing', ['tenantSlug' => $tenant->slug]);
            }

            return redirect()->route('billing.index');
        }

        return $next($request);
    }
}
