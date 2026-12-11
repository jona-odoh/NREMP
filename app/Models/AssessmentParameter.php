<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Database\Factories\AssessmentParameterFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int|null $tenant_id
 * @property int|null $state_id
 * @property string $distribution_loss_margin
 * @property string $coincidence_factor_dense
 * @property string $coincidence_factor_dispersed
 * @property string $coincidence_factor_clustered
 * @property string $coincidence_factor_default
 * @property int $system_voltage
 * @property int $days_per_year
 * @property bool $is_active
 * @property int|null $changed_by
 * @property string|null $change_reason
 */
class AssessmentParameter extends Model
{
    use BelongsToTenant;

    /** @use HasFactory<AssessmentParameterFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'tenant_id',
        'state_id',
        'distribution_loss_margin',
        'coincidence_factor_dense',
        'coincidence_factor_dispersed',
        'coincidence_factor_clustered',
        'coincidence_factor_default',
        'system_voltage',
        'days_per_year',
        'is_active',
        'changed_by',
        'change_reason',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'distribution_loss_margin' => 'decimal:3',
            'coincidence_factor_dense' => 'decimal:2',
            'coincidence_factor_dispersed' => 'decimal:2',
            'coincidence_factor_clustered' => 'decimal:2',
            'coincidence_factor_default' => 'decimal:2',
            'system_voltage' => 'integer',
            'days_per_year' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
