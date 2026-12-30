<?php

namespace App\Simulation\Quality;

use App\Enums\MeasurementOutcome;
use App\Enums\TargetOperator;

/**
 * Hitung capaian indikator mutu (lembar Cara Pakai master Bu Arum):
 * capaian = A ÷ B × faktor (100 untuk %, 25 untuk indeks); dibandingkan dengan target menurut operator
 * (≥ minimal, ≤ batas atas). Penyebut nol: data lengkap = Tidak Berlaku, data belum lengkap = Belum Ada
 * Data. Keduanya tidak dihitung sebagai 0%.
 */
final readonly class Achievement
{
    public function __construct(
        public ?float $result,
        public MeasurementOutcome $outcome,
    ) {}

    public static function compute(?float $numerator, ?float $denominator, bool $dataComplete, TargetOperator $operator, float $target, int $factor): self
    {
        if ($denominator === null || $numerator === null) {
            return new self(null, MeasurementOutcome::NoData);
        }

        if ($denominator <= 0) {
            return new self(null, $dataComplete ? MeasurementOutcome::NotApplicable : MeasurementOutcome::NoData);
        }

        $result = $numerator / $denominator * $factor;

        return new self($result, $operator->meets($result, $target) ? MeasurementOutcome::Achieved : MeasurementOutcome::NotAchieved);
    }

    /** Capaian untuk tampilan: dua desimal, koma desimal Indonesia. */
    public static function format(?float $result, string $unitLabel = '%'): string
    {
        if ($result === null) {
            return '–';
        }

        $text = number_format(round($result, 2), 2, ',', '.');

        return $unitLabel === '%' ? $text.'%' : $text;
    }
}
