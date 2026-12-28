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

    /** Rekonsiliasi & Laporan: Bagian Keuangan, Kasir, dan dosen pengampu. */
    public static function canReconcile(): bool
    {
        return app(SimGate::class)->canView(SimAbility::ViewReconciliation);
    }

    /**
     * Laporan yang boleh dibuka: realisasi anggaran dan biaya per layanan hanya untuk peran
     * ber-izin melihat keuangan lanjutan (Kasir hanya rekonsiliasi, kas, dan piutang).
     *
     * @return array<string, string>
     */
    public static function reports(): array
    {
        $finance = self::canOpen();

        return array_filter(FinanceReports::REPORTS, fn (string $key) => $finance || ! in_array($key, ['realisasi', 'biaya'], true), ARRAY_FILTER_USE_KEY);
    }

    public static function allows(SimAbility $ability): bool
    {
        return app(SimGate::class)->allows($ability);
    }
}
