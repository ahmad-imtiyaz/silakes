<?php

namespace App\Simulation\Finance;

/**
 * Nilai pemakaian barang di lokasi milik satu pusat biaya pada satu periode (aliran U-05C → U-05B).
 */
final class StockUsageCost
{
    /**
     * @param  list<string>  $numbers  nomor transaksi pemakaian (PKI-) yang dijumlahkan
     * @param  list<string>  $locations  nama lokasi stok milik pusat biaya
     */
    public function __construct(
        public readonly float $amount,
        public readonly array $numbers,
        public readonly array $locations,
    ) {}

    public function count(): int
    {
        return count($this->numbers);
    }
}
