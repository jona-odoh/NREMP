<?php

namespace App\Services;

use App\Actions\CreatePublicReport;
use App\Enums\ElectricitySource;
use App\Enums\OutageFrequency;
use App\Enums\PriorityNeed;
use App\Enums\ReporterType;
use App\Enums\ReportSource;
use App\Models\Community;
use App\Models\Lga;
use App\Models\State;
use App\Scopes\TenantScope;
use Illuminate\Support\Str;

class SmsReportingService
{
    public function __construct(
        private readonly CreatePublicReport $createPublicReport,
    ) {}

    /**
     * Parses an inbound SMS message in the format:
     * "POWER [State] [LGA] [Community] [HasElectricity Yes/No] [Challenge]"
     *
     * @return array{
     *     success: bool,
     *     tracking_code: string|null,
     *     message: string,
     *     report_id?: int,
     *     errors?: array<string, string>,
     * }
     */
    public function parseSmsReport(string $message, string $phone): array
    {
        $clean = trim((string) preg_replace('/\s+/', ' ', $message));

        if ($clean === '' || ! str_starts_with(strtoupper($clean), 'POWER ')) {
            return [
                'success' => false,
                'tracking_code' => null,
                'message' => 'Invalid SMS format. Expected: POWER [State] [LGA] [Community] [Yes/No] [Challenge]',
                'errors' => ['message' => 'SMS must begin with the keyword POWER.'],
            ];
        }

        $body = trim(substr($clean, 6));

        // Match the Yes/No electricity indicator to cleanly split geography from challenge
        if (preg_match('/^(.*?)\s+(yes|no)\s+(.+)$/i', $body, $matches) !== 1) {
            return [
                'success' => false,
                'tracking_code' => null,
                'message' => 'Invalid SMS format. Include Yes or No for electricity followed by the challenge description.',
                'errors' => ['message' => 'Could not locate Yes/No electricity indicator and challenge text.'],
            ];
        }

        $locationPart = trim($matches[1]);
        $hasElectricity = strtolower($matches[2]) === 'yes';
        $challenge = trim($matches[3]);

        $tokens = preg_split('/\s+/', $locationPart);
        if (! is_array($tokens) || count($tokens) < 3) {
            return [
                'success' => false,
                'tracking_code' => null,
                'message' => 'Invalid SMS format. Provide State, LGA, and Community before Yes/No.',
                'errors' => ['location' => 'State, LGA, and Community are required.'],
            ];
        }

        $stateToken = $tokens[0];
        $lgaToken = $tokens[1];
        $communityToken = implode(' ', array_slice($tokens, 2));

        $state = State::query()
            ->whereRaw('LOWER(name) = ?', [strtolower($stateToken)])
            ->orWhereRaw('LOWER(code) = ?', [strtolower($stateToken)])
            ->orWhereRaw('LOWER(slug) = ?', [Str::slug($stateToken)])
            ->first();

        if (! $state) {
            return [
                'success' => false,
                'tracking_code' => null,
                'message' => "Unrecognized state '{$stateToken}'.",
                'errors' => ['state' => "State '{$stateToken}' not found."],
            ];
        }

        $lga = Lga::withoutGlobalScope(TenantScope::class)
            ->where('state_id', $state->id)
            ->where(function ($query) use ($lgaToken): void {
                $query->whereRaw('LOWER(name) = ?', [strtolower($lgaToken)])
                    ->orWhereRaw('LOWER(slug) = ?', [Str::slug(str_replace('/', '-', $lgaToken))]);
            })
            ->first();

        if (! $lga) {
            return [
                'success' => false,
                'tracking_code' => null,
                'message' => "Unrecognized LGA '{$lgaToken}' in {$state->name}.",
                'errors' => ['lga' => "LGA '{$lgaToken}' not found in {$state->name}."],
            ];
        }

        $community = Community::withoutGlobalScope(TenantScope::class)
            ->where('lga_id', $lga->id)
            ->where(function ($query) use ($communityToken): void {
                $query->whereRaw('LOWER(name) = ?', [strtolower($communityToken)])
                    ->orWhereRaw('LOWER(slug) = ?', [Str::slug($communityToken)]);
            })
            ->first();

        $result = $this->createPublicReport->execute([
            'tenant_id' => $state->tenant_id ?? $lga->tenant_id,
            'state_id' => $state->id,
            'lga_id' => $lga->id,
            'ward_id' => $community?->ward_id,
            'community_id' => $community?->id,
            'community_name' => $community ? null : $communityToken,
            'reporter_name' => 'SMS Reporter ('.$phone.')',
            'reporter_phone' => $phone,
            'reporter_type' => ReporterType::Resident->value,
            'has_electricity' => $hasElectricity,
            'electricity_source' => $hasElectricity ? ElectricitySource::GridUnreliable->value : ElectricitySource::None->value,
            'hours_per_day' => $hasElectricity ? 4 : 0,
            'outage_frequency' => OutageFrequency::Daily->value,
            'main_challenge' => $challenge,
            'priority_need' => PriorityNeed::Lighting->value,
            'source' => ReportSource::Sms->value,
        ]);

        $displayCode = $result['is_duplicate'] && $result['original_report'] !== null
            ? $result['original_report']->tracking_code
            : $result['report']->tracking_code;

        return [
            'success' => true,
            'tracking_code' => $displayCode,
            'report_id' => $result['report']->id,
            'message' => $result['message'] ?? "Thank you. Your report has been received. Tracking code: {$displayCode}.",
        ];
    }
}
