<?php

namespace App\Simulation\Puskesmas;

use App\Models\Simulation\SimRegion;

/**
 * Cakupan satu desa (atau gabungan bila $region null) untuk satu indikator dan satu bulan.
 * Pembilang = orang berbeda yang dilayani; kunjungan = jumlah kehadiran yang dilayani (bisa lebih besar).
 */
final readonly class CoverageRow
{
    public function __construct(
        public ?SimRegion $region,
        public int $numerator,
        public ?int $denominator,
        public int $visits,
        public float $targetPercent,
    ) {}

    public function isTotal(): bool
    {
        return $this->region === null;
    }

    /** Penyebut kosong atau nol (pemeriksaan V-1): cakupan tidak bisa dihitung. */
    public function missingDenominator(): bool
    {
        return $this->denominator === null || $this->denominator === 0;
    }

    /** Pembilang melebihi penyebut (pemeriksaan V-2). */
    public function exceedsDenominator(): bool
    {
        return ! $this->missingDenominator() && $this->numerator > $this->denominator;
    }

    /** Cakupan dalam persen, satu desimal; null bila penyebut kosong/nol. */
    public function coverage(): ?float
    {
        if ($this->missingDenominator()) {
            return null;
        }

        return round($this->numerator / $this->denominator * 100, 1);
    }

    /** Tercapai bila cakupan (yang ditampilkan, satu desimal) ≥ target. */
    public function reached(): ?bool
    {
        $coverage = $this->coverage();

        return $coverage === null ? null : $coverage >= $this->targetPercent;
    }

    /** Selisih cakupan terhadap target dalam poin persen (negatif = di bawah target). */
    public function gap(): ?float
    {
        $coverage = $this->coverage();

        return $coverage === null ? null : round($coverage - $this->targetPercent, 1);
    }
}
