<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;

class StateComparisonExport implements FromArray
{
    /**
     * @param  list<array<string, mixed>>  $rows
     */
    public function __construct(private readonly array $rows) {}

    /**
     * @return list<list<mixed>>
     */
    public function array(): array
    {
        $output = [[
            'State',
            'Code',
            'Communities',
            'Assessed',
            'Assessed %',
            'Avg FRD',
            'Total Demand (kW)',
            'Total CAPEX (NGN)',
            'Avg Cost/HH (NGN)',
            'Verified %',
            'Pending Reports',
            'Top Solution',
            'Funding Gap (NGN)',
        ]];

        foreach ($this->rows as $row) {
            $output[] = [
                $row['state_name'] ?? '',
                $row['state_code'] ?? '',
                $row['communities'] ?? 0,
                $row['assessed'] ?? 0,
                $row['assessed_pct'] ?? 0,
                $row['avg_frd'] ?? 0,
                $row['total_demand_kw'] ?? 0,
                $row['total_capex'] ?? 0,
                $row['avg_cost_per_hh'] ?? 0,
                $row['verified_pct'] ?? 0,
                $row['pending_reports'] ?? 0,
                $row['top_solution'] ?? 'N/A',
                $row['funding_gap'] ?? 0,
            ];
        }

        return $output;
    }
}
