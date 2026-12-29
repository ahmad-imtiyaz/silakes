<?php

namespace App\Simulation\Finance;

use App\Enums\BillStatus;
use App\Enums\ClaimResult;
use App\Enums\PaymentMethod;
use App\Models\Simulation\SimBill;
use App\Models\Simulation\SimClaimItem;
use App\Models\Simulation\SimPayment;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Daftar piutang simulasi (keluaran "Rincian tagihan dan piutang simulasi"):
 * piutang pasien = sisa tagihan final (total − dibayar) bila > 0; piutang penjamin = jumlah
 * pembayaran "dijamin penjamin" (setelah koreksinya) dikurangi bagian penjamin kunjungan layak yang klaimnya
 * sudah dibayar (Tahap 3, rancangan 20 bagian F). Umur dihitung dari tanggal tagihan final: 0–30, 31–60, > 60 hari.
 */
class ReceivablesReport
{
    public const BUCKETS = ['0_30' => '0–30 hari', '31_60' => '31–60 hari', 'over_60' => '> 60 hari'];

    public static function bucketFor(int $days): string
    {
        return match (true) {
            $days <= 30 => '0_30',
            $days <= 60 => '31_60',
            default => 'over_60',
        };
    }

    /**
     * @return list<ReceivableRow>
     */
    public function rows(?CarbonInterface $asOf = null): array
    {
        $date = CarbonImmutable::instance($asOf ?? now())->endOfDay();

        $bills = SimBill::query()
            ->with(['visit.patient', 'payer', 'payments'])
            ->whereIn('status', [BillStatus::Final->value, BillStatus::PartiallyPaid->value, BillStatus::Paid->value])
            ->where('finalized_at', '<=', $date)
            ->orderBy('finalized_at')
            ->orderBy('id')
            ->get();

        $claimed = $this->claimedShares($bills->pluck('id')->all(), $date);

        $rows = [];
        foreach ($bills as $bill) {
            $guarantor = round((float) $bill->payments
                ->filter(fn (SimPayment $p) => $p->method === PaymentMethod::Guarantor && $p->paid_at->lessThanOrEqualTo($date))
                ->sum(fn (SimPayment $p) => (float) $p->amount) - ($claimed[$bill->id] ?? 0.0), 2);
            $patient = max(0.0, $bill->balance());

            if ($patient <= 0 && $guarantor <= 0) {
                continue;
            }

            $age = (int) $bill->finalized_at?->copy()->startOfDay()->diffInDays($date->startOfDay());
            $rows[] = new ReceivableRow($bill, max(0, $age), $patient, max(0.0, $guarantor));
        }

        return $rows;
    }

    /**
     * Bagian penjamin kunjungan layak yang klaimnya sudah dibayar sampai tanggal itu, per tagihan.
     *
     * @param  list<int>  $billIds
     * @return array<int, float>
     */
    private function claimedShares(array $billIds, CarbonImmutable $date): array
    {
        if ($billIds === []) {
            return [];
        }

        return SimClaimItem::query()
            ->whereIn('sim_bill_id', $billIds)
            ->where('result', ClaimResult::Eligible->value)
            ->whereHas('claim', fn ($query) => $query->whereNotNull('receipt_number')->whereDate('paid_on', '<=', $date->toDateString()))
            ->get(['sim_bill_id', 'guarantor_amount'])
            ->groupBy('sim_bill_id')
            ->map(fn ($items) => round((float) $items->sum(fn (SimClaimItem $item) => (float) $item->guarantor_amount), 2))
            ->all();
    }

    /**
     * Jumlah piutang per umur untuk pasien dan penjamin.
     *
     * @param  list<ReceivableRow>  $rows
     * @return array{patient: array<string, float>, guarantor: array<string, float>, patient_total: float, guarantor_total: float}
     */
    public static function totals(array $rows): array
    {
        $patient = array_fill_keys(array_keys(self::BUCKETS), 0.0);
        $guarantor = $patient;

        foreach ($rows as $row) {
            $patient[$row->bucket()] = round($patient[$row->bucket()] + $row->patient, 2);
            $guarantor[$row->bucket()] = round($guarantor[$row->bucket()] + $row->guarantor, 2);
        }

        return [
            'patient' => $patient,
            'guarantor' => $guarantor,
            'patient_total' => round(array_sum($patient), 2),
            'guarantor_total' => round(array_sum($guarantor), 2),
        ];
    }
}
