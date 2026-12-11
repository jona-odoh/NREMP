<?php

namespace App\Exports;

use App\Models\PublicReport;
use Illuminate\Database\Eloquent\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

/**
 * @implements WithMapping<PublicReport>
 */
class PublicReportsExport implements FromCollection, WithHeadings, WithMapping
{
    /**
     * @param  Collection<int, PublicReport>  $reports
     */
    public function __construct(
        private readonly Collection $reports,
    ) {}

    /**
     * @return Collection<int, PublicReport>
     */
    public function collection(): Collection
    {
        return $this->reports;
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return [
            'Tracking Code',
            'State',
            'LGA',
            'Ward',
            'Community',
            'Reporter',
            'Phone',
            'Status',
            'Source',
            'Priority Need',
            'Submitted At',
        ];
    }

    /**
     * @param  PublicReport  $row
     * @return list<string|null>
     */
    public function map($row): array
    {
        return [
            $row->tracking_code,
            $row->state->name ?? null,
            $row->lga->name ?? null,
            $row->ward->name ?? null,
            $row->resolvedCommunityName(),
            $row->reporter_name,
            $row->reporter_phone,
            $row->status->label(),
            $row->source->label(),
            $row->priority_need->label(),
            $row->created_at?->format('Y-m-d H:i'),
        ];
    }
}
