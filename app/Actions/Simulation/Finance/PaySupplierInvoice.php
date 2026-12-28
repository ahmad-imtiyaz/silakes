<?php

namespace App\Actions\Simulation\Finance;

use App\Enums\SimAbility;
use App\Enums\SupplierInvoiceStatus;
use App\Enums\SupplierPaymentMethod;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimSupplierInvoice;
use App\Models\Simulation\SimSupplierPayment;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Bagian Keuangan membayar tagihan pemasok yang sudah disetujui, sekali lunas, dengan bukti kas
 * keluar BKK- (dokumen Bu Arum: "Catat utang, persetujuan pembayaran, dan bukti transaksi").
 * Pembayaran ini menjadi realisasi anggaran.
 */
class PaySupplierInvoice
{
    public function __construct(private SimContext $sim) {}

    public function handle(SimSupplierInvoice $invoice, SupplierPaymentMethod $method, ?string $reference = null): SimSupplierPayment
    {
        $this->sim->authorize(SimAbility::ManageSupplierInvoices);
        $this->sim->assertInWorkspace($invoice);

        return DB::transaction(function () use ($invoice, $method, $reference): SimSupplierPayment {
            $invoice = SimSupplierInvoice::query()->with('supplier')->lockForUpdate()->findOrFail($invoice->id);

            if ($invoice->status !== SupplierInvoiceStatus::Approved) {
                throw new BusinessRuleException("Tagihan {$invoice->invoice_number} berstatus {$invoice->status->label()}; hanya tagihan yang sudah disetujui yang bisa dibayar.");
            }

            $payment = SimSupplierPayment::query()->create([
                'sim_facility_id' => $invoice->sim_facility_id,
                'payment_number' => $this->sim->numbers->financeNumber($this->sim->workspace(), 'BKK'),
                'sim_supplier_invoice_id' => $invoice->id,
                'amount' => $invoice->total_amount,
                'method' => $method,
                'reference' => FinanceRules::text($reference),
                'paid_at' => now(),
                'paid_by' => auth()->id(),
                'payer_sim_role' => $this->sim->current->role()?->value,
            ]);

            $invoice->update(['status' => SupplierInvoiceStatus::Paid]);
            $this->sim->activity->log('supplier_invoice_paid', "Membayar tagihan pemasok {$invoice->invoice_number} ke {$invoice->supplier->name} dengan {$payment->payment_number}", $payment, [
                'invoice' => $invoice->invoice_number,
                'amount' => (float) $payment->amount,
                'method' => $method->value,
            ]);

            return $payment;
        });
    }
}
