<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Keadaan dokumen terkendali pada suatu tanggal (dihitung, tidak disimpan): dasar indikator mutu lab 1.
 */
enum ControlledDocumentState: string
{
    use HasOptions;

    case Active = 'active';
    case ReviewDue = 'review_due';
    case Missing = 'missing';
    case Pending = 'pending';
    case Withdrawn = 'withdrawn';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Berlaku',
            self::ReviewDue => 'Perlu ditinjau ulang',
            self::Missing => 'Belum ada berkas',
            self::Pending => 'Belum berlaku',
            self::Withdrawn => 'Dicabut',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Active => 'success',
            self::ReviewDue => 'warning',
            self::Missing => 'danger',
            self::Pending => 'info',
            self::Withdrawn => 'gray',
        };
    }
}
