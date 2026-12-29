<?php

namespace App\Simulation\Finance;

/**
 * Penyusutan aset yang sudah ditetapkan (PSY-) untuk satu pusat biaya pada satu bulan
 * (aliran U-05C → U-05B, Tahap 3), dijumlah dari baris penetapan yang dibekukan.
 */
final readonly class DepreciationCost
{
    /**
     * @param  list<string>  $assets  nomor aset yang dijumlahkan
     */
    public function __construct(
        public float $amount,
        public ?string $runNumber,
        public array $assets,
    ) {}

    public function isEmpty(): bool
    {
        return $this->amount <= 0;
    }
}
