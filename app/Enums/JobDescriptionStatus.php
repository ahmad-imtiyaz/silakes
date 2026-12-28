<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Status uraian jabatan (UJ-): disusun Bagian SDM, diajukan, lalu disetujui/ditolak Pimpinan.
 * Yang sudah disetujui tidak diubah; perubahan dibuat sebagai versi baru.
 */
enum JobDescriptionStatus: string
{
    use HasOptions;

    case Draft = 'draft';
    case Submitted = 'submitted';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::Submitted => 'Diajukan',
            self::Approved => 'Disetujui',
            self::Rejected => 'Ditolak',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Draft => 'gray',
            self::Submitted => 'info',
            self::Approved => 'success',
            self::Rejected => 'danger',
        };
    }

    /** Masih bisa diubah Bagian SDM (draf, atau ditolak lalu diperbaiki). */
    public function isEditable(): bool
    {
        return $this === self::Draft || $this === self::Rejected;
    }
}
