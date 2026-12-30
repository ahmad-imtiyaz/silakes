<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Asal baris rencana tindak lanjut (RTL) mutu lab.
 */
enum LabActionSource: string
{
    use HasOptions;

    case AuditItem = 'audit_item';
    case Indicator = 'indicator';
    case Survey = 'survey';
    case MaintenancePlan = 'maintenance_plan';
    case Manual = 'manual';

    public function label(): string
    {
        return match ($this) {
            self::AuditItem => 'Audit kelayakan',
            self::Indicator => 'Indikator mutu',
            self::Survey => 'Survei kepuasan',
            self::MaintenancePlan => 'Pemeliharaan',
            self::Manual => 'Lainnya',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::AuditItem => 'info',
            self::Indicator => 'sky',
            self::Survey => 'teal',
            self::MaintenancePlan => 'warning',
            self::Manual => 'gray',
        };
    }
}
