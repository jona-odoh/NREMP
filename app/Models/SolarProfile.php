<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class SolarProfile extends Model
{
    use BelongsToTenant;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'tenant_id',
        'state_id',
        'name',
        'peak_sun_hours',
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
            'monthly_ghi' => 'array',
            'is_default' => 'boolean',
        ];
    }
}
