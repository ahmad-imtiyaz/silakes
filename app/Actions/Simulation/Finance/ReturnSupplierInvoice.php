<?php

namespace App\Actions\Simulation\Finance;

use App\Enums\SimAbility;
use App\Enums\SupplierInvoiceStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimSupplierInvoice;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Bagian Keuangan mengembalikan tagihan yang tidak cocok ke pemasok fiktif (tambahan rancangan 12).
 * Tagihan tidak lagi dihitung sebagai utang; tagihan perbaikan dicatat sebagai tagihan baru.
 */
class ReturnSupplierInvoice
{
    public function __construct(private SimContext $sim) {}

    public function handle(SimSupplierInvoice $invoice, string $reason): SimSupplierInvoice
    {
        $this->sim->authorize(SimAbility::ManageSupplierInvoices);
        $this->sim->assertInWorkspace($invoice);
        $reason = FinanceRules::reason($reason, 'pengembalian');

        return DB::transaction(function () use ($invoice, $reason): SimSupplierInvoice {
            $invoice = SimSupplierInvoice::query()->lockForUpdate()->findOrFail($invoice->id);

            if ($invoice->status !== SupplierInvoiceStatus::Recorded) {
                throw new BusinessRuleException("Tagihan {$invoice->invoice_number} berstatus {$invoice->status->label()}; hanya tagihan yang belum diajukan yang bisa dikembalikan ke pemasok.");
            }

            $invoice->update(['status' => SupplierInvoiceStatus::Returned, 'returned_at' => now(), 'return_reason' => $reason]);
            $this->sim->activity->log('supplier_invoice_returned', "Mengembalikan tagihan pemasok {$invoice->invoice_number} ke pemasok", $invoice, [
                'total' => (float) $invoice->total_amount,
            ], $reason);

            return $invoice;
        });
    }
}
