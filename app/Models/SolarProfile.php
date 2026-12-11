<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Database\Factories\SolarProfileFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int|null $tenant_id
 * @property int|null $state_id
 * @property string $name
 * @property string $peak_sun_hours
 * @property string|null $avg_temperature_c
 * @property string $derating_factor
 * @property array<string, mixed>|null $monthly_ghi
 * @property bool $is_default
 */
class SolarProfile extends Model
{
    use BelongsToTenant;

    /** @use HasFactory<SolarProfileFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'tenant_id',
        'state_id',
        'name',
        'peak_sun_hours',
        'avg_temperature_c',
        'derating_factor',
        'monthly_ghi',
        'is_default',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'peak_sun_hours' => 'decimal:2',
            'avg_temperature_c' => 'decimal:1',
            'derating_factor' => 'decimal:2',
            'monthly_ghi' => 'array',
            'is_default' => 'boolean',
        ];
    }
}
