<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Status berkas klaim KLM-: draf → terverifikasi (hasil verifikator tiruan) → dibayar (BKM-) → selesai
 * (semua kunjungan pending/tidak layak sudah ditindaklanjuti).
 */
enum ClaimStatus: string
{
    use HasOptions;

    case Draft = 'draft';
    case Verified = 'verified';
    case Paid = 'paid';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::Verified => 'Terverifikasi',
            self::Paid => 'Dibayar',
            self::Closed => 'Selesai',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Draft => 'gray',
            self::Verified => 'warning',
            self::Paid => 'success',
            self::Closed => 'teal',
        };
    }
}
