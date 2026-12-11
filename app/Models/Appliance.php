<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class Appliance extends Model
{
    use BelongsToTenant;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'tenant_id',
        'state_id',
        'name',
        'category',
        'rated_watts',
        'daily_hours',
        'is_default',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rated_watts' => 'integer',
            'daily_hours' => 'decimal:2',
            'is_default' => 'boolean',
        ];
    }
}
