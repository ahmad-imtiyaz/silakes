<?php

namespace App\Simulation\Finance;

use App\Enums\PaymentMethod;
use App\Models\Simulation\SimClaim;
use App\Models\Simulation\SimPayment;
use App\Models\Simulation\SimPayroll;
use App\Models\Simulation\SimSupplierPayment;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Laporan kas satu periode: kas masuk dari kasir (tunai & non-tunai, bersih setelah koreksi),
 * jaminan penjamin (bukan kas, menjadi piutang penjamin), kas keluar ke pemasok (BKK-), dan sejak Tahap 3
 * penerimaan klaim penjamin (BKM-), pembayaran gaji, serta setoran potongan gaji (BKK-).
 */
class CashFlowSummary
{
    /**
     * @return array{cash: float, non_cash: float, guarantor: float, cash_in: float, claim_in: float, supplier_out: float, payroll_out: float, deduction_out: float, net: float, receipts: int, supplier_payments: list<string>, claim_receipts: list<string>, payroll_payments: list<string>}
     */
    public function for(CarbonInterface $start, CarbonInterface $end): array
    {
        $from = CarbonImmutable::instance($start)->startOfDay();
        $to = CarbonImmutable::instance($end)->endOfDay();

        $payments = SimPayment::query()->whereBetween('paid_at', [$from, $to])->get(['amount', 'method']);
        $sum = fn (PaymentMethod $method): float => round((float) $payments->filter(fn (SimPayment $p) => $p->method === $method)->sum(fn (SimPayment $p) => (float) $p->amount), 2);

        $supplier = SimSupplierPayment::query()->whereBetween('paid_at', [$from, $to])->orderBy('paid_at')->get(['payment_number', 'amount']);
        $claims = SimClaim::query()->whereNotNull('receipt_number')
            ->whereDate('paid_on', '>=', $from->toDateString())->whereDate('paid_on', '<=', $to->toDateString())
            ->orderBy('paid_on')->get(['receipt_number', 'approved_amount']);
        $payrolls = SimPayroll::query()->whereNotNull('payment_number')->whereBetween('paid_at', [$from, $to])->orderBy('paid_at')->get(['payment_number', 'total_net']);
        $remittances = SimPayroll::query()->whereNotNull('remittance_number')->whereBetween('remitted_at', [$from, $to])->orderBy('remitted_at')
            ->get(['remittance_number', 'total_contribution', 'total_tax']);
        $claimIn = round((float) $claims->sum(fn (SimClaim $claim) => (float) $claim->approved_amount), 2);
        $payrollOut = round((float) $payrolls->sum(fn (SimPayroll $payroll) => (float) $payroll->total_net), 2);
        $deductionOut = round((float) $remittances->sum(fn (SimPayroll $payroll) => $payroll->deductions()), 2);

        $cash = $sum(PaymentMethod::Cash);
        $nonCash = $sum(PaymentMethod::NonCash);
        $out = round((float) $supplier->sum(fn (SimSupplierPayment $p) => (float) $p->amount), 2);

        return [
            'cash' => $cash,
            'non_cash' => $nonCash,
            'guarantor' => $sum(PaymentMethod::Guarantor),
            'cash_in' => round($cash + $nonCash, 2),
            'claim_in' => $claimIn,
            'supplier_out' => $out,
            'payroll_out' => $payrollOut,
            'deduction_out' => $deductionOut,
            'net' => round($cash + $nonCash + $claimIn - $out - $payrollOut - $deductionOut, 2),
            'receipts' => $payments->where('amount', '>', 0)->count(),
            'supplier_payments' => array_values($supplier->pluck('payment_number')->map(fn ($number) => (string) $number)->all()),
            'claim_receipts' => array_values($claims->pluck('receipt_number')->map(fn ($number) => (string) $number)->all()),
            'payroll_payments' => array_values([...$payrolls->pluck('payment_number')->all(), ...$remittances->pluck('remittance_number')->all()]),
        ];
    }
}
