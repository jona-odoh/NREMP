<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithTitle;

class NationalPriorityExport implements Export, WithMultipleSheets
{
    /**
     * @param  list<list<mixed>>  $topRows
     * @param  list<list<mixed>>  $stateRows
     */
    public function __construct(
        private readonly array $topRows,
        private readonly array $stateRows,
    ) {}

    /**
     * @return list<object>
     */
    public function sheets(): array
    {
        return [
            new class($this->topRows) implements FromArray, WithTitle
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
                            'National Rank',
                            'State Rank',
                            'State',
                            'LGA',
                            'Community',
                            'Households',
                            'FRD Level',
                            'FRD Score',
                            'Demand (kW)',
                            'Solution Type',
                            'CAPEX (NGN)',
                            'Cost/HH (NGN)',
                            'Equity Bonus',
                            'Total Score',
                        ],
                    ], $this->rows);
                }

                public function title(): string
                {
                    return 'Top 500 National';
                }
            },
            new class($this->stateRows) implements FromArray, WithTitle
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
                        ['State', 'Communities Ranked', 'Households', 'Demand (kW)', 'Total CAPEX (NGN)', 'Avg Score'],
                    ], $this->rows);
                }

                public function title(): string
                {
                    return 'State Ranking';
                }
            },
        ];
    }
}
