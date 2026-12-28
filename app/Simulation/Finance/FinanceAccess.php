<?php

namespace App\Simulation\Finance;

use App\Enums\SimAbility;
use App\Simulation\SimGate;

/**
 * Siapa yang boleh membuka halaman keuangan lanjutan U-05B (Akun & Pusat Biaya, Rencana Anggaran,
 * Belanja & Utang Pemasok): Bagian Keuangan, Unit Pemakai, Pengadaan, Pemberi Persetujuan, dan dosen.
 */
final class FinanceAccess
{
    public static function canOpen(): bool
    {
        return app(SimGate::class)->canView(SimAbility::ViewFinance);
    }

    public static function allows(SimAbility $ability): bool
    {
        return app(SimGate::class)->allows($ability);
    }
}
