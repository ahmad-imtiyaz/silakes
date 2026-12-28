<?php

namespace App\Simulation\Finance;

use App\Models\Simulation\SimAccount;
use App\Models\Simulation\SimCostCenter;

/**
 * Satu baris ringkasan anggaran: pusat biaya × akun belanja dalam satu tahun anggaran.
 */
final readonly class BudgetRow
{
    /**
     * @param  list<string>  $budgetNumbers  usulan disetujui yang membentuk pagu (ANG-)
     * @param  list<string>  $orderNumbers  pesanan yang masih menjadi komitmen (PO-)
     * @param  list<string>  $paymentNumbers  bukti kas keluar yang menjadi realisasi (BKK-)
     */
    public function __construct(
        public ?SimCostCenter $costCenter,
        public ?SimAccount $account,
        public float $ceiling,
        public float $commitment,
        public float $realization,
        public array $budgetNumbers,
        public array $orderNumbers,
        public array $paymentNumbers,
    ) {}

    /** Sisa anggaran = pagu − komitmen − realisasi. */
    public function remaining(): float
    {
        return round($this->ceiling - $this->commitment - $this->realization, 2);
    }

    /** Pemakaian (komitmen + realisasi) melebihi pagu: hanya peringatan. */
    public function isOverCeiling(): bool
    {
        return $this->remaining() < 0;
    }

    /** Persen terpakai (komitmen + realisasi) dari pagu; null bila tanpa pagu. */
    public function usedPercent(): ?float
    {
        return $this->ceiling > 0 ? round(($this->commitment + $this->realization) / $this->ceiling * 100, 1) : null;
    }
}
