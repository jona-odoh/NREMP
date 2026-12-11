<?php

namespace App\Actions;

use App\Models\FieldVisit;
use App\Models\User;
use App\Services\VerificationService;

class VerifyFieldVisit
{
    public function __construct(
        private readonly VerificationService $verificationService,
    ) {}

    public function execute(User $actor, FieldVisit $visit, string $note): FieldVisit
    {
        return $this->verificationService->verifyVisit($actor, $visit, $note);
    }
}
