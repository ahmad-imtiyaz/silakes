<?php

namespace App\Simulation\Billing;

use App\Enums\PaymentMethod;
use App\Models\Simulation\SimPayment;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;

/**
 * Rekap kas harian: semua kuitansi pada satu tanggal, dikelompokkan per cara bayar.
 * Dipakai halaman Rekap Kas dan versi cetaknya agar angkanya selalu sama.
 */
class CashReport
{
    /**
     * @return array{date: CarbonInterface, payments: Collection<int, SimPayment>, methods: array<string, array{label: string, count: int, total: float}>, gross: float, corrections: float, net: float}
     */
    public function for(CarbonInterface $date): array
    {
        $payments = SimPayment::query()
            ->with(['bill.visit.patient', 'bill.payer', 'receiver', 'correctedPayment'])
            ->whereBetween('paid_at', [$date->copy()->startOfDay(), $date->copy()->endOfDay()])
            ->orderBy('paid_at')
            ->orderBy('id')
            ->get();

        $methods = [];

        foreach (PaymentMethod::cases() as $method) {
            $rows = $payments->filter(fn (SimPayment $payment) => $payment->method === $method);
            $methods[$method->value] = [
                'label' => $method->label(),
                'count' => $rows->where('amount', '>', 0)->count(),
                'total' => round($rows->sum(fn (SimPayment $payment) => (float) $payment->amount), 2),
            ];
        }

        $gross = round($payments->filter(fn (SimPayment $p) => (float) $p->amount > 0)->sum(fn (SimPayment $p) => (float) $p->amount), 2);
        $corrections = round($payments->filter(fn (SimPayment $p) => (float) $p->amount < 0)->sum(fn (SimPayment $p) => (float) $p->amount), 2);

        return [
            'date' => $date,
            'payments' => $payments,
            'methods' => $methods,
            'gross' => $gross,
            'corrections' => $corrections,
            'net' => round($gross + $corrections, 2),
        ];
    }
}
