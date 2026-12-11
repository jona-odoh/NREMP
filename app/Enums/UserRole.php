<?php

namespace App\Enums;

enum UserRole: string
{
    case SuperAdmin = 'Super Admin';
    case StateAdmin = 'State Admin';
    case LgaOfficer = 'LGA Officer';
    case FieldCollector = 'Field Collector';
    case EnergyAnalyst = 'Energy Analyst';
    case StakeholderViewer = 'Stakeholder Viewer';

    public function description(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Federal administrator across all tenants, national defaults, and state onboarding.',
            self::StateAdmin => 'State tenant administrator managing LGAs, users, cost templates, and solar profiles.',
            self::LgaOfficer => 'Verifies reports and oversees communities within assigned LGAs.',
            self::FieldCollector => 'Collects community needs assessments within assigned LGAs and wards.',
            self::EnergyAnalyst => 'Manages state assumptions, demand modeling, and national energy defaults.',
            self::StakeholderViewer => 'Read-only analytical access scoped to assigned tenant or federal view.',
        };
    }

    /**
     * @return list<self>
     */
    public static function tenantRoles(): array
    {
        return [
            self::StateAdmin,
            self::LgaOfficer,
            self::FieldCollector,
            self::EnergyAnalyst,
            self::StakeholderViewer,
        ];
    }
}
