<?php

namespace App\Simulation\Hr;

use App\Enums\SimAbility;
use App\Simulation\SimGate;

/**
 * Siapa yang boleh membuka halaman SDM U-05A (rancangan 13, *Peran dan hak akses*):
 * Data Pegawai & Organisasi serta Dokumen & Kompetensi untuk Bagian SDM dan Kepala Unit;
 * Analisis Jabatan dan Analisis Beban Kerja juga untuk Pimpinan; Jadwal & Shift serta Kehadiran, Cuti & Lembur
 * untuk Bagian SDM, Kepala Unit, dan Pegawai; Dasbor Ketenagaan untuk Bagian SDM, Kepala Unit, dan Pimpinan.
 * Dosen pengampu membaca semuanya.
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

    /** Jadwal & Shift. */
    public static function canOpenSchedule(): bool
    {
        return app(SimGate::class)->canView(SimAbility::ViewSchedule);
    }

    /** Kehadiran, Cuti & Lembur. */
    public static function canOpenAttendance(): bool
    {
        return app(SimGate::class)->canView(SimAbility::ViewAttendance);
    }

    /** Dasbor Ketenagaan & laporan SDM per periode. */
    public static function canOpenDashboard(): bool
    {
        return app(SimGate::class)->canView(SimAbility::ViewHrDashboard);
    }

    /** Rekrutmen (Bagian SDM, Kepala Unit, Pimpinan). */
    public static function canOpenRecruitment(): bool
    {
        return app(SimGate::class)->canView(SimAbility::ViewHrPlanning);
    }

    /**
     * Orientasi dan Pelatihan: Bagian SDM, Kepala Unit, Pimpinan, dan Pegawai (membaca orientasi & pelatihan
     * pegawai fiktif yang diperankannya; rancangan 19, *Peran dan hak akses*).
     */
    public static function canOpenDevelopment(): bool
    {
        $gate = app(SimGate::class);

        return $gate->canView(SimAbility::ViewHrPlanning) || $gate->canView(SimAbility::ViewSchedule);
    }

    public static function allows(SimAbility $ability): bool
    {
        return app(SimGate::class)->allows($ability);
    }
}
