<?php

namespace App\Simulation\Hr;

/**
 * Hasil lembar analisis beban kerja pola ABK Kes (✅ Keputusan 1 rancangan 13):
 * WKT = hari kerja tersedia × jam efektif × 60; kebutuhan = Σ (volume ÷ SBK) × STP,
 * STP = 1 ÷ (1 − FTP), FTP = Σ waktu penunjang ÷ WKT.
 */
final readonly class WorkloadResult
{
    /**
     * @param  list<WorkloadActivityResult>  $main
     * @param  list<WorkloadActivityResult>  $support
     */
    public function __construct(
        public int $availableDays,
        public float $availableMinutes,
        public array $main,
        public array $support,
        public float $mainMinutes,
        public float $mainNeed,
        public float $supportMinutes,
        public float $supportFactor,
        public float $supportStandard,
        public float $required,
        public int $requiredRounded,
    ) {}

    /** Waktu kerja tersedia dalam jam setahun. */
    public function availableHours(): float
    {
        return $this->availableMinutes / 60;
    }

    /** Selisih = tenaga tersedia − kebutuhan dibulatkan (negatif = kekurangan). */
    public function gap(int $available): int
    {
        return $available - $this->requiredRounded;
    }

    /** Usulan tenaga sesuai hitungan: + tambah, − kurangi. */
    public function suggestedChange(int $available): int
    {
        return $this->requiredRounded - $available;
    }
}
