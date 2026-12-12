<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class ResolveTenant
{
    public function __construct(
        private readonly TenantContext $tenantContext,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $slug = $this->extractSlugFromRequest($request);

        if ($slug !== null) {
            $tenant = Tenant::query()
                ->where('slug', $slug)
                ->orWhere('domain', $request->getHost())
                ->first();

            if (! $tenant) {
                abort(404, 'Tenant portal not found.');
            }

            $this->tenantContext->set($tenant);

            if ($request->hasSession()) {
                $request->session()->put('tenant_id', $tenant->id);
                $request->session()->put('tenant_slug', $tenant->slug);
            }

            if (Auth::check()) {
                /** @var User $user */
                $user = Auth::user();
                if (! $user->isSuperAdmin() && $tenant->isSuspended()) {
                    return response()->view('errors.suspended', ['tenant' => $tenant], 403);
                }
                if (! $user->isSuperAdmin() && $user->tenant_id !== $tenant->id) {
                    abort(403, 'You do not have access to this tenant portal.');
                }
            }

            return $next($request);
        }

        $this->tenantContext->clear();

        if ($request->hasSession()) {
            $request->session()->forget(['tenant_id', 'tenant_slug']);
        }

        return $next($request);
    }

    private function extractSlugFromRequest(Request $request): ?string
    {
        $routeSlug = $request->route('tenantSlug');
        if (is_string($routeSlug) && $routeSlug !== '') {
            return strtolower($routeSlug);
        }

        $subdomainParam = $request->route('tenantSubdomain');
        if (is_string($subdomainParam) && $subdomainParam !== '' && strtolower($subdomainParam) !== 'www') {
            return strtolower($subdomainParam);
        }

        $host = strtolower($request->getHost());
        $baseDomain = strtolower((string) config('app.domain', 'remp.com.ng'));

        if ($baseDomain !== '' && str_ends_with($host, '.'.$baseDomain)) {
            $subdomain = substr($host, 0, -strlen('.'.$baseDomain));
            if ($subdomain !== '' && $subdomain !== 'www' && ! str_contains($subdomain, '.')) {
                return $subdomain;
            }
        }

        return null;
    }
}
