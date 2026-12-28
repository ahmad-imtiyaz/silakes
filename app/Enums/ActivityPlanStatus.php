<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Status RUK/RPK: disusun PJ Program, diajukan, lalu disetujui atau dikembalikan Kepala Puskesmas
 * (keputusan user 29 Des 2026). Rencana yang sudah disetujui tidak diubah lagi.
 */
enum ActivityPlanStatus: string
{
    use HasOptions;

    case Draft = 'draft';
    case Submitted = 'submitted';
    case Approved = 'approved';
    case Returned = 'returned';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::Submitted => 'Diajukan',
            self::Approved => 'Disetujui',
            self::Returned => 'Dikembalikan',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Draft => 'gray',
            self::Submitted => 'info',
            self::Approved => 'success',
            self::Returned => 'warning',
        };
    }

    /** Masih bisa diubah penyusun (draf, atau dikembalikan lalu diperbaiki). */
    public function isEditable(): bool
    {
        return $this === self::Draft || $this === self::Returned;
    }
}
