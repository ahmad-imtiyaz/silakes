<?php

namespace App\Simulation\Logistics;

use App\Enums\PurchaseOrderStatus;
use App\Enums\SupplierRating;
use App\Models\Simulation\SimGoodsReceipt;
use App\Models\Simulation\SimPurchaseOrder;
use App\Models\Simulation\SimSupplier;
use App\Models\Simulation\SimSupplierInvoiceLine;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Evaluasi pemasok U-05C dihitung dari transaksi (Tahap 3, rancangan 18, keputusan 2 user 29 Des 2026):
 *
 *  - E-1 Ketepatan waktu  = bukti penerimaan yang datang ≤ tanggal janji pesanannya ÷ semua bukti penerimaan;
 *  - E-2 Ketepatan jumlah = Σ jumlah datang (paling banyak sebesar dipesan per baris) ÷ Σ jumlah dipesan,
 *                           untuk pesanan yang tanggal janjinya dalam periode dan sudah selesai, ditutup,
 *                           atau tanggal janjinya sudah lewat;
 *  - E-3 Mutu barang      = Σ jumlah lolos ÷ Σ jumlah datang;
 *  - E-4 Kesesuaian harga = baris tagihan pemasok (U-05B) yang harganya sama dengan harga pesanan (C-1)
 *                           ÷ semua baris tagihan pemasok itu.
 *
 * Nilai = Σ (persentase × bobot) ÷ Σ bobot kriteria yang punya data (kriteria tanpa data tidak dihitung).
 */
class SupplierEvaluator
{
    public const LABELS = [
        'E-1' => 'Ketepatan waktu',
        'E-2' => 'Ketepatan jumlah',
        'E-3' => 'Mutu barang',
        'E-4' => 'Kesesuaian harga tagihan',
    ];

    public function evaluate(SimSupplier $supplier, CarbonInterface $start, CarbonInterface $end, SupplierEvaluationSettings $settings, ?CarbonInterface $asOf = null): SupplierEvaluationResult
    {
        $start = CarbonImmutable::instance($start)->startOfDay();
        $end = CarbonImmutable::instance($end)->endOfDay();
        $asOf = CarbonImmutable::instance($asOf ?? now());

        $receipts = SimGoodsReceipt::query()
            ->with(['order', 'lines.item'])
            ->whereHas('order', fn ($q) => $q->where('sim_supplier_id', $supplier->id))
            ->whereBetween('received_at', [$start, $end])
            ->orderBy('received_at')
            ->orderBy('id')
            ->get();

        $criteria = [
            $this->timeliness($receipts->all()),
            $this->completeness($supplier, $start, $end, $asOf),
            $this->quality($receipts->all()),
            $this->pricing($supplier, $start, $end),
        ];

        $weightSum = 0;
        $weighted = 0.0;
        foreach ($criteria as $i => $criterion) {
            $weight = $settings->weights[$criterion['key']] ?? 0;
            $included = $criterion['denominator'] > 0 && $weight > 0;
            $criteria[$i]['weight'] = $weight;
            $criteria[$i]['included'] = $included;

            if ($included) {
                $weightSum += $weight;
                $weighted += $criterion['numerator'] / $criterion['denominator'] * 100 * $weight;
            }
        }

        $score = $weightSum > 0 ? round($weighted / $weightSum, 2) : null;

        return new SupplierEvaluationResult(
            criteria: $criteria,
            score: $score,
            rating: $score === null ? null : SupplierRating::fromScore($score, $settings->goodThreshold, $settings->fairThreshold),
        );
    }

    /**
     * @param  list<SimGoodsReceipt>  $receipts
     * @return array<string, mixed>
     */
    private function timeliness(array $receipts): array
    {
        $sources = [];
        $onTime = 0;

        foreach ($receipts as $receipt) {
            $expected = $receipt->order->expected_at;

            if ($expected === null) {
                continue;
            }

            $late = (int) $expected->copy()->startOfDay()->diffInDays($receipt->received_at->copy()->startOfDay(), false);
            $ok = $late <= 0;
            $onTime += $ok ? 1 : 0;
            $sources[] = [
                'number' => $receipt->receipt_number,
                'order' => $receipt->order->po_number,
                'date' => $receipt->received_at->toDateString(),
                'expected' => $expected->toDateString(),
                'ok' => $ok,
                'note' => $ok ? 'Tepat waktu' : "Terlambat {$late} hari",
            ];
        }

        return $this->criterion('E-1', $onTime, count($sources), 'bukti penerimaan', $sources);
    }

