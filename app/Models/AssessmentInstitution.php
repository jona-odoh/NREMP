<?php

namespace App\Models;

use App\Enums\InstitutionType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $assessment_id
 * @property InstitutionType $institution_type
 * @property string|null $name
 * @property int $quantity
 * @property string $load_kw
 * @property string $daily_energy_kwh
 * @property string|null $notes
 */
class AssessmentInstitution extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'assessment_id',
        'institution_type',
        'name',
        'quantity',
        'load_kw',
        'daily_energy_kwh',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'institution_type' => InstitutionType::class,
            'quantity' => 'integer',
            'load_kw' => 'decimal:3',
            'daily_energy_kwh' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<Assessment, $this>
     */
    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class);
    }
}
