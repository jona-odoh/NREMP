<?php

namespace App\Enums;

enum CostComponent: string
{
    case SolarPanels = 'solar_panels';
    case Batteries = 'batteries';
    case Inverter = 'inverter';
    case MountingStructure = 'mounting_structure';
    case WiringDistribution = 'wiring_distribution';
    case InstallationLabour = 'installation_labour';
    case LogisticsTransport = 'logistics_transport';
    case CommunityTraining = 'community_training';
    case MonitoringMaintenance = 'monitoring_maintenance';

    public function label(): string
    {
        return match ($this) {
            self::SolarPanels => 'Solar PV Panels',
            self::Batteries => 'Battery Energy Storage',
            self::Inverter => 'Inverter & Charge Controller',
            self::MountingStructure => 'Mounting Structure & Civil Works',
            self::WiringDistribution => 'Wiring & Distribution Network',
            self::InstallationLabour => 'Installation & Commissioning Labour',
            self::LogisticsTransport => 'Logistics & Site Transport',
            self::CommunityTraining => 'Community Operator Training',
            self::MonitoringMaintenance => 'Monitoring & 1-Year Maintenance',
        };
    }
}
