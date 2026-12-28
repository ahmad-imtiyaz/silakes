<?php

namespace App\Simulation\Finance;

/**
 * Hasil hitung lembar biaya: biaya per layanan = (biaya langsung + alokasi biaya bersama) ÷ volume,
 * dibandingkan dengan tarif umum yang berlaku (selisih = tarif − biaya per layanan).
 */
final class CostSheetResult
{
    public function __construct(
        public readonly float $direct,
        public readonly float $sharedPool,
        public readonly float $allocated,
        public readonly ?int $volume,
        public readonly ?float $tariff,
    ) {}

    public function total(): float
    {
        return round($this->direct + $this->allocated, 2);
    }

    public function unitCost(): ?float
    {
        return $this->volume !== null && $this->volume > 0 ? round($this->total() / $this->volume, 2) : null;
    }

    /** Tarif − biaya per layanan: negatif berarti tarif belum menutup biaya. */
    public function difference(): ?float
    {
        $unit = $this->unitCost();

        return $unit !== null && $this->tariff !== null ? round($this->tariff - $unit, 2) : null;
    }

    /** Selisih dalam persen terhadap tarif. */
    public function differencePercent(): ?float
    {
        $difference = $this->difference();

        return $difference !== null && $this->tariff !== null && $this->tariff > 0 ? round($difference / $this->tariff * 100, 1) : null;
    }
}
