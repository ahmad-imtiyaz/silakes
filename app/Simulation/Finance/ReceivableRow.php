<?php

namespace App\Simulation\Finance;

use App\Models\Simulation\SimBill;

/**
 * Piutang satu tagihan final: sisa yang masih harus dibayar pasien dan jaminan penjamin
 * (pembayaran "dijamin penjamin" yang uangnya belum diterima rumah sakit), dengan umur piutang.
 */
final class ReceivableRow
{
    public function __construct(
        public readonly SimBill $bill,
        public readonly int $ageDays,
        public readonly float $patient,
        public readonly float $guarantor,
    ) {}

    public function bucket(): string
    {
        return ReceivablesReport::bucketFor($this->ageDays);
    }

    public function total(): float
    {
        return round($this->patient + $this->guarantor, 2);
    }
}
