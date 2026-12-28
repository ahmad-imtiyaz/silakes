<?php

namespace App\Simulation\Hr;

use App\Enums\SimAbility;
use App\Simulation\SimGate;

/**
 * Siapa yang boleh membuka halaman SDM U-05A (rancangan 13, *Peran dan hak akses*):
 * Data Pegawai & Organisasi serta Dokumen & Kompetensi untuk Bagian SDM dan Kepala Unit;
 * Analisis Jabatan dan Analisis Beban Kerja juga untuk Pimpinan. Dosen pengampu membaca semuanya.
 */
final class HrAccess
{
    /** Data Pegawai & Organisasi, Dokumen & Kompetensi. */
    public static function canOpen(): bool
    {
        return app(SimGate::class)->canView(SimAbility::ViewHr);
    }

    /** Analisis Jabatan dan Analisis Beban Kerja (termasuk Pimpinan). */
    public static function canOpenPlanning(): bool
    {
        return app(SimGate::class)->canView(SimAbility::ViewHrPlanning);
    }

    public static function allows(SimAbility $ability): bool
    {
        return app(SimGate::class)->allows($ability);
    }
}
