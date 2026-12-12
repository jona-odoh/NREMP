<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithTitle;

class StateInvestmentExport implements Export, WithMultipleSheets
{
    /**
     * @param  array<string, mixed>  $summary
     * @param  list<list<mixed>>  $rankedRows
     * @param  list<list<mixed>>  $lgaRows
     */
    public function __construct(
        private readonly array $summary,
        private readonly array $rankedRows,
        private readonly array $lgaRows,
    ) {}

    /**
     * @return list<object>
     */
    public function sheets(): array
    {
        return [
            new class($this->summary) implements FromArray, WithTitle
            {
                /**
                 * @param  array<string, mixed>  $summary
                 */
                public function __construct(private readonly array $summary) {}

                /**
                 * @return list<list<mixed>>
                 */
                public function array(): array
                {
                    return [
                        ['Metric', 'Value'],
                        ['Report Title', $this->summary['title'] ?? ''],
                        ['State', $this->summary['state_name'] ?? ''],
                        ['Total Communities', $this->summary['total_communities'] ?? 0],
                        ['Total Households', $this->summary['total_households'] ?? 0],
                        ['Total Beneficiaries', $this->summary['total_beneficiaries'] ?? 0],
                        ['Total Demand (kW)', $this->summary['total_demand_kw'] ?? 0],
                        ['Total CAPEX (NGN)', $this->summary['total_capex'] ?? 0],
                        ['Generated On', $this->summary['generated_at'] ?? ''],
                    ];
                }

                public function title(): string
                {
                    return 'Executive Summary';
                }
            },
            new class($this->rankedRows) implements FromArray, WithTitle
            {
                /**
                 * @param  list<list<mixed>>  $rows
                 */
                public function __construct(private readonly array $rows) {}

                /**
                 * @return list<list<mixed>>
                 */
                public function array(): array
                {
                    return array_merge([
                        [
                            'Rank',
                            'Community',
                            'LGA',
                            'Ward',
                            'Households',
                            'Beneficiaries',
                            'FRD Level',
                            'FRD Score',
                            'Demand (kW)',
                            'Solution Type',
                            'CAPEX (NGN)',
                            'Cost/HH (NGN)',
                            'Total Score',
                        ],
                    ], $this->rows);
                }

                public function title(): string
                {
                    return 'Ranked Communities';
                }
            },
            new class($this->lgaRows) implements FromArray, WithTitle
            {
                /**
                 * @param  list<list<mixed>>  $rows
                 */
                public function __construct(private readonly array $rows) {}

                /**
                 * @return list<list<mixed>>
                 */
                public function array(): array
                {
                    return array_merge([
                        ['LGA', 'Communities', 'Households', 'Demand (kW)', 'Total CAPEX (NGN)'],
                    ], $this->rows);
                }

                public function title(): string
                {
                    return 'By LGA';
                }
            },
        ];
    }
}
