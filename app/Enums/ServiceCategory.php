<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Kategori layanan yang bisa ditagihkan.
 */
enum ServiceCategory: string
{
    use HasOptions;

    case Registration = 'registration';
    case Consultation = 'consultation';
    case Ancillary = 'ancillary';
    case Room = 'room';
    case Procedure = 'procedure';
    case Administration = 'administration';

    public function label(): string
    {
        return match ($this) {
            self::Registration => 'Pendaftaran',
            self::Consultation => 'Konsultasi',
            self::Ancillary => 'Penunjang',
            self::Room => 'Kamar',
            self::Procedure => 'Tindakan',
            self::Administration => 'Administrasi',
        };
    }
}
