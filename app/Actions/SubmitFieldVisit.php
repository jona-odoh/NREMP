<?php

namespace App\Actions;

use App\Models\FieldVisit;
use App\Models\User;
use App\Services\FieldCollectionService;

class SubmitFieldVisit
{
    public function __construct(
        private readonly FieldCollectionService $fieldCollectionService,
    ) {}

    public function execute(User $actor, FieldVisit $visit): FieldVisit
    {
        return $this->fieldCollectionService->submitVisit($actor, $visit);
    }
}
