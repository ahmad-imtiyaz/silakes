<?php

namespace App\Actions\Simulation\Finance;

use App\Enums\SimAbility;
use App\Enums\SupplierInvoiceStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimPurchaseOrder;
use App\Models\Simulation\SimSupplierInvoice;
use App\Simulation\Finance\InvoiceMatcher;
use App\Simulation\SimContext;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Bagian Keuangan mencatat tagihan pemasok untuk satu pesanan logistik (dokumen Bu Arum: "Cocokkan
 * pesanan dan penerimaan dari logistik dengan tagihan pemasok. Catat utang ..."). Pemasok tagihan
 * selalu pemasok pesanan (C-3). Tagihan boleh dicatat walau belum cocok; hasil pencocokan tercatat
 * di jejak aktivitas dan menentukan apakah tagihan bisa diajukan untuk dibayar.
 */
class RecordSupplierInvoice
{
    public function __construct(private SimContext $sim, private InvoiceMatcher $matcher) {}

    /**
     * @param  array{supplier_invoice_number: string, invoice_date: string, due_date: string, notes?: ?string, lines: array<int, array{quantity: int|string, unit_price: float|int|string}>}  $data  lines: id baris pesanan => jumlah & harga yang ditagih
     */
    public function handle(SimPurchaseOrder $order, array $data): SimSupplierInvoice
    {
        $this->sim->authorize(SimAbility::ManageSupplierInvoices);
        $this->sim->assertInWorkspace($order);

        $number = FinanceRules::text($data['supplier_invoice_number']) ?? throw new BusinessRuleException('Tulis nomor tagihan dari pemasok.');
        $invoiceDate = $this->date($data['invoice_date'], 'tanggal tagihan');
        $dueDate = $this->date($data['due_date'], 'tanggal jatuh tempo');

        if ($invoiceDate->gt(today())) {
            throw new BusinessRuleException('Tanggal tagihan tidak boleh setelah hari ini.');
        }

        if ($dueDate->lt($invoiceDate)) {
            throw new BusinessRuleException('Tanggal jatuh tempo tidak boleh sebelum tanggal tagihan.');
        }

        return DB::transaction(function () use ($order, $data, $number, $invoiceDate, $dueDate): SimSupplierInvoice {
            $order = SimPurchaseOrder::query()->with(['lines.item', 'supplier'])->lockForUpdate()->findOrFail($order->id);

            if ($order->is_history) {
                throw new BusinessRuleException("{$order->po_number} adalah dokumen riwayat sebelum saldo awal, jadi tidak bisa ditagih lagi.");
            }

            $duplicate = SimSupplierInvoice::query()
                ->where('sim_supplier_id', $order->sim_supplier_id)
                ->where('supplier_invoice_number', $number)
                ->where('status', '!=', SupplierInvoiceStatus::Returned->value)
                ->value('invoice_number');

            if ($duplicate !== null) {
                throw new BusinessRuleException("Tagihan {$number} dari {$order->supplier->name} sudah dicatat sebagai {$duplicate}. Jangan mencatat tagihan yang sama dua kali.");
            }

            $orderLines = $order->lines->keyBy('id');
            $rows = [];

            foreach ($data['lines'] as $lineId => $line) {
                $quantity = (int) $line['quantity'];

                if ($quantity === 0) {
                    continue;
                }

                $orderLine = $orderLines->get((int) $lineId) ?? throw new BusinessRuleException("Barang yang ditagih tidak ada di pesanan {$order->po_number}.");
                $price = FinanceRules::money($line['unit_price']);
                $name = $orderLine->item->name ?? 'Barang';

                if ($quantity < 0) {
                    throw new BusinessRuleException("{$name}: jumlah yang ditagih tidak boleh negatif.");
                }

                if ($price < 0) {
                    throw new BusinessRuleException("{$name}: harga satuan tidak boleh negatif.");
                }

                $rows[] = [
                    'sim_purchase_order_line_id' => $orderLine->id,
                    'quantity' => $quantity,
                    'unit_price' => $price,
                    'amount' => round($quantity * $price, 2),
                ];
            }

            if ($rows === []) {
                throw new BusinessRuleException('Isi jumlah yang ditagih minimal untuk satu barang.');
            }

            $invoice = SimSupplierInvoice::query()->create([
                'sim_facility_id' => $order->sim_facility_id,
                'invoice_number' => $this->sim->numbers->financeNumber($this->sim->workspace(), 'TPM'),
                'supplier_invoice_number' => $number,
                'sim_supplier_id' => $order->sim_supplier_id,
                'sim_purchase_order_id' => $order->id,
                'invoice_date' => $invoiceDate,
                'due_date' => $dueDate,
                'total_amount' => round(array_sum(array_column($rows, 'amount')), 2),
                'status' => SupplierInvoiceStatus::Recorded,
                'recorded_by' => auth()->id(),
                'recorder_sim_role' => $this->sim->current->role()?->value,
                'notes' => FinanceRules::text($data['notes'] ?? null),
            ]);

            foreach ($rows as $row) {
                $invoice->lines()->create($row);
            }

            $match = $this->matcher->match($invoice->load('lines'));
            $this->sim->activity->log('supplier_invoice_recorded', "Mencatat tagihan pemasok {$invoice->invoice_number} ({$number}) untuk pesanan {$order->po_number}", $invoice, [
                'supplier' => $order->supplier->name,
                'total' => (float) $invoice->total_amount,
                'matched' => $match->isMatched(),
                'problems' => $match->problems(),
            ]);

            return $invoice;
        });
    }

    private function date(string $value, string $label): CarbonImmutable
    {
        try {
            return CarbonImmutable::parse($value)->startOfDay();
        } catch (\Throwable) {
            throw new BusinessRuleException("Isi {$label} dengan benar.");
        }
    }
}
