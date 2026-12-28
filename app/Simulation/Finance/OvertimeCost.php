<?php

namespace App\Simulation\Finance;

/**
 * Lembur disetujui yang sudah diteruskan Bagian SDM untuk satu pusat biaya pada satu bulan
 * (aliran U-05A → U-05B), dijumlah dari rekap RLB- yang dibekukan.
 */
final readonly class OvertimeCost
{
    /**
     * @param  list<string>  $numbers  nomor rekap lembur (RLB-) yang dijumlahkan
     */
    public function __construct(
        public float $amount,
        public float $hours,
        public array $numbers,
        public int $requests,
    ) {}

    public function isEmpty(): bool
    {
        return $this->amount <= 0;
    }
}
