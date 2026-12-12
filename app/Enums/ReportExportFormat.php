<?php

namespace App\Enums;

enum ReportExportFormat: string
{
    case Pdf = 'pdf';
    case Xlsx = 'xlsx';
    case Csv = 'csv';

    public function label(): string
    {
        return strtoupper($this->value);
    }
}
