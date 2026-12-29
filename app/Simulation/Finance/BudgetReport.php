<?php

namespace App\Simulation\Finance;

use App\Enums\BudgetStatus;
use App\Enums\PurchaseOrderStatus;
use App\Enums\SupplierInvoiceStatus;
use App\Models\Simulation\SimAccount;
use App\Models\Simulation\SimBudget;
use App\Models\Simulation\SimBudgetLine;
use App\Models\Simulation\SimCostCenter;
use App\Models\Simulation\SimPurchaseOrder;
use App\Models\Simulation\SimSupplierInvoiceLine;

/**
 * Ringkasan anggaran (dokumen Bu Arum: "Tampilkan pagu, komitmen pesanan, realisasi, dan sisa
 * anggaran"), dihitung dari data workspace tanpa tabel salinan:
 *  - pagu        = jumlah baris usulan anggaran yang DISETUJUI untuk tahun itu;
 *  - komitmen    = nilai pesanan logistik yang belum dibayar (pesanan ditutup: hanya yang diterima),
 *                  tahun = tahun tanggal pesanan;
 *  - realisasi   = baris tagihan pemasok yang sudah dibayar (BKK-), tahun = tahun pembayaran;
 *  - sisa        = pagu − komitmen − realisasi.
 * Pesanan dibebankan otomatis: pusat biaya = pusat biaya gudang tujuan, akun = akun belanja barang.
 */
class BudgetReport
{
    public function forYear(int $year): BudgetSummary
    {
        /** @var array<string, BudgetCell> $cells */
        $cells = [];
        $cell = function (?int $cc, ?int $acc) use (&$cells): BudgetCell {
            return $cells[($cc ?? 0).'|'.($acc ?? 0)] ??= new BudgetCell($cc, $acc);
        };

        $budgetLines = SimBudgetLine::query()->with('budget')
            ->whereHas('budget', fn ($q) => $q->where('status', BudgetStatus::Approved->value)->where('fiscal_year', $year))
            ->get();

        foreach ($budgetLines as $line) {
            $target = $cell($line->budget->sim_cost_center_id, $line->sim_account_id);
            $target->ceiling += (float) $line->amount;
            $target->budgets[$line->budget->budget_number] = true;
        }

        $paidLines = SimSupplierInvoiceLine::query()
            ->with(['invoice.payment', 'orderLine.item', 'orderLine.order.location'])
            ->whereHas('invoice', fn ($q) => $q->where('status', SupplierInvoiceStatus::Paid->value))
            ->get();

        /** @var array<int, int> $paidQuantity id baris pesanan => jumlah yang sudah dibayar */
        $paidQuantity = [];

        foreach ($paidLines as $line) {
            $orderLine = $line->orderLine;
            $paidQuantity[$orderLine->id] = ($paidQuantity[$orderLine->id] ?? 0) + $line->quantity;
            $payment = $line->invoice->payment;

            if ($payment === null || (int) $payment->paid_at->year !== $year) {
                continue;
            }

            $target = $cell($orderLine->order->location->sim_cost_center_id ?? null, $orderLine->item->sim_account_id ?? null);
            $target->realization += (float) $line->amount;
            $target->payments[$payment->payment_number] = true;
        }

        $orders = SimPurchaseOrder::query()->with(['lines.item', 'location'])
            ->operational()
            ->whereYear('ordered_at', (string) $year)
            ->get();

        foreach ($orders as $order) {
            foreach ($order->lines as $line) {
                $quantity = $order->status === PurchaseOrderStatus::Closed ? $line->received_quantity : $line->quantity;
                $open = max(0, $quantity - ($paidQuantity[$line->id] ?? 0));

                if ($open === 0) {
                    continue;
                }

                $target = $cell($order->location->sim_cost_center_id ?? null, $line->item->sim_account_id ?? null);
                $target->commitment += $open * (float) $line->unit_price;
                $target->orders[$order->po_number] = true;
            }
        }

        $centers = SimCostCenter::withTrashed()->whereIn('id', array_filter(array_map(fn (BudgetCell $c) => $c->costCenterId, $cells)))->get()->keyBy('id');
        $accounts = SimAccount::withTrashed()->whereIn('id', array_filter(array_map(fn (BudgetCell $c) => $c->accountId, $cells)))->get()->keyBy('id');

        $rows = array_map(fn (BudgetCell $c) => new BudgetRow(
            costCenter: $c->costCenterId !== null ? $centers->get($c->costCenterId) : null,
            account: $c->accountId !== null ? $accounts->get($c->accountId) : null,
            ceiling: round($c->ceiling, 2),
            commitment: round($c->commitment, 2),
            realization: round($c->realization, 2),
            budgetNumbers: $this->sorted($c->budgets),
            orderNumbers: $this->sorted($c->orders),
            paymentNumbers: $this->sorted($c->payments),
        ), array_values($cells));

        usort($rows, fn (BudgetRow $a, BudgetRow $b) => [$a->costCenter->code ?? '~', $a->account->code ?? '~']
            <=> [$b->costCenter->code ?? '~', $b->account->code ?? '~']);

        return new BudgetSummary($year, $rows);
    }

    /**
     * Tahun yang bisa dipilih: tahun berjalan + tahun yang punya usulan anggaran atau pesanan.
     *
     * @return list<int>
     */
    public function years(): array
    {
        $years = [(int) now()->year];

        foreach (SimBudget::query()->distinct()->pluck('fiscal_year') as $year) {
            $years[] = (int) $year;
        }

        foreach (SimPurchaseOrder::query()->operational()->pluck('ordered_at') as $orderedAt) {
            $years[] = (int) $orderedAt->year;
        }

        $years = array_values(array_unique($years));
        rsort($years);

        return $years;
    }

    /**
     * @param  array<string, true>  $numbers
     * @return list<string>
     */
    private function sorted(array $numbers): array
    {
        $list = array_map('strval', array_keys($numbers));
        sort($list);

        return $list;
    }
}
