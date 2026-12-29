<?php

namespace App\Simulation\Ledger\Sources;

use App\Enums\BillStatus;
use App\Enums\JournalAccountKey;
use App\Enums\JournalSourceType;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimBill;
use App\Simulation\Ledger\JournalAccounts;
use App\Simulation\Ledger\LineGroups;
use App\Simulation\Ledger\SourceDocument;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Tagihan pasien final (tafsiran bawaan 1 & 5): Dr Piutang pasien sebesar jumlah rincian, Cr akun pendapatan
 * jenis layanan tiap rincian (pusat biaya dari jenis layanan). Koreksi rincian KTG- dijurnal terpisah.
 */
final class BillSource implements JournalSource
{
    public function type(): JournalSourceType
    {
        return JournalSourceType::Bill;
    }

    public function documents(?CarbonImmutable $from, ?CarbonImmutable $to): Collection
    {
        return SimBill::query()
            ->with(['visit.patient', 'items.visitService.serviceType'])
            ->whereNotNull('finalized_at')
            ->where('status', '!=', BillStatus::Cancelled->value)
            ->when($from, fn ($query) => $query->where('finalized_at', '>=', $from))
            ->when($to, fn ($query) => $query->where('finalized_at', '<', $to))
            ->orderBy('finalized_at')->orderBy('id')
            ->get()
            ->map(function (SimBill $bill): SourceDocument {
                $patient = $bill->visit?->patient;

                return new SourceDocument(
                    $this->type(),
                    $bill->id,
                    $bill->bill_number,
                    CarbonImmutable::instance($bill->finalized_at),
                    "Tagihan {$bill->bill_number}".($patient !== null ? " – {$patient->name} ({$patient->rm_number})" : ''),
                    round((float) $bill->items->sum(fn ($item) => (float) $item->amount), 2),
                    $bill,
                );
            })
            ->filter(fn (SourceDocument $document) => $document->amount > 0)
            ->values();
    }

    public function lines(SourceDocument $document, JournalAccounts $accounts): array
    {
        /** @var SimBill $bill */
        $bill = $document->model;
        $groups = (new LineGroups)->debit($accounts->id(JournalAccountKey::PatientReceivable), $document->amount, null, 'Piutang pasien');

        foreach ($bill->items as $item) {
            $type = $item->visitService?->serviceType;

            if ($type?->sim_account_id === null) {
                throw new BusinessRuleException("Jenis layanan {$type?->code} pada tagihan {$bill->bill_number} belum dipasang ke akun pendapatan. Pasang di menu Akun, Pusat Biaya & Tarif.");
            }

            $groups->credit($type->sim_account_id, (float) $item->amount, $type->sim_cost_center_id, $type->code);
        }

        return $groups->drafts();
    }
}
