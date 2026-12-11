<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class DispatchVerificationNotification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly string $subjectType,
        public readonly int $subjectId,
        public readonly string $action,
        public readonly ?int $tenantId,
        public readonly ?int $stateId,
        public readonly ?string $note = null,
    ) {}

    public function handle(): void
    {
        // Step 3 stub: log-only verification notification dispatch.
        Log::info('REMP verification notification dispatched.', [
            'subject_type' => $this->subjectType,
            'subject_id' => $this->subjectId,
            'action' => $this->action,
            'tenant_id' => $this->tenantId,
            'state_id' => $this->stateId,
            'note' => $this->note,
        ]);
    }
}
