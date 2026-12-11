<?php

namespace Database\Factories;

use App\Enums\DraftSyncStatus;
use App\Models\FieldDraft;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<FieldDraft>
 */
class FieldDraftFactory extends Factory
{
    protected $model = FieldDraft::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tenant_id' => null,
            'state_id' => null,
            'user_id' => User::factory(),
            'draft_key' => (string) Str::uuid(),
            'payload' => ['notes' => 'Offline field draft'],
            'community_id' => null,
            'public_report_id' => null,
            'last_synced_at' => null,
            'sync_status' => DraftSyncStatus::Local,
            'conflict_data' => null,
        ];
    }
}
