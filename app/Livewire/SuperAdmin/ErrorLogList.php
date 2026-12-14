<?php

namespace App\Livewire\SuperAdmin;

use App\Models\ErrorLog;
use App\Models\Tenant;
use App\Models\User;
use App\Scopes\TenantScope;
use App\Services\ErrorLogService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class ErrorLogList extends Component
{
    use WithPagination;

    public string $search = '';

    public string $levelFilter = '';

    public string $statusFilter = 'all';

    public string $dateFilter = 'all';

    public string $tenantFilter = '';

    public ?int $viewingLogId = null;

    public function mount(): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_if($user === null || ! $user->isSuperAdmin(), 403);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedLevelFilter(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedDateFilter(): void
    {
        $this->resetPage();
    }

    public function updatedTenantFilter(): void
    {
        $this->resetPage();
    }

    public function sendTest(): void
    {
        /** @var User $user */
        $user = Auth::user();
        abort_unless($user->isSuperAdmin(), 403);

        Artisan::call('remp:test-discord-error');
        session()->flash('status', 'Test error logged and dispatched to Discord.');
    }

    public function clearResolved(ErrorLogService $service): void
    {
        /** @var User $user */
        $user = Auth::user();
        abort_unless($user->isSuperAdmin(), 403);

        $count = $service->clearOldLogs();
        session()->flash('status', "Cleared {$count} resolved error log(s) older than 90 days.");
    }

    public function markResolved(int $id, ErrorLogService $service): void
    {
        /** @var User $user */
        $user = Auth::user();
        abort_unless($user->isSuperAdmin(), 403);

        $service->resolveLog($id, $user);
        session()->flash('status', "Error #{$id} marked as resolved.");
    }

    public function resendToDiscord(int $id, ErrorLogService $service): void
    {
        /** @var User $user */
        $user = Auth::user();
        abort_unless($user->isSuperAdmin(), 403);

        $log = ErrorLog::withoutGlobalScope(TenantScope::class)->findOrFail($id);
        $sent = $service->resendToDiscord($log);

        session()->flash(
            $sent ? 'status' : 'error',
            $sent ? "Resent error #{$id} to Discord." : 'DISCORD_ERRORS_WEBHOOK_URL is not configured.',
        );
    }

    public function deleteLog(int $id, ErrorLogService $service): void
    {
        /** @var User $user */
        $user = Auth::user();
        abort_unless($user->isSuperAdmin(), 403);

        $service->deleteLog($id);
        if ($this->viewingLogId === $id) {
            $this->viewingLogId = null;
        }
        session()->flash('status', "Deleted error #{$id}.");
    }

    public function viewLog(int $id): void
    {
        $this->viewingLogId = $this->viewingLogId === $id ? null : $id;
    }

    public function render(ErrorLogService $service): View
    {
        $query = ErrorLog::withoutGlobalScope(TenantScope::class)
            ->with(['user:id,email,name', 'tenant:id,name,slug'])
            ->when($this->search !== '', function ($q): void {
                $term = '%'.trim($this->search).'%';
                $q->where(function ($sub) use ($term): void {
                    $sub->where('message', 'like', $term)
                        ->orWhere('file', 'like', $term);
                });
            })
            ->when($this->levelFilter !== '', fn ($q) => $q->where('level', $this->levelFilter))
            ->when($this->statusFilter === 'unresolved', fn ($q) => $q->where('is_resolved', false))
            ->when($this->statusFilter === 'resolved', fn ($q) => $q->where('is_resolved', true))
            ->when($this->dateFilter === 'today', fn ($q) => $q->where('last_seen_at', '>=', now()->startOfDay()))
            ->when($this->dateFilter === '7d', fn ($q) => $q->where('last_seen_at', '>=', now()->subDays(7)))
            ->when($this->dateFilter === '30d', fn ($q) => $q->where('last_seen_at', '>=', now()->subDays(30)))
            ->when($this->tenantFilter === 'platform', fn ($q) => $q->whereNull('tenant_id'))
            ->when($this->tenantFilter !== '' && $this->tenantFilter !== 'platform', fn ($q) => $q->where('tenant_id', (int) $this->tenantFilter))
            ->latest('last_seen_at');

        $webhookConfigured = trim((string) config('logging.channels.discord.webhook_url', '')) !== '';
        $viewingLog = $this->viewingLogId !== null
            ? ErrorLog::withoutGlobalScope(TenantScope::class)->with(['user:id,email', 'tenant:id,name'])->find($this->viewingLogId)
            : null;

        return view('livewire.super-admin.error-log-list', [
            'logs' => $query->paginate(20),
            'stats' => $service->getCachedStats(),
            'tenants' => Tenant::query()->orderBy('name')->get(['id', 'name']),
            'webhookConfigured' => $webhookConfigured,
            'viewingLog' => $viewingLog,
        ]);
    }
}
