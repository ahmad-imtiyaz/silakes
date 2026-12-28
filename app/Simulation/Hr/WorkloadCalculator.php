<?php

namespace App\Simulation\Hr;

use App\Enums\WorkloadActivityKind;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimWorkloadActivity;
use App\Models\Simulation\SimWorkloadAnalysis;

/**
 * Menghitung kebutuhan tenaga dengan pola ABK Kes (dokumen Bu Arum U-05A: "Masukkan kegiatan, volume,
 * norma waktu, waktu kerja efektif, dan unsur penunjang ... Tampilkan asumsi, kebutuhan, tenaga
 * tersedia, serta selisih"). Semua angka asumsi berasal dari lembar, bukan ditanam di kode.
 *
 * Contoh kasus latihan: 220 hari × 6 jam = 79.200 menit; beban pokok 316.800 menit = 4,00 orang;
 * penunjang 15.840 menit → FTP 20%, STP 1,25 → kebutuhan 5,00 = 5 orang.
 */
class WorkloadCalculator
{
    /**
     * @param  array{working_days: int, annual_leave_days: int, holiday_days: int, training_days: int, other_absence_days: int, effective_hours_per_day: float}  $assumptions
     * @param  iterable<array{kind: WorkloadActivityKind|string, name: string, volume: float|int|string, minutes_per_unit: float|int|string, output_unit?: ?string}>  $activities
     */
    public function calculate(array $assumptions, iterable $activities): WorkloadResult
    {
        $availableDays = (int) $assumptions['working_days']
            - ((int) $assumptions['annual_leave_days'] + (int) $assumptions['holiday_days'] + (int) $assumptions['training_days'] + (int) $assumptions['other_absence_days']);
        $hours = (float) $assumptions['effective_hours_per_day'];

        if ($availableDays <= 0) {
            throw new BusinessRuleException('Hari kerja tersedia harus lebih dari nol: kurangi cuti, libur, pelatihan, atau ketidakhadiran.');
        }

        if ($hours <= 0 || $hours > 24) {
            throw new BusinessRuleException('Jam kerja efektif per hari harus di antara 0 dan 24 jam.');
        }

        $availableMinutes = $availableDays * $hours * 60;
        $main = [];
        $support = [];

        foreach ($activities as $activity) {
            $kind = $activity['kind'] instanceof WorkloadActivityKind ? $activity['kind'] : WorkloadActivityKind::from((string) $activity['kind']);
            $volume = (float) $activity['volume'];
            $norm = (float) $activity['minutes_per_unit'];

            if ($volume <= 0 || $norm <= 0) {
                throw new BusinessRuleException("Kegiatan \"{$activity['name']}\": volume dan norma waktu harus lebih dari nol.");
            }

            $minutes = $volume * $norm;
            $isMain = $kind === WorkloadActivityKind::Main;
            $standard = $isMain ? $availableMinutes / $norm : null;

            $result = new WorkloadActivityResult($kind, (string) $activity['name'], $activity['output_unit'] ?? null, $volume, $norm, $minutes,
                $standard, $isMain ? $volume / $standard : null);

            if ($isMain) {
                $main[] = $result;
            } else {
                $support[] = $result;
            }
        }

        if ($main === []) {
            throw new BusinessRuleException('Masukkan paling sedikit satu kegiatan pokok.');
        }

        $mainMinutes = array_sum(array_map(fn (WorkloadActivityResult $row) => $row->minutes, $main));
        $supportMinutes = array_sum(array_map(fn (WorkloadActivityResult $row) => $row->minutes, $support));
        $mainNeed = $mainMinutes / $availableMinutes;
        $factor = $supportMinutes / $availableMinutes;

        if ($factor >= 1) {
            throw new BusinessRuleException('Waktu tugas penunjang menghabiskan seluruh waktu kerja tersedia (FTP ≥ 100%). Periksa frekuensi dan waktunya.');
        }

        $standard = 1 / (1 - $factor);
        $required = round($mainNeed * $standard, 2);

        return new WorkloadResult($availableDays, $availableMinutes, $main, $support, $mainMinutes, $mainNeed, $supportMinutes,
            $factor, $standard, $required, (int) round($required));
    }

    public function forAnalysis(SimWorkloadAnalysis $analysis): WorkloadResult
    {
        return $this->calculate($analysis->assumptions(), $analysis->activities->map(fn (SimWorkloadActivity $activity) => [
            'kind' => $activity->kind,
            'name' => $activity->name,
            'volume' => $activity->volume,
            'minutes_per_unit' => $activity->minutes_per_unit,
            'output_unit' => $activity->output_unit,
        ])->all());
    }
}
