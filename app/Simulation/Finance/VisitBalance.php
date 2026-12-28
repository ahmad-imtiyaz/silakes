<?php

namespace App\Simulation\Finance;

/**
 * Saldo satu kunjungan di rekonsiliasi: total tagihan, sudah dibayar, sisa (bukti praktik
 * "Cocokkan tagihan, pembayaran, dan saldo kunjungan").
 */
final class VisitBalance
{
    public function __construct(
        public readonly string $visitNumber,
        public readonly string $billNumber,
        public readonly string $rmNumber,
        public readonly string $patient,
        public readonly string $payer,
        public readonly string $status,
        public readonly float $total,
        public readonly float $paid,
    ) {}

    public function balance(): float
    {
        return round($this->total - $this->paid, 2);
    }

    /**
     * @return array{visit_number: string, bill_number: string, rm_number: string, patient: string, payer: string, status: string, total: float, paid: float, balance: float}
     */
    public function toArray(): array
    {
        return [
            'visit_number' => $this->visitNumber, 'bill_number' => $this->billNumber, 'rm_number' => $this->rmNumber,
            'patient' => $this->patient, 'payer' => $this->payer, 'status' => $this->status,
            'total' => $this->total, 'paid' => $this->paid, 'balance' => $this->balance(),
        ];
    }
}
