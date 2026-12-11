<?php

namespace App\Actions;

use App\Models\PublicReport;

class FindReportByTrackingCode
{
    /**
     * Finds a public report by tracking code.
     * Supports both NG-{STATE}-{YEAR}-{NNNNNN} and legacy KOGI-{YEAR}-{NNNNN} formats,
     * case-insensitive, ignoring extra spaces or missing dashes.
     * Automatically respects TenantScope when a tenant context is active.
     */
    public function execute(string $inputCode): ?PublicReport
    {
        $normalized = strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', trim($inputCode)));

        if ($normalized === '') {
            return null;
        }

        $candidates = [$normalized];

        // Reconstruct canonical NG-XX-YYYY-NNNNNN format if dashes were omitted
        if (preg_match('/^NG([A-Z]{2})(\d{4})(\d{6})$/', $normalized, $matches) === 1) {
            $candidates[] = sprintf('NG-%s-%s-%s', $matches[1], $matches[2], $matches[3]);
        }

        // Reconstruct legacy KOGI-YYYY-NNNNN format if dashes were omitted
        if (preg_match('/^KOGI(\d{4})(\d{4,6})$/', $normalized, $matches) === 1) {
            $candidates[] = sprintf('KOGI-%s-%s', $matches[1], $matches[2]);
        }

        $trimmedUpper = strtoupper(trim($inputCode));
        if ($trimmedUpper !== '') {
            $candidates[] = $trimmedUpper;
        }

        $candidates = array_values(array_unique($candidates));

        return PublicReport::query()
            ->with(['state', 'lga', 'ward', 'community', 'duplicateOf'])
            ->where(function ($query) use ($candidates, $normalized): void {
                $query->whereIn('tracking_code', $candidates)
                    ->orWhereRaw("REPLACE(REPLACE(UPPER(tracking_code), '-', ''), ' ', '') = ?", [$normalized]);
            })
            ->first();
    }
}
