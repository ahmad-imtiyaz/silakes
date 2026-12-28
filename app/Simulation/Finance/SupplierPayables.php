<?php

namespace App\Simulation\Finance;

use App\Enums\SupplierInvoiceStatus;
use App\Models\Simulation\SimSupplierInvoice;
use Illuminate\Database\Eloquent\Collection;

/**
 * Utang pemasok (dokumen Bu Arum: "Catat utang ... "): tagihan yang sudah dicatat dan belum dibayar,
 * tidak termasuk yang dikembalikan ke pemasok. Lewat jatuh tempo ditandai.
 */
class SupplierPayables
{
    public const OUTSTANDING = [SupplierInvoiceStatus::Recorded, SupplierInvoiceStatus::Submitted, SupplierInvoiceStatus::Approved];

    /**
     * @return Collection<int, SimSupplierInvoice>
     */
    public function outstanding(): Collection
    {
        return SimSupplierInvoice::query()->with(['supplier', 'order'])
            ->whereIn('status', array_map(fn (SupplierInvoiceStatus $s) => $s->value, self::OUTSTANDING))
            ->orderBy('due_date')
            ->orderBy('id')
            ->get();
    }

    /**
     * @return array{count: int, amount: float, overdue_count: int, overdue_amount: float}
     */
    public function totals(): array
    {
        $invoices = $this->outstanding();
        $overdue = $invoices->filter(fn (SimSupplierInvoice $invoice) => $invoice->isOverdue());

        return [
            'count' => $invoices->count(),
            'amount' => round((float) $invoices->sum('total_amount'), 2),
            'overdue_count' => $overdue->count(),
            'overdue_amount' => round((float) $overdue->sum('total_amount'), 2),
        ];
    }
}
