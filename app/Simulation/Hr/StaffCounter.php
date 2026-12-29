<?php

namespace App\Simulation\Hr;

use App\Models\Simulation\SimEmployee;

/**
 * Tenaga tersedia untuk analisis beban kerja: pegawai AKTIF dengan profesi itu di unit itu yang sudah
 * mulai bekerja (bukti praktik: "bandingkan kebutuhan tenaga dengan pegawai aktif"; pegawai baru hasil
 * rekrutmen U-05A pengembangan dihitung mulai tanggal mulai kerjanya).
 */
class StaffCounter
{
    public function available(int $serviceUnitId, string $profession): int
    {
        return SimEmployee::query()
            ->where('sim_service_unit_id', $serviceUnitId)
            ->where('profession', $profession)
            ->where('is_active', true)
            ->whereDate('started_on', '<=', now()->toDateString())
            ->count();
    }
}
