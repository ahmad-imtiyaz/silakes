<?php

namespace App\Actions\Simulation\Finance;

use App\Enums\SimAbility;
use App\Enums\SupplierInvoiceStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimSupplierInvoice;
use App\Simulation\Finance\InvoiceMatcher;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Bagian Keuangan mengajukan pembayaran tagihan pemasok ke Pemberi Persetujuan.
 * Hanya tagihan yang cocok dengan pesanan dan penerimaan (C-1 sampai C-3) yang bisa diajukan.
 */
class SubmitSupplierInvoice
{
    public function __construct(private SimContext $sim, private InvoiceMatcher $matcher) {}

    public function handle(SimSupplierInvoice $invoice): SimSupplierInvoice
    {
        $this->sim->authorize(SimAbility::ManageSupplierInvoices);
        $this->sim->assertInWorkspace($invoice);

        return DB::transaction(function () use ($invoice): SimSupplierInvoice {
            $invoice = SimSupplierInvoice::query()->lockForUpdate()->findOrFail($invoice->id);

            if ($invoice->status !== SupplierInvoiceStatus::Recorded) {
                throw new BusinessRuleException("Tagihan {$invoice->invoice_number} berstatus {$invoice->status->label()}; hanya tagihan yang baru dicatat yang bisa diajukan.");
            }

            $match = $this->matcher->match($invoice);

            if (! $match->isMatched()) {
                throw new BusinessRuleException("Tagihan {$invoice->invoice_number} belum cocok dengan pesanan dan penerimaan: ".implode(' ', $match->problems()).' Tagihan seperti ini dikembalikan ke pemasok, bukan diajukan.');
            }

            $invoice->update(['status' => SupplierInvoiceStatus::Submitted, 'submitted_at' => now()]);
            $this->sim->activity->log('supplier_invoice_submitted', "Mengajukan pembayaran tagihan pemasok {$invoice->invoice_number}", $invoice, [
                'total' => (float) $invoice->total_amount,
            ]);

            return $invoice;
        });
    }
}
