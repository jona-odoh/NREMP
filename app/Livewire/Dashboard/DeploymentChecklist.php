<?php

namespace App\Livewire\Dashboard;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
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
        $mailMailer = (string) config('mail.default', '');
        $faviconExists = File::exists(public_path('favicon.ico'));
        $error404Exists = File::exists(resource_path('views/errors/404.blade.php'));

        $checks = [
            ['label' => 'Database Connected', 'ok' => $dbOk, 'detail' => $dbOk ? (string) config('database.default') : 'Connection failed'],
            ['label' => 'Cache Working', 'ok' => $cacheOk, 'detail' => (string) config('cache.default')],
            ['label' => 'Queue Driver Configured', 'ok' => $queueDriver !== '', 'detail' => $queueDriver],
            ['label' => 'Mail Configured', 'ok' => $mailMailer !== '', 'detail' => $mailMailer !== '' ? $mailMailer : 'MAIL_MAILER not set'],
            ['label' => 'Storage Symlink Present', 'ok' => $storageLinked, 'detail' => $storageLinked ? 'public/storage linked' : 'Run php artisan storage:link'],
            ['label' => 'Horizon Package Installed', 'ok' => class_exists(Horizon::class), 'detail' => 'Verify supervisor/horizon daemon in production'],
            ['label' => 'Backup Last Run', 'ok' => $lastBackup !== null, 'detail' => $lastBackup ?? 'No backup zip found yet (run php artisan remp:backup)'],
            ['label' => 'Pricing Page Route', 'ok' => Route::has('pricing'), 'detail' => '/pricing'],
            ['label' => 'Terms & Privacy Routes', 'ok' => Route::has('terms') && Route::has('privacy'), 'detail' => '/terms, /privacy, /cookies'],
            ['label' => 'Partner API Docs Route', 'ok' => Route::has('api-docs'), 'detail' => '/api-docs'],
            ['label' => 'Favicon Present', 'ok' => $faviconExists, 'detail' => $faviconExists ? 'public/favicon.ico' : 'Missing public/favicon.ico'],
            ['label' => 'Custom 404 Error Page', 'ok' => $error404Exists, 'detail' => $error404Exists ? 'resources/views/errors/404.blade.php' : 'Missing'],
            ['label' => 'APP_DEBUG Safety', 'ok' => $debugSafe, 'detail' => config('app.debug') ? 'APP_DEBUG=true (OK in local, set false in prod)' : 'APP_DEBUG=false'],
            ['label' => 'APP_URL Configured', 'ok' => $appUrlOk, 'detail' => $appUrl],
        ];

        return view('livewire.dashboard.deployment-checklist', [
            'checks' => $checks,
        ]);
    }
}
