<?php

namespace App\Actions;

use App\Models\FieldDraft;
use App\Models\User;
use App\Services\FieldCollectionService;

class SyncFieldDraft
{
    public function __construct(
        private readonly FieldCollectionService $fieldCollectionService,
    ) {}

    /**
     * @param  array<string, mixed>  $draftData
     * @return array{draft: FieldDraft, status: string, conflict: array<string, mixed>|null}
     */
    public function execute(User $user, array $draftData): array
    {
        return $this->fieldCollectionService->syncDraft($user, $draftData);
    }
}
