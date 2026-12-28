<?php

namespace App\Simulation\Puskesmas;

use App\Models\Simulation\SimProgramIndicator;
use Carbon\CarbonImmutable;

/**
 * Hasil hitung cakupan satu indikator untuk satu bulan: baris per desa + gabungan.
 */
final readonly class CoverageResult
{
    /**
     * @param  list<CoverageRow>  $rows  per desa, urut kode desa
     */
    public function __construct(
        public SimProgramIndicator $indicator,
        public CarbonImmutable $monthStart,
        public array $rows,
        public CoverageRow $total,
        public int $unidentifiedVisits,
    ) {}

    public function row(string $regionCode): ?CoverageRow
    {
        foreach ($this->rows as $row) {
            if ($row->region?->code === $regionCode) {
                return $row;
            }
        }

        return null;
    }

    /**
     * Desa yang belum mencapai target (bahan tindak lanjut).
     *
     * @return list<CoverageRow>
     */
    public function belowTarget(): array
    {
        return array_values(array_filter($this->rows, fn (CoverageRow $row) => $row->reached() === false));
    }

    /**
     * Desa yang penyebutnya kosong atau nol (V-1).
     *
     * @return list<CoverageRow>
     */
    public function missingDenominators(): array
    {
        return array_values(array_filter($this->rows, fn (CoverageRow $row) => $row->missingDenominator()));
    }
}
