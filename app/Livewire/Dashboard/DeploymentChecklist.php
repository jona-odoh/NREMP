<?php

namespace App\Livewire\Dashboard;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Laravel\Horizon\Horizon;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Throwable;

#[Layout('layouts.app')]
class DeploymentChecklist extends Component
{
    public function mount(): void
    {
        /** @var User $user */
        $user = Auth::user();
        abort_unless($user->isSuperAdmin(), 403);
    }

    public function render(): View
    {
        $dbOk = false;
        try {
            DB::select('SELECT 1');
            $dbOk = true;
        } catch (Throwable) {
            $dbOk = false;
        }

        $cacheOk = false;
        try {
            Cache::put('remp:checklist:probe', 'ok', 10);
            $cacheOk = Cache::get('remp:checklist:probe') === 'ok';
        } catch (Throwable) {
            $cacheOk = false;
        }

        $queueDriver = (string) config('queue.default');
        $storageLinked = is_link(public_path('storage')) || File::exists(public_path('storage'));

        $backupDir = storage_path('backups');
        $lastBackup = null;
        if (File::isDirectory($backupDir)) {
            $files = collect(File::files($backupDir))
                ->filter(static fn ($f): bool => str_ends_with($f->getFilename(), '.zip'))
                ->sortByDesc(static fn ($f): int => $f->getMTime())
                ->values();
            if ($files->isNotEmpty()) {
                $lastBackup = date('Y-m-d H:i', $files->first()->getMTime());
            }
        }

        $isProd = app()->isProduction();
        $debugSafe = ! $isProd || ! (bool) config('app.debug');
        $appUrl = (string) config('app.url');
        $appUrlOk = $appUrl !== '' && str_starts_with($appUrl, 'http');

        $checks = [
            ['label' => 'Database Connected', 'ok' => $dbOk, 'detail' => $dbOk ? (string) config('database.default') : 'Connection failed'],
            ['label' => 'Cache Working', 'ok' => $cacheOk, 'detail' => (string) config('cache.default')],
            ['label' => 'Queue Driver Configured', 'ok' => $queueDriver !== '', 'detail' => $queueDriver],
            ['label' => 'Storage Symlink Present', 'ok' => $storageLinked, 'detail' => $storageLinked ? 'public/storage linked' : 'Run php artisan storage:link'],
            ['label' => 'Horizon Package Installed', 'ok' => class_exists(Horizon::class), 'detail' => 'Verify supervisor/horizon daemon in production'],
            ['label' => 'Backup Last Run', 'ok' => $lastBackup !== null, 'detail' => $lastBackup ?? 'No backup zip found yet (run php artisan remp:backup)'],
            ['label' => 'APP_DEBUG Safety', 'ok' => $debugSafe, 'detail' => config('app.debug') ? 'APP_DEBUG=true (OK in local, set false in prod)' : 'APP_DEBUG=false'],
            ['label' => 'APP_URL Configured', 'ok' => $appUrlOk, 'detail' => $appUrl],
        ];

        return view('livewire.dashboard.deployment-checklist', [
            'checks' => $checks,
        ]);
    }
}
