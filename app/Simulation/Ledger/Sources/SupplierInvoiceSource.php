<?php

namespace App\Simulation\Ledger\Sources;

use App\Enums\JournalAccountKey;
use App\Enums\JournalSourceType;
use App\Enums\SupplierInvoiceStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimSupplierInvoice;
use App\Simulation\Ledger\JournalAccounts;
use App\Simulation\Ledger\LineGroups;
use App\Simulation\Ledger\SourceDocument;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Tagihan pemasok yang disetujui (tafsiran bawaan 1–3): Dr akun belanja barang (pusat biaya lokasi pesanan, sama
 * dengan realisasi anggaran) atau Aset tetap untuk barang aset, Cr Utang pemasok.
 */
final class SupplierInvoiceSource implements JournalSource
{
    public function type(): JournalSourceType
    {
        return JournalSourceType::SupplierInvoice;
    }

    public function documents(?CarbonImmutable $from, ?CarbonImmutable $to): Collection
    {
        return SimSupplierInvoice::query()
            ->with(['supplier', 'order.location', 'lines.orderLine.item'])
            ->whereIn('status', [SupplierInvoiceStatus::Approved->value, SupplierInvoiceStatus::Paid->value])
            ->whereNotNull('decided_at')
            ->when($from, fn ($query) => $query->where('decided_at', '>=', $from))
            ->when($to, fn ($query) => $query->where('decided_at', '<', $to))
            ->orderBy('decided_at')->orderBy('id')
            ->get()
            ->map(fn (SimSupplierInvoice $invoice) => new SourceDocument(
                $this->type(),
                $invoice->id,
                $invoice->invoice_number,
                CarbonImmutable::instance($invoice->decided_at),
                "Tagihan pemasok {$invoice->invoice_number} ({$invoice->supplier_invoice_number}) – {$invoice->supplier?->name}",
                round((float) $invoice->lines->sum(fn ($line) => (float) $line->amount), 2),
                $invoice,
            ))
            ->filter(fn (SourceDocument $document) => $document->amount > 0)
            ->values();
    }

    public function lines(SourceDocument $document, JournalAccounts $accounts): array
    {
        /** @var SimSupplierInvoice $invoice */
        $invoice = $document->model;
        $center = $invoice->order?->location?->sim_cost_center_id;
        $groups = new LineGroups;

        foreach ($invoice->lines as $line) {
            $item = $line->orderLine?->item;

            if ($item?->is_asset) {
                $groups->debit($accounts->id(JournalAccountKey::FixedAsset), (float) $line->amount, null, $item->code);

                continue;
            }

            if ($item?->sim_account_id === null) {
                throw new BusinessRuleException("Barang {$item?->code} pada tagihan {$invoice->invoice_number} belum dipasang ke akun belanja. Pasang di menu Akun, Pusat Biaya & Tarif.");
            }

            $groups->debit($item->sim_account_id, (float) $line->amount, $center, $item->code);
        }

        $groups->credit($accounts->id(JournalAccountKey::SupplierPayable), $document->amount, null, $invoice->supplier?->name);

        return $groups->drafts($invoice->invoice_number);
    }
}
