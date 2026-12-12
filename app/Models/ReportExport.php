<?php

namespace App\Models;

use App\Enums\ReportExportFormat;
use App\Enums\ReportExportStatus;
use App\Enums\ReportExportType;
use App\Traits\BelongsToTenant;
use Database\Factories\ReportExportFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int|null $tenant_id
 * @property ReportExportType $report_type
 * @property int|null $scope_id
 * @property string $scope_name
 * @property string|null $file_path
 * @property ReportExportFormat $file_format
 * @property array<string, mixed>|null $parameters_snapshot
 * @property int $generated_by
 * @property ReportExportStatus $status
 * @property string|null $error_message
 */
class ReportExport extends Model
{
    use BelongsToTenant;

    /** @use HasFactory<ReportExportFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'tenant_id',
        'report_type',
        'scope_id',
        'scope_name',
        'file_path',
        'file_format',
        'parameters_snapshot',
        'generated_by',
        'status',
        'error_message',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'report_type' => ReportExportType::class,
            'file_format' => ReportExportFormat::class,
            'parameters_snapshot' => 'array',
            'status' => ReportExportStatus::class,
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function generator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generated_by');
    }
}
