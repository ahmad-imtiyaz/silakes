<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Hasil verifikasi tiruan per kunjungan (VK-1–VK-5): layak dibayar, pending (berkas belum lengkap, bisa diajukan
 * lagi di berkas susulan), atau tidak layak (dialihkan ke tanggungan pasien).
 */
enum ClaimResult: string
{
    use HasOptions;

    case Eligible = 'eligible';
    case Pending = 'pending';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Eligible => 'Layak',
            self::Pending => 'Pending',
            self::Rejected => 'Tidak layak',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Eligible => 'success',
            self::Pending => 'warning',
            self::Rejected => 'danger',
        };
    }
}
