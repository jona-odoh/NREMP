<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;
use ZipArchive;

class RempBackupCommand extends Command
{
    protected $signature = 'remp:backup {--keep=7 : Number of recent backup archives to retain}';

    protected $description = 'Create a compressed backup of the REMP database and public storage files, keeping the last 7 backups.';

    public function handle(): int
    {
        $keep = max(1, (int) $this->option('keep'));
        $backupDir = storage_path('backups');
        File::ensureDirectoryExists($backupDir);

        $timestamp = now()->format('Y-m-d-His');
        $uniqueSuffix = substr(uniqid('', true), -4);
        $zipPath = $backupDir.DIRECTORY_SEPARATOR."remp-backup-{$timestamp}-{$uniqueSuffix}.zip";

        $zip = new ZipArchive;
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            $this->error("Failed to create backup archive at {$zipPath}");

            return self::FAILURE;
        }

        // 1. Database snapshot
        $connection = (string) config('database.default');
        $manifest = [
            'app' => 'REMP v2.0',
            'created_at' => now()->toIso8601String(),
            'connection' => $connection,
            'tables' => [],
        ];

        $tables = ['tenants', 'states', 'lgas', 'wards', 'communities', 'public_reports', 'field_visits', 'assessments', 'recommendations', 'cost_estimates', 'prioritisation_runs', 'investment_plans'];
        foreach ($tables as $table) {
            try {
                $manifest['tables'][$table] = DB::table($table)->count();
            } catch (\Throwable) {
                $manifest['tables'][$table] = null;
            }
        }

        $zip->addFromString('database/manifest.json', (string) json_encode($manifest, JSON_PRETTY_PRINT));

        $sqliteDb = (string) config('database.connections.sqlite.database', '');
        if ($connection === 'sqlite' && $sqliteDb !== ':memory:' && File::exists($sqliteDb)) {
            $zip->addFile($sqliteDb, 'database/database.sqlite');
        }

        // 2. Public storage files
        $publicStorage = storage_path('app/public');
        if (File::isDirectory($publicStorage)) {
            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($publicStorage, RecursiveDirectoryIterator::SKIP_DOTS),
            );
            /** @var SplFileInfo $file */
            foreach ($iterator as $file) {
                if ($file->isFile()) {
                    $realPath = $file->getRealPath();
                    if ($realPath !== false) {
                        $relative = 'storage/'.ltrim(str_replace($publicStorage, '', $realPath), DIRECTORY_SEPARATOR.'/');
                        $zip->addFile($realPath, str_replace('\\', '/', $relative));
                    }
                }
            }
        }

        $zip->close();

        // 3. Prune old backups (keep last N)
        $archives = collect(File::files($backupDir))
            ->filter(static fn (SplFileInfo $f): bool => str_starts_with($f->getFilename(), 'remp-backup-') && str_ends_with($f->getFilename(), '.zip'))
            ->sortByDesc(static fn (SplFileInfo $f): int => $f->getMTime())
            ->values();

        $pruned = 0;
        if ($archives->count() > $keep) {
            foreach ($archives->slice($keep) as $old) {
                File::delete($old->getPathname());
                $pruned++;
            }
        }

        activity('system')
            ->withProperties([
                'archive' => basename($zipPath),
                'retained' => min($archives->count(), $keep),
                'pruned' => $pruned,
            ])
            ->log('REMP backup completed');

        $this->info('Backup created: '.basename($zipPath)." (pruned {$pruned} old archives)");

        return self::SUCCESS;
    }
}
