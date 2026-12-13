<?php

namespace App\Actions;

use App\Enums\ElectricitySource;
use App\Enums\OutageFrequency;
use App\Enums\PriorityNeed;
use App\Enums\ReporterType;
use App\Enums\ReportSource;
use App\Enums\ReportStatus;
use App\Jobs\DispatchPublicReportConfirmation;
use App\Models\PublicReport;
use App\Models\State;
use App\Scopes\TenantScope;
use App\Services\NotificationService;
use App\Services\PublicReportingService;
use App\Services\TenantContext;
use Illuminate\Support\Facades\DB;

class CreatePublicReport
{
    public function __construct(
        private readonly PublicReportingService $reportingService,
        private readonly TenantContext $tenantContext,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @return array{
     *     report: PublicReport,
     *     is_duplicate: bool,
     *     original_report: PublicReport|null,
     *     message: string|null,
     * }
     */
    public function execute(array $data): array
    {
        $stateId = (int) $data['state_id'];
        $state = State::query()->findOrFail($stateId);

        $tenantId = isset($data['tenant_id'])
            ? (int) $data['tenant_id']
            : ($this->tenantContext->id() ?? $state->tenant_id);

        $communityId = isset($data['community_id']) && $data['community_id'] !== ''
            ? (int) $data['community_id']
            : null;

        $gps = $this->reportingService->validateGps(
            isset($data['latitude']) && $data['latitude'] !== '' ? (float) $data['latitude'] : null,
            isset($data['longitude']) && $data['longitude'] !== '' ? (float) $data['longitude'] : null,
            isset($data['location_accuracy_m']) && $data['location_accuracy_m'] !== '' ? (int) $data['location_accuracy_m'] : null,
        );

        $reporterName = trim((string) $data['reporter_name']);
        $reporterPhone = isset($data['reporter_phone']) && trim((string) $data['reporter_phone']) !== ''
            ? trim((string) $data['reporter_phone'])
            : null;
        $mainChallenge = trim((string) $data['main_challenge']);

        $original = $this->reportingService->findDuplicate(
            $tenantId,
            $communityId,
            $reporterPhone,
            $reporterName,
            $mainChallenge,
        );

        $isDuplicate = $original !== null;

        /** @var PublicReport $report */
        $report = DB::transaction(function () use (
            $data,
            $tenantId,
            $stateId,
            $communityId,
            $gps,
            $reporterName,
            $reporterPhone,
            $mainChallenge,
            $isDuplicate,
            $original,
        ): PublicReport {
            $trackingCode = $this->reportingService->generateTrackingCode($stateId, $tenantId);

            return PublicReport::withoutGlobalScope(TenantScope::class)->create([
                'tenant_id' => $tenantId,
                'state_id' => $stateId,
                'lga_id' => (int) $data['lga_id'],
                'ward_id' => isset($data['ward_id']) && $data['ward_id'] !== '' ? (int) $data['ward_id'] : null,
                'community_id' => $communityId,
                'community_name' => isset($data['community_name']) && trim((string) $data['community_name']) !== ''
                    ? trim((string) $data['community_name'])
                    : null,
                'tracking_code' => $trackingCode,
                'reporter_name' => $reporterName,
                'reporter_phone' => $reporterPhone,
                'reporter_email' => isset($data['reporter_email']) && trim((string) $data['reporter_email']) !== ''
                    ? strtolower(trim((string) $data['reporter_email']))
                    : null,
                'reporter_type' => $data['reporter_type'] ?? ReporterType::Resident->value,
                'has_electricity' => (bool) ($data['has_electricity'] ?? false),
                'electricity_source' => $data['electricity_source'] ?? ElectricitySource::None->value,
                'hours_per_day' => isset($data['hours_per_day']) && $data['hours_per_day'] !== '' ? (int) $data['hours_per_day'] : null,
                'outage_frequency' => $data['outage_frequency'] ?? OutageFrequency::Daily->value,
                'main_challenge' => $mainChallenge,
                'priority_need' => $data['priority_need'] ?? PriorityNeed::Lighting->value,
                'households_affected' => isset($data['households_affected']) && $data['households_affected'] !== '' ? (int) $data['households_affected'] : null,
                'has_school' => (bool) ($data['has_school'] ?? false),
                'has_health_centre' => (bool) ($data['has_health_centre'] ?? false),
                'has_water_pump' => (bool) ($data['has_water_pump'] ?? false),
                'has_market' => (bool) ($data['has_market'] ?? false),
                'latitude' => $gps['latitude'],
                'longitude' => $gps['longitude'],
                'location_accuracy_m' => $gps['location_accuracy_m'],
                'photo_path' => $data['photo_path'] ?? null,
                'status' => $isDuplicate ? ReportStatus::Duplicate : ReportStatus::Pending,
                'source' => $data['source'] ?? ReportSource::Web->value,
                'submitted_ip' => $data['submitted_ip'] ?? null,
                'user_agent' => $data['user_agent'] ?? null,
                'duplicate_of_id' => $original?->id,
                'consent_at' => $data['consent_at'] ?? now(),
            ]);
        });

        activity('public_reports')
            ->performedOn($report)
            ->withProperties([
                'tenant_id' => $report->tenant_id,
                'state_id' => $report->state_id,
                'tracking_code' => $report->tracking_code,
                'is_duplicate' => $isDuplicate,
                'source' => $report->source->value,
            ])
            ->log($isDuplicate ? 'Duplicate public report submitted' : 'Public report submitted');

        DispatchPublicReportConfirmation::dispatch(
            $report->id,
            $isDuplicate ? $original->tracking_code : $report->tracking_code,
            $report->reporter_phone,
            $report->tenant_id,
        );

        if (! $isDuplicate) {
            app(NotificationService::class)->notifyReportSubmitted($report);
        }

        $message = $isDuplicate
            ? "A similar report was already submitted for this community in the last 24 hours. Your tracking code is {$original->tracking_code}."
            : null;

        return [
            'report' => $report,
            'is_duplicate' => $isDuplicate,
            'original_report' => $original,
            'message' => $message,
        ];
    }
}
