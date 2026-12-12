<?php

namespace App\Enums;

enum ReportExportType: string
{
    case CommunityDossier = 'community_dossier';
    case LgaReport = 'lga_report';
    case StateInvestmentReport = 'state_investment_report';
    case NationalPriorityReport = 'national_priority_report';
    case PartnerPipeline = 'partner_pipeline';

    public function label(): string
    {
        return match ($this) {
            self::CommunityDossier => 'Community Dossier',
            self::LgaReport => 'LGA Report',
            self::StateInvestmentReport => 'State Investment Report',
            self::NationalPriorityReport => 'National Priority Investment Report',
            self::PartnerPipeline => 'Partner Pipeline Export (Anonymised)',
        };
    }
}
