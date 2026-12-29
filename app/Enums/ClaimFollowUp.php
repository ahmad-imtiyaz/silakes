<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Tindak lanjut kunjungan klaim yang tidak dibayar: diajukan lagi di berkas susulan (pending) atau dialihkan
 * ke tanggungan pasien lewat koreksi pembayaran jaminan (tidak layak).
 */
enum ClaimFollowUp: string
{
    use HasOptions;

    case Resubmitted = 'resubmitted';
    case TransferredToPatient = 'transferred_to_patient';

    public function label(): string
    {
        return match ($this) {
            self::Resubmitted => 'Diajukan di berkas susulan',
            self::TransferredToPatient => 'Dialihkan ke tanggungan pasien',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Resubmitted => 'teal',
            self::TransferredToPatient => 'sky',
        };
    }
}
