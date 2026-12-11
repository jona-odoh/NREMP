<?php

namespace App\Jobs;

use App\Models\PublicReport;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class DispatchPublicReportConfirmation implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly int $reportId,
        public readonly string $trackingCode,
        public readonly ?string $recipientPhone,
        public readonly ?int $tenantId,
    ) {}

    public function handle(): void
    {
        // Step 2 stub: log-only notification dispatch (real SMS/WhatsApp gateway integrated in later steps).
        Log::info('REMP public report confirmation queued/logged.', [
            'report_id' => $this->reportId,
            'tracking_code' => $this->trackingCode,
            'recipient_phone' => $this->recipientPhone,
            'tenant_id' => $this->tenantId,
            'model' => PublicReport::class,
        ]);
    }
}
