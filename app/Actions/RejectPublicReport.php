<?php

namespace App\Actions;

use App\Models\PublicReport;
use App\Models\User;
use App\Services\VerificationService;

class RejectPublicReport
{
    public function __construct(
        private readonly VerificationService $verificationService,
    ) {}

    public function execute(User $actor, PublicReport $report, string $reason): PublicReport
    {
        return $this->verificationService->rejectReport($actor, $report, $reason);
    }
}
