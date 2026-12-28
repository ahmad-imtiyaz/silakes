<?php

namespace App\Simulation\Finance;

use App\Enums\SupplierInvoiceStatus;
use App\Models\Simulation\SimSupplierInvoice;
use App\Models\Simulation\SimSupplierInvoiceLine;

/**
 * Pencocokan tagihan pemasok (dokumen Bu Arum: "Cocokkan pesanan dan penerimaan dari logistik dengan
 * tagihan pemasok"), per baris terhadap baris pesanan yang sama:
 *  - C-1 Harga satuan tagihan = harga satuan di pesanan;
 *  - C-2 Jumlah tagihan ≤ jumlah lolos yang sudah diterima − jumlah yang sudah ditagih di tagihan lain
 *        (yang tidak dikembalikan ke pemasok);
 *  - C-3 Pemasok tagihan = pemasok pesanan.
 */
class InvoiceMatcher
{
    public function match(SimSupplierInvoice $invoice): InvoiceMatch
    {
        $invoice->loadMissing(['order', 'lines.orderLine.item']);

        $orderLineIds = $invoice->lines->pluck('sim_purchase_order_line_id')->all();
        $elsewhere = SimSupplierInvoiceLine::query()
            ->whereIn('sim_purchase_order_line_id', $orderLineIds)
            ->where('sim_supplier_invoice_id', '!=', $invoice->id)
            ->whereHas('invoice', fn ($q) => $q->where('status', '!=', SupplierInvoiceStatus::Returned->value))
            ->selectRaw('sim_purchase_order_line_id, SUM(quantity) as invoiced')
            ->groupBy('sim_purchase_order_line_id')
            ->pluck('invoiced', 'sim_purchase_order_line_id');

        $lines = [];

        foreach ($invoice->lines as $line) {
            $orderLine = $line->orderLine;
            $item = $orderLine->item;
            $name = $item->name ?? 'Barang';
            $orderPrice = (float) $orderLine->unit_price;
            $price = (float) $line->unit_price;
            $invoicedElsewhere = (int) ($elsewhere[$orderLine->id] ?? 0);
            $available = max(0, $orderLine->received_quantity - $invoicedElsewhere);

            $priceOk = abs($price - $orderPrice) < 0.005;
            $quantityOk = $line->quantity > 0 && $line->quantity <= $available;
            $problems = [];

            if (! $priceOk) {
                $problems[] = "C-1 Harga {$name}: ditagih ".rupiah($price).', harga pesanan '.rupiah($orderPrice).'.';
            }

            if (! $quantityOk) {
                $problems[] = "C-2 Jumlah {$name}: ditagih {$line->quantity}, yang sudah diterima {$orderLine->received_quantity}"
                    .($invoicedElsewhere > 0 ? " dan {$invoicedElsewhere} sudah ditagih di tagihan lain" : '')
                    ." (paling banyak {$available}).";
            }

            $lines[] = new InvoiceMatchLine(
                orderLine: $orderLine,
                item: $item,
                quantity: $line->quantity,
                unitPrice: $price,
                amount: (float) $line->amount,
                orderPrice: $orderPrice,
                orderedQuantity: $orderLine->quantity,
                receivedQuantity: $orderLine->received_quantity,
                invoicedElsewhere: $invoicedElsewhere,
                priceOk: $priceOk,
                quantityOk: $quantityOk,
                problems: $problems,
            );
        }

        return new InvoiceMatch($invoice, $invoice->sim_supplier_id === $invoice->order->sim_supplier_id, $lines);
    }
}
