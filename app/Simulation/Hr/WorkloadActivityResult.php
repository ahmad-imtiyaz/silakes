<?php

namespace App\Simulation\Hr;

use App\Enums\WorkloadActivityKind;

/**
 * Hasil hitung satu baris lembar ABK. Untuk kegiatan pokok: beban = volume × norma waktu,
 * SBK = WKT ÷ norma waktu, kebutuhan = volume ÷ SBK. Untuk tugas penunjang hanya waktu setahun.
 */
final readonly class WorkloadActivityResult
{
    public function __construct(
        public WorkloadActivityKind $kind,
        public string $name,
        public ?string $outputUnit,
        public float $volume,
        public float $minutesPerUnit,
        public float $minutes,
        public ?float $standardWorkload,
        public ?float $need,
    ) {}
}
