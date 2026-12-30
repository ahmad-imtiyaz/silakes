<?php

namespace App\Lab\Quality;

use App\Enums\LabActionSource;
use App\Models\LabAuditItem;
use App\Models\LabIndicator;
use App\Models\LabSurvey;
use App\Models\MaintenancePlan;

/**
 * Label asal RTL (dibekukan saat dibuat) dan tautan kembali ke halaman asalnya.
 */
final class LabActionSources
{
    public static function label(LabActionSource $source, ?int $id): ?string
    {
        return match ($source) {
            LabActionSource::AuditItem => ($item = LabAuditItem::query()->with('audit:id,number')->find($id)) ? "{$item->audit->number} · {$item->aspect}{$item->position} {$item->item_text}" : null,
            LabActionSource::Indicator => ($i = LabIndicator::query()->find($id)) ? "{$i->code} {$i->name}" : null,
            LabActionSource::Survey => ($s = LabSurvey::query()->find($id)) ? "Survei: {$s->title}" : null,
            LabActionSource::MaintenancePlan => ($p = MaintenancePlan::query()->find($id)) ? "Pemeliharaan: {$p->title}" : null,
            LabActionSource::Manual => null,
        };
    }

    public static function exists(LabActionSource $source, ?int $id): bool
    {
        return $source === LabActionSource::Manual || self::label($source, $id) !== null;
    }
}
