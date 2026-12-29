<?php

namespace App\Simulation\Finance;

/**
 * Gaji & tunjangan dari daftar gaji yang disetujui (DG-) untuk satu pusat biaya pada satu bulan (Tahap 3,
 * rancangan 20 bagian E). Tanpa lembur, karena lembur sudah ditarik dari rekap RLB-.
 */
final readonly class PayrollCost
{
    /**
     * @param  list<string>  $numbers  nomor daftar gaji
     */
    public function __construct(
        public float $amount,
        public array $numbers,
        public int $employees,
    ) {}

    public function isEmpty(): bool
    {
        return $this->amount <= 0;
    }
}
