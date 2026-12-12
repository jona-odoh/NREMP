<?php

namespace App\Jobs;

use App\Models\ReportExport;
use App\Scopes\TenantScope;
use App\Services\ReportService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class GenerateReport implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly int $reportExportId) {}

    public function handle(ReportService $reportService): void
    {
        $export = ReportExport::withoutGlobalScope(TenantScope::class)->find($this->reportExportId);
        if ($export === null) {
            return;
        }

        $reportService->processExport($export);
    }
}
