<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Spatie\Activitylog\Models\Activity;

uses(RefreshDatabase::class);

test('php artisan remp:backup creates a zip archive, retains at most 7 backups, and logs activity', function () {
    $backupDir = storage_path('backups');
    File::deleteDirectory($backupDir);
    File::ensureDirectoryExists($backupDir);

    // Pre-create 8 dummy older archives
    for ($i = 1; $i <= 8; $i++) {
        $path = $backupDir.DIRECTORY_SEPARATOR."remp-backup-2026-01-0{$i}-020000-000{$i}.zip";
        File::put($path, 'dummy');
        touch($path, now()->subDays(10 - $i)->timestamp);
    }

    $exitCode = Artisan::call('remp:backup');
    expect($exitCode)->toBe(0);

    $zips = collect(File::files($backupDir))
        ->filter(static fn ($f): bool => str_ends_with($f->getFilename(), '.zip'));

    expect($zips->count())->toBe(7);

    $log = Activity::query()->where('log_name', 'system')->latest('id')->first();
    expect($log)->not->toBeNull()
        ->and($log->description)->toBe('REMP backup completed');

    // Clean up test backup files
    File::deleteDirectory($backupDir);
});
