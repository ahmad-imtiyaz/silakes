<?php

namespace App\Simulation\Ledger\Sources;

use App\Enums\BillAdjustmentStatus;
use App\Enums\JournalAccountKey;
use App\Enums\JournalSourceType;
use App\Models\Simulation\SimBillAdjustment;
use App\Simulation\Ledger\JournalAccounts;
use App\Simulation\Ledger\LineGroups;
use App\Simulation\Ledger\SourceDocument;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Koreksi rincian tagihan KTG- yang disetujui: menambah (Dr Piutang pasien / Cr pendapatan) atau mengurangi
 * (sebaliknya) pendapatan jenis layanan rincian yang dikoreksi; tanpa rincian asal → akun pendapatan bawaan.
 */
final class BillAdjustmentSource implements JournalSource
{
    public function type(): JournalSourceType
    {
        return JournalSourceType::BillAdjustment;
    }

    public function documents(?CarbonImmutable $from, ?CarbonImmutable $to): Collection
    {
        return SimBillAdjustment::query()
            ->with(['bill', 'item.visitService.serviceType'])
            ->where('status', BillAdjustmentStatus::Approved->value)
            ->whereNotNull('decided_at')
            ->when($from, fn ($query) => $query->where('decided_at', '>=', $from))
            ->when($to, fn ($query) => $query->where('decided_at', '<', $to))
            ->orderBy('decided_at')->orderBy('id')
            ->get()
            ->map(fn (SimBillAdjustment $adjustment) => new SourceDocument(
                $this->type(),
                $adjustment->id,
                $adjustment->adjustment_number,
                CarbonImmutable::instance($adjustment->decided_at),
                "Koreksi rincian {$adjustment->adjustment_number} tagihan {$adjustment->bill?->bill_number}: {$adjustment->description}",
                round((float) $adjustment->amount, 2),
                $adjustment,
            ))
            ->filter(fn (SourceDocument $document) => $document->amount !== 0.0)
            ->values();
    }

    public function lines(SourceDocument $document, JournalAccounts $accounts): array
    {
        /** @var SimBillAdjustment $adjustment */
        $adjustment = $document->model;
        $type = $adjustment->item?->visitService?->serviceType;
        $revenue = $type?->sim_account_id ?? $accounts->id(JournalAccountKey::DefaultRevenue);
        $receivable = $accounts->id(JournalAccountKey::PatientReceivable);
        $amount = abs($document->amount);

        $groups = $document->amount > 0
            ? (new LineGroups)->debit($receivable, $amount)->credit($revenue, $amount, $type?->sim_cost_center_id, $type?->code)
            : (new LineGroups)->debit($revenue, $amount, $type?->sim_cost_center_id, $type?->code)->credit($receivable, $amount);

        return $groups->drafts($adjustment->adjustment_number);
    }
}
