<?php

namespace App\Models;

use App\Enums\DraftSyncStatus;
use App\Traits\BelongsToTenant;
use Database\Factories\FieldDraftFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $tenant_id
 * @property int|null $state_id
 * @property int $user_id
 * @property string $draft_key
 * @property array<string, mixed> $payload
 * @property int|null $community_id
 * @property int|null $public_report_id
 * @property Carbon|null $last_synced_at
 * @property DraftSyncStatus $sync_status
 * @property array<string, mixed>|null $conflict_data
 */
class FieldDraft extends Model
{
    use BelongsToTenant;

    /** @use HasFactory<FieldDraftFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'tenant_id',
        'state_id',
        'user_id',
        'draft_key',
        'payload',
        'community_id',
        'public_report_id',
        'last_synced_at',
        'sync_status',
        'conflict_data',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'last_synced_at' => 'datetime',
            'sync_status' => DraftSyncStatus::class,
            'conflict_data' => 'array',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Community, $this>
     */
    public function community(): BelongsTo
    {
        return $this->belongsTo(Community::class);
    }

    /**
     * @return BelongsTo<PublicReport, $this>
     */
    public function publicReport(): BelongsTo
    {
        return $this->belongsTo(PublicReport::class);
    }
}
