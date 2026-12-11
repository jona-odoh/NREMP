<?php

namespace App\Models;

use App\Enums\VerificationAction;
use App\Traits\BelongsToTenant;
use Database\Factories\VerificationLogFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int|null $tenant_id
 * @property int|null $public_report_id
 * @property int|null $field_visit_id
 * @property int $actor_id
 * @property VerificationAction $action
 * @property string $from_status
 * @property string $to_status
 * @property string|null $note
 */
class VerificationLog extends Model
{
    use BelongsToTenant;

    /** @use HasFactory<VerificationLogFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'tenant_id',
        'public_report_id',
        'field_visit_id',
        'actor_id',
        'action',
        'from_status',
        'to_status',
        'note',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'action' => VerificationAction::class,
        ];
    }

    /**
     * @return BelongsTo<PublicReport, $this>
     */
    public function publicReport(): BelongsTo
    {
        return $this->belongsTo(PublicReport::class);
    }

    /**
     * @return BelongsTo<FieldVisit, $this>
     */
    public function fieldVisit(): BelongsTo
    {
        return $this->belongsTo(FieldVisit::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
