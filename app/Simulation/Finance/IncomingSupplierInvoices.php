<?php

namespace App\Simulation\Finance;

use App\Models\Simulation\SimItem;
use App\Models\Simulation\SimPurchaseOrder;
use App\Models\Simulation\SimSupplier;
use App\Models\Simulation\SimSupplierInvoice;
use App\Models\SimWorkspace;
use Carbon\CarbonImmutable;

/**
 * Membaca tagihan masuk tiruan dari paket data workspace (kunci payload `supplier_invoices`),
 * lengkap dengan pesanan dan baris pesanan yang dirujuk serta pencatatan terakhirnya di register
 * (status apa pun, termasuk yang sudah dikembalikan ke pemasok).
 */
class IncomingSupplierInvoices
{
    /**
     * @return list<IncomingSupplierInvoice>
     */
    public function all(SimWorkspace $workspace): array
    {
        $base = CarbonImmutable::instance($workspace->seeded_at ?? now())->startOfDay();
        $invoices = [];

        foreach ((array) ($workspace->datasetPayload()['supplier_invoices'] ?? []) as $row) {
            $supplier = SimSupplier::withTrashed()->where('code', (string) ($row['supplier'] ?? ''))->first();
            $order = SimPurchaseOrder::query()->with('lines.item')->where('po_number', (string) ($row['po'] ?? ''))->first();
            $number = (string) ($row['number'] ?? '–');
            $date = $base->subDays((int) ($row['days_ago'] ?? 0));
            $lines = [];

            foreach ((array) ($row['lines'] ?? []) as $line) {
                $item = SimItem::withTrashed()->where('code', (string) ($line['item'] ?? ''))->first();
                $quantity = (int) ($line['quantity'] ?? 0);
                $price = round((float) ($line['unit_price'] ?? 0), 2);

                $lines[] = [
                    'item' => $item,
                    'order_line' => $item === null ? null : $order?->lines->firstWhere('sim_item_id', $item->id),
                    'quantity' => $quantity,
                    'unit_price' => $price,
                    'amount' => round($quantity * $price, 2),
                ];
            }

            $invoices[] = new IncomingSupplierInvoice(
                number: $number,
                supplier: $supplier,
                order: $order,
                orderNumber: (string) ($row['po'] ?? '–'),
                date: $date,
                dueDate: $date->addDays((int) ($row['due_in_days'] ?? 30)),
                notes: (string) ($row['notes'] ?? ''),
                lines: $lines,
                recorded: $supplier === null ? null : SimSupplierInvoice::query()
                    ->where('sim_supplier_id', $supplier->id)
                    ->where('supplier_invoice_number', $number)
                    ->latest('id')
                    ->first(),
            );
        }

        return $invoices;
    }
}
