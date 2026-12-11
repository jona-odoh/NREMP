<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;

class FieldVisitTemplateExport implements FromArray, WithHeadings
{
    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return [
            'State',
            'LGA',
            'Ward',
            'Community',
            'Visit Date',
            'Households Counted',
            'Has School',
            'Has Health Centre',
            'Has Water Pump',
            'Has Market',
            'Grid Distance Km',
            'Settlement Density',
            'Terrain',
            'Security Status',
            'Notes',
        ];
    }

    /**
     * @return list<list<string|int|float>>
     */
    public function array(): array
    {
        return [
            [
                'Kogi',
                'Okene',
                'Bariki',
                'Abuga Village',
                now()->toDateString(),
                420,
                'Yes',
                'Yes',
                'No',
                'Yes',
                12.5,
                'clustered',
                'flat',
                'safe',
                'Sample field visit row — replace with actual observations.',
            ],
        ];
    }
}
