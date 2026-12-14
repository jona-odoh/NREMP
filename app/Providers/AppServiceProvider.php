<?php

namespace App\Providers;

use App\Services\TenantContext;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(TenantContext::class, fn (): TenantContext => new TenantContext);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        setPermissionsTeamId(TenantContext::FEDERAL_TEAM_ID);

        Queue::failing(static function (JobFailed $event): void {
            Log::error('Queued job failed: '.$event->job->resolveName().' — '.$event->exception->getMessage(), [
                'exception' => $event->exception,
                'connection' => $event->connectionName,
                'queue' => $event->job->getQueue(),
            ]);
        });
    }
}
