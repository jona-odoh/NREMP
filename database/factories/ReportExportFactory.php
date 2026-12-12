<?php

namespace Database\Factories;

use App\Enums\ReportExportFormat;
use App\Enums\ReportExportStatus;
use App\Enums\ReportExportType;
use App\Models\ReportExport;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ReportExport>
 */
class ReportExportFactory extends Factory
{
    protected $model = ReportExport::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tenant_id' => null,
            'report_type' => ReportExportType::CommunityDossier,
            'scope_id' => null,
            'scope_name' => 'Demo Community',
            'file_path' => null,
            'file_format' => ReportExportFormat::Pdf,
            'parameters_snapshot' => [],
            'generated_by' => User::factory(),
            'status' => ReportExportStatus::Queued,
            'error_message' => null,
        ];
    }
}
