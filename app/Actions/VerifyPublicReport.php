<?php

namespace App\Actions;

use App\Models\PublicReport;
use App\Models\User;
use App\Services\VerificationService;

class VerifyPublicReport
{
    public function __construct(
        private readonly VerificationService $verificationService,
    ) {}

    public function execute(User $actor, PublicReport $report, string $note): PublicReport
    {
        return $this->verificationService->verifyReport($actor, $report, $note);
    }
}
