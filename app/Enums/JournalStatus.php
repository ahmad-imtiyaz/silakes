<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Status jurnal: usulan otomatis menunggu diposting; jurnal umum disusun (draf), diajukan, lalu
 * terposting saat disetujui atau ditolak. Jurnal terposting tidak bisa diubah (koreksi lewat jurnal balik).
 */
enum JournalStatus: string
{
    use HasOptions;

    case Proposed = 'proposed';
    case Draft = 'draft';
    case Submitted = 'submitted';
    case Posted = 'posted';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Proposed => 'Usulan',
            self::Draft => 'Draf',
            self::Submitted => 'Menunggu persetujuan',
            self::Posted => 'Terposting',
            self::Rejected => 'Ditolak',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Proposed => 'sky',
            self::Draft => 'gray',
            self::Submitted => 'warning',
            self::Posted => 'success',
            self::Rejected => 'danger',
        };
    }
}
