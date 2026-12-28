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
 * Pemberi Persetujuan menyetujui pembayaran tagihan pemasok yang diajukan (dokumen Bu Arum:
 * "persetujuan pembayaran"), atau menolaknya: tagihan kembali ke Bagian Keuangan dengan catatan.
 */
class DecideSupplierInvoice
{
    public function __construct(private SimContext $sim, private InvoiceMatcher $matcher) {}

    public function approve(SimSupplierInvoice $invoice, ?string $note = null): SimSupplierInvoice
    {
        return $this->decide($invoice, true, FinanceRules::text($note));
    }

    public function reject(SimSupplierInvoice $invoice, string $reason): SimSupplierInvoice
    {
        return $this->decide($invoice, false, FinanceRules::reason($reason, 'penolakan'));
    }

    private function decide(SimSupplierInvoice $invoice, bool $approve, ?string $note): SimSupplierInvoice
    {
        $this->sim->authorize(SimAbility::ApproveFinance);
        $this->sim->assertInWorkspace($invoice);

        return DB::transaction(function () use ($invoice, $approve, $note): SimSupplierInvoice {
            $invoice = SimSupplierInvoice::query()->lockForUpdate()->findOrFail($invoice->id);

            if ($invoice->status !== SupplierInvoiceStatus::Submitted) {
                throw new BusinessRuleException("Tagihan {$invoice->invoice_number} berstatus {$invoice->status->label()}; hanya tagihan yang diajukan yang bisa diputuskan.");
            }

            if ($approve && ! ($match = $this->matcher->match($invoice))->isMatched()) {
                throw new BusinessRuleException("Tagihan {$invoice->invoice_number} tidak lagi cocok: ".implode(' ', $match->problems()));
            }

            $invoice->update([
                'status' => $approve ? SupplierInvoiceStatus::Approved : SupplierInvoiceStatus::Recorded,
                'decided_at' => now(),
                'decided_by' => auth()->id(),
                'decision_note' => $note,
            ]);

            $this->sim->activity->log($approve ? 'supplier_invoice_approved' : 'supplier_invoice_rejected',
                ($approve ? 'Menyetujui pembayaran' : 'Menolak pembayaran')." tagihan pemasok {$invoice->invoice_number}", $invoice, [
                    'total' => (float) $invoice->total_amount,
                ], $note);

            return $invoice;
        });
    }
}
