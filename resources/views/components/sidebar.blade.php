@props(['currentTenant' => null])

@php
    $isFederal = $currentTenant === null;
    $pendingCounts = app(\App\Services\DashboardService::class)->getSidebarPendingCounts($currentTenant?->id);
    $pendingReportsBadge = $pendingCounts['pending_reports'] ?? 0;
    $blogDraftsBadge = app(\App\Services\BlogService::class)->getDraftCount($currentTenant?->id);
    $unresolvedErrorsBadge = auth()->user()?->isSuperAdmin() ? (app(\App\Services\ErrorLogService::class)->getCachedStats()['unresolved'] ?? 0) : 0;
@endphp

<aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
       class="fixed inset-y-0 left-0 z-50 flex w-64 flex-col bg-night-900 text-white transition-transform duration-200 ease-in-out">
    <!-- Brand -->
    <div class="flex h-16 items-center justify-between border-b border-night-800 px-5">
        <a href="{{ $isFederal ? route('platform.dashboard') : route('tenant.path.dashboard', ['tenantSlug' => $currentTenant->slug]) }}"
           class="flex items-center gap-3">
            <span class="flex h-9 w-9 items-center justify-center rounded-button bg-sun-500 font-display text-sm font-bold text-night-900">
                RD
            </span>
            <div class="leading-tight">
                <span class="block font-display text-sm font-bold tracking-wide text-white">REDSS</span>
                <span class="block text-[11px] text-white/60">
                    {{ $isFederal ? 'Decision Support System' : $currentTenant->slug }}
                </span>
            </div>
        </a>
        <button type="button"
                @click="sidebarOpen = false"
                class="rounded-button p-1 text-white/70 hover:text-white lg:hidden"
                aria-label="Close sidebar">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    </div>

    <!-- Navigation -->
    <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-5 text-sm">
        @if($isFederal)
            @if(auth()->user()?->isSuperAdmin())
                <p class="px-3 pb-2 text-[11px] font-semibold uppercase tracking-wider text-sun-400">SaaS Platform</p>
                <a href="{{ route('super-admin.dashboard') }}"
                   class="flex items-center gap-3 rounded-button px-3 py-2.5 font-medium transition-colors {{ request()->routeIs('super-admin.dashboard') ? 'bg-power-800 border-l-4 border-sun-500 text-white' : 'text-white/80 hover:bg-night-800 hover:text-white' }}">
                    <span>Super Admin</span>
                </a>
                <a href="{{ route('super-admin.tenants.index') }}"
                   class="flex items-center gap-3 rounded-button px-3 py-2.5 font-medium transition-colors {{ request()->routeIs('super-admin.tenants.*') ? 'bg-power-800 border-l-4 border-sun-500 text-white' : 'text-white/80 hover:bg-night-800 hover:text-white' }}">
                    <span>SaaS Tenants</span>
                </a>
                <a href="{{ route('super-admin.roles.index') }}"
                   class="flex items-center gap-3 rounded-button px-3 py-2.5 font-medium transition-colors {{ request()->routeIs('super-admin.roles.*') ? 'bg-power-800 border-l-4 border-sun-500 text-white' : 'text-white/80 hover:bg-night-800 hover:text-white' }}">
                    <span>Role Builder</span>
                </a>
                <a href="{{ route('super-admin.user-roles.index') }}"
                   class="flex items-center gap-3 rounded-button px-3 py-2.5 font-medium transition-colors {{ request()->routeIs('super-admin.user-roles.*') ? 'bg-power-800 border-l-4 border-sun-500 text-white' : 'text-white/80 hover:bg-night-800 hover:text-white' }}">
                    <span>User Roles</span>
                </a>
                <a href="{{ route('super-admin.plans.index') }}"
                   class="flex items-center gap-3 rounded-button px-3 py-2.5 font-medium transition-colors {{ request()->routeIs('super-admin.plans.*') ? 'bg-power-800 border-l-4 border-sun-500 text-white' : 'text-white/80 hover:bg-night-800 hover:text-white' }}">
                    <span>Subscription Plans</span>
                </a>
                <a href="{{ route('super-admin.payments.index') }}"
                   class="flex items-center gap-3 rounded-button px-3 py-2.5 font-medium transition-colors {{ request()->routeIs('super-admin.payments.*') ? 'bg-power-800 border-l-4 border-sun-500 text-white' : 'text-white/80 hover:bg-night-800 hover:text-white' }}">
                    <span>Payments</span>
                </a>
                <a href="{{ route('super-admin.deletion-requests.index') }}"
                   class="flex items-center gap-3 rounded-button px-3 py-2.5 font-medium transition-colors {{ request()->routeIs('super-admin.deletion-requests.*') ? 'bg-power-800 border-l-4 border-sun-500 text-white' : 'text-white/80 hover:bg-night-800 hover:text-white' }}">
                    <span>Deletion Requests</span>
                </a>
                <a href="{{ route('super-admin.blog.index') }}"
                   class="flex items-center justify-between gap-3 rounded-button px-3 py-2.5 font-medium transition-colors {{ request()->routeIs('super-admin.blog.*') ? 'bg-power-800 border-l-4 border-sun-500 text-white' : 'text-white/80 hover:bg-night-800 hover:text-white' }}">
                    <span>Blog</span>
                    @if($blogDraftsBadge > 0)
                        <span class="rounded-full bg-sun-500 px-2 py-0.5 text-[11px] font-bold text-night-900">{{ $blogDraftsBadge }}</span>
                    @endif
                </a>
                <a href="{{ route('super-admin.error-logs.index') }}"
                   class="flex items-center justify-between gap-3 rounded-button px-3 py-2.5 font-medium transition-colors {{ request()->routeIs('super-admin.error-logs.*') ? 'bg-power-800 border-l-4 border-sun-500 text-white' : 'text-white/80 hover:bg-night-800 hover:text-white' }}">
                    <span>Error Logs</span>
                    @if($unresolvedErrorsBadge > 0)
                        <span class="rounded-full bg-danger px-2 py-0.5 text-[11px] font-bold text-white">{{ $unresolvedErrorsBadge }}</span>
                    @endif
                </a>
                <div class="my-3 border-t border-night-800"></div>
            @endif

            <p class="px-3 pb-2 text-[11px] font-semibold uppercase tracking-wider text-white/40">Overview</p>
            <a href="{{ route('dashboard.federal') }}"
               class="flex items-center gap-3 rounded-button px-3 py-2.5 font-medium transition-colors {{ request()->routeIs('dashboard.federal') ? 'bg-power-800 border-l-4 border-sun-500 text-white' : 'text-white/80 hover:bg-night-800 hover:text-white' }}">
                <span>Federal Dashboard</span>
            </a>
            <a href="{{ route('compare') }}"
               class="flex items-center gap-3 rounded-button px-3 py-2.5 font-medium transition-colors {{ request()->routeIs('compare') ? 'bg-power-800 border-l-4 border-sun-500 text-white' : 'text-white/80 hover:bg-night-800 hover:text-white' }}">
                <span>State Comparison</span>
            </a>
            <a href="{{ route('platform.dashboard') }}"
               class="flex items-center gap-3 rounded-button px-3 py-2.5 font-medium transition-colors {{ request()->routeIs('platform.dashboard') ? 'bg-power-800 border-l-4 border-sun-500 text-white' : 'text-white/80 hover:bg-night-800 hover:text-white' }}">
                <span>Tenants Overview</span>
            </a>
            @if(auth()->user()?->isSuperAdmin())
                <a href="{{ route('platform.tenants.create') }}"
                   class="flex items-center gap-3 rounded-button px-3 py-2.5 font-medium transition-colors {{ request()->routeIs('platform.tenants.create') ? 'bg-power-800 border-l-4 border-sun-500 text-white' : 'text-white/80 hover:bg-night-800 hover:text-white' }}">
                    <span>Onboard State Tenant</span>
                </a>
                <a href="{{ route('admin.deployment-checklist') }}"
                   class="flex items-center gap-3 rounded-button px-3 py-2.5 font-medium transition-colors {{ request()->routeIs('admin.deployment-checklist') ? 'bg-power-800 border-l-4 border-sun-500 text-white' : 'text-white/80 hover:bg-night-800 hover:text-white' }}">
                    <span>Deployment Checklist</span>
                </a>
            @endif
            <a href="{{ route('geography.index') }}"
               class="flex items-center gap-3 rounded-button px-3 py-2.5 font-medium transition-colors {{ request()->routeIs('geography.*') ? 'bg-power-800 border-l-4 border-sun-500 text-white' : 'text-white/80 hover:bg-night-800 hover:text-white' }}">
                <span>National Geography</span>
            </a>
            <a href="{{ route('map.index') }}"
               class="flex items-center gap-3 rounded-button px-3 py-2.5 font-medium transition-colors {{ request()->routeIs('map.*') ? 'bg-power-800 border-l-4 border-sun-500 text-white' : 'text-white/80 hover:bg-night-800 hover:text-white' }}">
                <span>National GIS Map</span>
            </a>

            <div class="mt-5 border-t border-night-800 pt-4">
                <p class="px-3 pb-2 text-[11px] font-semibold uppercase tracking-wider text-white/40">Planning &amp; Reports</p>
                <a href="{{ route('prioritisation.index') }}"
                   class="flex items-center gap-3 rounded-button px-3 py-2.5 font-medium transition-colors {{ request()->routeIs('prioritisation.*') ? 'bg-power-800 border-l-4 border-sun-500 text-white' : 'text-white/80 hover:bg-night-800 hover:text-white' }}">
                    <span>National Prioritisation</span>
                </a>
                <a href="{{ route('plans.index') }}"
                   class="flex items-center gap-3 rounded-button px-3 py-2.5 font-medium transition-colors {{ request()->routeIs('plans.*') ? 'bg-power-800 border-l-4 border-sun-500 text-white' : 'text-white/80 hover:bg-night-800 hover:text-white' }}">
                    <span>Investment Plans</span>
                </a>
                <a href="{{ route('reports.index') }}"
                   class="flex items-center gap-3 rounded-button px-3 py-2.5 font-medium transition-colors {{ request()->routeIs('reports.*') ? 'bg-power-800 border-l-4 border-sun-500 text-white' : 'text-white/80 hover:bg-night-800 hover:text-white' }}">
                    <span>Reports Hub</span>
                </a>
                <a href="{{ route('api-tokens.index') }}"
                   class="flex items-center gap-3 rounded-button px-3 py-2.5 font-medium transition-colors {{ request()->routeIs('api-tokens.*') ? 'bg-power-800 border-l-4 border-sun-500 text-white' : 'text-white/80 hover:bg-night-800 hover:text-white' }}">
                    <span>Partner API Tokens</span>
                </a>
            </div>
        @else
            <p class="px-3 pb-2 text-[11px] font-semibold uppercase tracking-wider text-white/40">State Portal</p>
            <a href="{{ route('tenant.path.dashboard', ['tenantSlug' => $currentTenant->slug]) }}"
               class="flex items-center gap-3 rounded-button px-3 py-2.5 font-medium transition-colors {{ request()->routeIs('tenant.*.dashboard') ? 'bg-power-800 border-l-4 border-sun-500 text-white' : 'text-white/80 hover:bg-night-800 hover:text-white' }}">
                <span>State Dashboard</span>
            </a>
            <a href="{{ route('tenant.path.users.invite', ['tenantSlug' => $currentTenant->slug]) }}"
               class="flex items-center gap-3 rounded-button px-3 py-2.5 font-medium transition-colors {{ request()->routeIs('tenant.*.users.*') ? 'bg-power-800 border-l-4 border-sun-500 text-white' : 'text-white/80 hover:bg-night-800 hover:text-white' }}">
                <span>Team & Invitations</span>
            </a>
            <a href="{{ route('tenant.path.geography', ['tenantSlug' => $currentTenant->slug]) }}"
               class="flex items-center gap-3 rounded-button px-3 py-2.5 font-medium transition-colors {{ request()->routeIs('tenant.*.geography') ? 'bg-power-800 border-l-4 border-sun-500 text-white' : 'text-white/80 hover:bg-night-800 hover:text-white' }}">
                <span>LGAs, Wards &amp; Communities</span>
            </a>

            <div class="mt-5 border-t border-night-800 pt-4">
                <p class="px-3 pb-2 text-[11px] font-semibold uppercase tracking-wider text-white/40">Field &amp; Verification</p>
                <a href="{{ route('tenant.path.field.queue', ['tenantSlug' => $currentTenant->slug]) }}"
                   class="flex items-center justify-between gap-3 rounded-button px-3 py-2.5 font-medium transition-colors {{ request()->routeIs('tenant.*.field.queue', 'tenant.*.field.reports.*') ? 'bg-power-800 border-l-4 border-sun-500 text-white' : 'text-white/80 hover:bg-night-800 hover:text-white' }}">
                    <span>Verification Queue</span>
                    @if($pendingReportsBadge > 0)
                        <span class="rounded-full bg-sun-500 px-2 py-0.5 font-display text-[11px] font-bold text-night-900">{{ $pendingReportsBadge }}</span>
                    @endif
                </a>
                <a href="{{ route('tenant.path.field.visits', ['tenantSlug' => $currentTenant->slug]) }}"
                   class="flex items-center gap-3 rounded-button px-3 py-2.5 font-medium transition-colors {{ request()->routeIs('tenant.*.field.visits*') ? 'bg-power-800 border-l-4 border-sun-500 text-white' : 'text-white/80 hover:bg-night-800 hover:text-white' }}">
                    <span>Field Visits &amp; Drafts</span>
                </a>
                <a href="{{ route('tenant.path.field.import', ['tenantSlug' => $currentTenant->slug]) }}"
                   class="flex items-center gap-3 rounded-button px-3 py-2.5 font-medium transition-colors {{ request()->routeIs('tenant.*.field.import') ? 'bg-power-800 border-l-4 border-sun-500 text-white' : 'text-white/80 hover:bg-night-800 hover:text-white' }}">
                    <span>Bulk Import</span>
                </a>
                <a href="{{ route('tenant.path.map', ['tenantSlug' => $currentTenant->slug]) }}"
                   class="flex items-center gap-3 rounded-button px-3 py-2.5 font-medium transition-colors {{ request()->routeIs('tenant.*.map') ? 'bg-power-800 border-l-4 border-sun-500 text-white' : 'text-white/80 hover:bg-night-800 hover:text-white' }}">
                    <span>GIS Map</span>
                </a>
            </div>

            <div class="mt-5 border-t border-night-800 pt-4">
                <p class="px-3 pb-2 text-[11px] font-semibold uppercase tracking-wider text-white/40">Energy Assessment</p>
                <a href="{{ route('tenant.path.assessments.index', ['tenantSlug' => $currentTenant->slug]) }}"
                   class="flex items-center gap-3 rounded-button px-3 py-2.5 font-medium transition-colors {{ request()->routeIs('tenant.*.assessments.*') ? 'bg-power-800 border-l-4 border-sun-500 text-white' : 'text-white/80 hover:bg-night-800 hover:text-white' }}">
                    <span>Assessments</span>
                </a>
                <a href="{{ route('tenant.path.settings.parameters', ['tenantSlug' => $currentTenant->slug]) }}"
                   class="flex items-center gap-3 rounded-button px-3 py-2.5 font-medium transition-colors {{ request()->routeIs('tenant.*.settings.parameters') ? 'bg-power-800 border-l-4 border-sun-500 text-white' : 'text-white/80 hover:bg-night-800 hover:text-white' }}">
                    <span>Parameters</span>
                </a>
                <a href="{{ route('tenant.path.settings.appliances', ['tenantSlug' => $currentTenant->slug]) }}"
                   class="flex items-center gap-3 rounded-button px-3 py-2.5 font-medium transition-colors {{ request()->routeIs('tenant.*.settings.appliances') ? 'bg-power-800 border-l-4 border-sun-500 text-white' : 'text-white/80 hover:bg-night-800 hover:text-white' }}">
                    <span>Appliance Library</span>
                </a>
                <a href="{{ route('tenant.path.settings.solar', ['tenantSlug' => $currentTenant->slug]) }}"
                   class="flex items-center gap-3 rounded-button px-3 py-2.5 font-medium transition-colors {{ request()->routeIs('tenant.*.settings.solar') ? 'bg-power-800 border-l-4 border-sun-500 text-white' : 'text-white/80 hover:bg-night-800 hover:text-white' }}">
                    <span>Solar Profiles</span>
                </a>
                <a href="{{ route('tenant.path.recommendations.index', ['tenantSlug' => $currentTenant->slug]) }}"
                   class="flex items-center gap-3 rounded-button px-3 py-2.5 font-medium transition-colors {{ request()->routeIs('tenant.*.recommendations.*') ? 'bg-power-800 border-l-4 border-sun-500 text-white' : 'text-white/80 hover:bg-night-800 hover:text-white' }}">
                    <span>Recommendations &amp; Cost</span>
                </a>
                <a href="{{ route('tenant.path.settings.cost-templates', ['tenantSlug' => $currentTenant->slug]) }}"
                   class="flex items-center gap-3 rounded-button px-3 py-2.5 font-medium transition-colors {{ request()->routeIs('tenant.*.settings.cost-templates') ? 'bg-power-800 border-l-4 border-sun-500 text-white' : 'text-white/80 hover:bg-night-800 hover:text-white' }}">
                    <span>Cost Templates</span>
                </a>
            </div>

            <div class="mt-5 border-t border-night-800 pt-4">
                <p class="px-3 pb-2 text-[11px] font-semibold uppercase tracking-wider text-white/40">Planning &amp; Reports</p>
                <a href="{{ route('tenant.path.prioritisation.index', ['tenantSlug' => $currentTenant->slug]) }}"
                   class="flex items-center gap-3 rounded-button px-3 py-2.5 font-medium transition-colors {{ request()->routeIs('tenant.*.prioritisation.*') ? 'bg-power-800 border-l-4 border-sun-500 text-white' : 'text-white/80 hover:bg-night-800 hover:text-white' }}">
                    <span>Prioritisation</span>
                </a>
                <a href="{{ route('tenant.path.plans.index', ['tenantSlug' => $currentTenant->slug]) }}"
                   class="flex items-center gap-3 rounded-button px-3 py-2.5 font-medium transition-colors {{ request()->routeIs('tenant.*.plans.*') ? 'bg-power-800 border-l-4 border-sun-500 text-white' : 'text-white/80 hover:bg-night-800 hover:text-white' }}">
                    <span>Investment Plans</span>
                </a>
                <a href="{{ route('tenant.path.reports.index', ['tenantSlug' => $currentTenant->slug]) }}"
                   class="flex items-center gap-3 rounded-button px-3 py-2.5 font-medium transition-colors {{ request()->routeIs('tenant.*.reports.*') ? 'bg-power-800 border-l-4 border-sun-500 text-white' : 'text-white/80 hover:bg-night-800 hover:text-white' }}">
                    <span>Reports Hub</span>
                </a>
                @if(auth()->user()?->isSuperAdmin() || auth()->user()?->can('subscriptions.view'))
                    <a href="{{ route('tenant.path.billing', ['tenantSlug' => $currentTenant->slug]) }}"
                       class="flex flex-col rounded-button px-3 py-2.5 font-medium transition-colors {{ request()->routeIs('tenant.*.billing') ? 'bg-power-800 border-l-4 border-sun-500 text-white' : 'text-white/80 hover:bg-night-800 hover:text-white' }}">
                        <span>Billing &amp; Contract</span>
                        <span class="text-[10px] text-white/60">Pricing is negotiated</span>
                    </a>
                @endif
                @if(auth()->user()?->isSuperAdmin() || auth()->user()?->hasRoleInTenant(\App\Enums\UserRole::StateAdmin))
                    <a href="{{ route('tenant.path.blog.index', ['tenantSlug' => $currentTenant->slug]) }}"
                       class="flex items-center justify-between gap-3 rounded-button px-3 py-2.5 font-medium transition-colors {{ request()->routeIs('tenant.*.blog.*') ? 'bg-power-800 border-l-4 border-sun-500 text-white' : 'text-white/80 hover:bg-night-800 hover:text-white' }}">
                        <span>Blog</span>
                        @if($blogDraftsBadge > 0)
                            <span class="rounded-full bg-sun-500 px-2 py-0.5 text-[11px] font-bold text-night-900">{{ $blogDraftsBadge }}</span>
                        @endif
                    </a>
                @endif
            </div>

            @if(auth()->user()?->isSuperAdmin())
                <div class="mt-6 border-t border-night-800 pt-4">
                    <p class="px-3 pb-2 text-[11px] font-semibold uppercase tracking-wider text-white/40">Federal</p>
                    <a href="{{ route('platform.dashboard') }}"
                       class="flex items-center gap-3 rounded-button px-3 py-2.5 font-medium text-white/80 hover:bg-night-800 hover:text-white transition-colors">
                        <span>Back to Federal Platform</span>
                    </a>
                </div>
            @endif
        @endif
    </nav>

    <!-- Footer Status -->
    <div class="border-t border-night-800 px-5 py-4 text-xs text-white/60">
        <p class="font-medium text-white/90">Africa/Lagos (WAT)</p>
        <p class="mt-0.5">Row-Level Tenant Isolation Active</p>
    </div>
</aside>
