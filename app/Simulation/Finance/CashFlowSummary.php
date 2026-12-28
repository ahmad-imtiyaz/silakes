<?php

namespace App\Simulation\Finance;

use App\Enums\PaymentMethod;
use App\Models\Simulation\SimPayment;
use App\Models\Simulation\SimSupplierPayment;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Laporan kas satu periode: kas masuk dari kasir (tunai & non-tunai, bersih setelah koreksi),
 * jaminan penjamin (bukan kas, menjadi piutang penjamin), dan kas keluar ke pemasok (BKK-).
 */
class CashFlowSummary
{
    /**
     * @return array{cash: float, non_cash: float, guarantor: float, cash_in: float, supplier_out: float, net: float, receipts: int, supplier_payments: list<string>}
     */
    public function for(CarbonInterface $start, CarbonInterface $end): array
    {
        $from = CarbonImmutable::instance($start)->startOfDay();
        $to = CarbonImmutable::instance($end)->endOfDay();

        $payments = SimPayment::query()->whereBetween('paid_at', [$from, $to])->get(['amount', 'method']);
        $sum = fn (PaymentMethod $method): float => round((float) $payments->filter(fn (SimPayment $p) => $p->method === $method)->sum(fn (SimPayment $p) => (float) $p->amount), 2);

        $supplier = SimSupplierPayment::query()->whereBetween('paid_at', [$from, $to])->orderBy('paid_at')->get(['payment_number', 'amount']);
        $cash = $sum(PaymentMethod::Cash);
        $nonCash = $sum(PaymentMethod::NonCash);
        $out = round((float) $supplier->sum(fn (SimSupplierPayment $p) => (float) $p->amount), 2);

        return [
            'cash' => $cash,
            'non_cash' => $nonCash,
            'guarantor' => $sum(PaymentMethod::Guarantor),
            'cash_in' => round($cash + $nonCash, 2),
            'supplier_out' => $out,
            'net' => round($cash + $nonCash - $out, 2),
            'receipts' => $payments->where('amount', '>', 0)->count(),
            'supplier_payments' => array_values($supplier->pluck('payment_number')->map(fn ($number) => (string) $number)->all()),
        ];
    }
}