    /**
     * @return array<string, mixed>
     */
    private function completeness(SimSupplier $supplier, CarbonImmutable $start, CarbonImmutable $end, CarbonImmutable $asOf): array
    {
        $orders = SimPurchaseOrder::query()
            ->with('lines.receiptLines')
            ->where('sim_supplier_id', $supplier->id)
            ->whereNotNull('expected_at')
            ->whereBetween('expected_at', [$start->toDateString(), $end->toDateString()])
            ->where(fn ($q) => $q->whereIn('status', [PurchaseOrderStatus::Completed->value, PurchaseOrderStatus::Closed->value])
                ->orWhereDate('expected_at', '<', $asOf->toDateString()))
            ->orderBy('expected_at')
            ->orderBy('id')
            ->get();

        $sources = [];
        $ordered = 0;
        $delivered = 0;

        foreach ($orders as $order) {
            $orderOrdered = 0;
            $orderDelivered = 0;

            foreach ($order->lines as $line) {
                $orderOrdered += $line->quantity;
                $orderDelivered += min($line->quantity, (int) $line->receiptLines->sum('delivered_quantity'));
            }

            $ordered += $orderOrdered;
            $delivered += $orderDelivered;
            $sources[] = [
                'number' => $order->po_number,
                'expected' => $order->expected_at->toDateString(),
                'ordered' => $orderOrdered,
                'delivered' => $orderDelivered,
                'ok' => $orderDelivered >= $orderOrdered,
                'note' => $orderDelivered >= $orderOrdered ? 'Lengkap' : 'Kurang '.($orderOrdered - $orderDelivered),
            ];
        }

        return $this->criterion('E-2', $delivered, $ordered, 'jumlah', $sources);
    }

    /**
     * @param  list<SimGoodsReceipt>  $receipts
     * @return array<string, mixed>
     */
    private function quality(array $receipts): array
    {
        $sources = [];
        $delivered = 0;
        $accepted = 0;

        foreach ($receipts as $receipt) {
            $receiptDelivered = (int) $receipt->lines->sum('delivered_quantity');
            $receiptAccepted = (int) $receipt->lines->sum('accepted_quantity');
            $delivered += $receiptDelivered;
            $accepted += $receiptAccepted;
            $notes = $receipt->lines->pluck('condition_note')->filter()->unique()->implode('; ');
            $sources[] = [
                'number' => $receipt->receipt_number,
                'order' => $receipt->order->po_number,
                'delivered' => $receiptDelivered,
                'accepted' => $receiptAccepted,
                'ok' => $receiptAccepted >= $receiptDelivered,
                'note' => $receiptAccepted >= $receiptDelivered ? 'Semua lolos' : ($receiptDelivered - $receiptAccepted).' ditolak'.($notes !== '' ? " ({$notes})" : ''),
            ];
        }

        return $this->criterion('E-3', $accepted, $delivered, 'jumlah', $sources);
    }

    /**
     * @return array<string, mixed>
     */
    private function pricing(SimSupplier $supplier, CarbonImmutable $start, CarbonImmutable $end): array
    {
        $lines = SimSupplierInvoiceLine::query()
            ->with(['invoice', 'orderLine.item'])
            ->whereHas('invoice', fn ($q) => $q->where('sim_supplier_id', $supplier->id)
                ->whereBetween('invoice_date', [$start->toDateString(), $end->toDateString()]))
            ->orderBy('id')
            ->get();

        $sources = [];
        $matched = 0;

        foreach ($lines as $line) {
            $billed = round((float) $line->unit_price, 2);
            $ordered = round((float) $line->orderLine->unit_price, 2);
            $ok = $billed === $ordered;
            $matched += $ok ? 1 : 0;
            $sources[] = [
                'number' => $line->invoice->supplier_invoice_number,
                'register' => $line->invoice->invoice_number,
                'item' => $line->orderLine->item->name,
                'billed' => $billed,
                'ordered' => $ordered,
                'ok' => $ok,
                'note' => $ok ? 'Harga sesuai pesanan' : 'Harga berbeda dari pesanan (C-1)',
            ];
        }

        return $this->criterion('E-4', $matched, count($sources), 'baris tagihan', $sources);
    }

    /**
     * @param  list<array<string, mixed>>  $sources
     * @return array<string, mixed>
     */
    private function criterion(string $key, int $numerator, int $denominator, string $unit, array $sources): array
    {
        return [
            'key' => $key,
            'label' => self::LABELS[$key],
            'numerator' => $numerator,
            'denominator' => $denominator,
            'percent' => $denominator > 0 ? round($numerator / $denominator * 100, 2) : null,
            'unit' => $unit,
            'weight' => 0,
            'included' => false,
            'sources' => $sources,
        ];
    }
}
