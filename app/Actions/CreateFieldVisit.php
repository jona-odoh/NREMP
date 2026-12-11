<?php

namespace App\Actions;

use App\Models\FieldVisit;
use App\Models\User;
use App\Services\FieldCollectionService;

class CreateFieldVisit
{
    public function __construct(
        private readonly FieldCollectionService $fieldCollectionService,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(User $collector, array $data, bool $submit = false): FieldVisit
    {
        return $this->fieldCollectionService->createVisit($collector, $data, $submit);
    }
}
