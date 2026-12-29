<?php

namespace App\Simulation\Hr;

use App\Enums\TrainingResult;
use App\Enums\TrainingStatus;
use App\Models\Simulation\SimTrainingParticipant;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Jam pelatihan pegawai = jumlah jam pelajaran (JPL) kegiatan pelatihan yang ia lulus dan selesai dalam
 * periode (menurut tanggal selesai kegiatan), termasuk riwayat pelatihan paket. Target latihan dari paket
 * (20 jam per pegawai per tahun) dihitung prorata untuk periode yang lebih pendek.
 */
class TrainingHours
{
    /**
     * @return array<int, float> id pegawai => jam pelatihan
     */
    public function byEmployee(CarbonInterface $from, CarbonInterface $to): array
    {
        return SimTrainingParticipant::query()
            ->where('result', TrainingResult::Passed->value)
            ->whereHas('training', fn ($q) => $q->where('status', TrainingStatus::Completed->value)
                ->whereDate('ends_on', '>=', $from->format('Y-m-d'))
                ->whereDate('ends_on', '<=', $to->format('Y-m-d')))
            ->with('training:id,hours')
            ->get()
            ->groupBy('sim_employee_id')
            ->map(fn ($rows) => round((float) $rows->sum(fn (SimTrainingParticipant $p) => $p->training->hours), 1))
            ->all();
    }

    /** Jam pelatihan 12 bulan terakhir (sampai hari ini). */
    public function lastTwelveMonths(?CarbonInterface $today = null): array
    {
        $today = CarbonImmutable::instance($today ?? now())->startOfDay();

        return $this->byEmployee($today->subYear()->addDay(), $today);
    }

    /** Target prorata = target tahunan × hari periode ÷ 365, dibulatkan ke 0,5 jam. */
    public static function proratedTarget(float $annualTarget, CarbonInterface $from, CarbonInterface $to): float
    {
        $days = (int) CarbonImmutable::instance($from)->startOfDay()->diffInDays(CarbonImmutable::instance($to)->startOfDay()) + 1;

        return round($annualTarget * $days / 365 * 2) / 2;
    }
}
