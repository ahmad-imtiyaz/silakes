<?php

namespace App\Simulation\Ledger\Sources;

use App\Enums\ClaimResult;
use App\Enums\JournalAccountKey;
use App\Enums\JournalSourceType;
use App\Models\Simulation\SimClaim;
use App\Models\Simulation\SimClaimItem;
use App\Simulation\Ledger\JournalAccounts;
use App\Simulation\Ledger\LineGroups;
use App\Simulation\Ledger\SourceDocument;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Pembayaran klaim BKM- (tanggal terima): Dr Bank sebesar jumlah diterima, Cr Piutang penjamin sebesar bagian
 * penjamin kunjungan layak, selisihnya ke Selisih klaim penjamin (kredit bila tarif paket lebih besar, debit bila
 * lebih kecil).
 */
final class ClaimPaymentSource implements JournalSource
{
    public function type(): JournalSourceType
    {
        return JournalSourceType::ClaimPayment;
    }

    public function documents(?CarbonImmutable $from, ?CarbonImmutable $to): Collection
    {
        return SimClaim::query()
            ->with(['payer', 'items'])
            ->whereNotNull('receipt_number')
            ->whereNotNull('paid_on')
            ->when($from, fn ($query) => $query->whereDate('paid_on', '>=', $from->toDateString()))
            ->when($to, fn ($query) => $query->whereDate('paid_on', '<', $to->toDateString()))
            ->orderBy('paid_on')->orderBy('id')
            ->get()
            ->map(fn (SimClaim $claim) => new SourceDocument(
                $this->type(),
                $claim->id,
                (string) $claim->receipt_number,
                CarbonImmutable::instance($claim->paid_on)->startOfDay(),
                "Pembayaran klaim {$claim->claim_number} {$claim->payer?->name} bulan pelayanan {$claim->service_month->translatedFormat('F Y')} ({$claim->receipt_number})",
                round((float) $claim->approved_amount, 2),
                $claim,
            ))
            ->filter(fn (SourceDocument $document) => $document->amount > 0)
            ->values();
    }

    public function lines(SourceDocument $document, JournalAccounts $accounts): array
    {
        /** @var SimClaim $claim */
        $claim = $document->model;
        $share = round((float) $claim->items
            ->filter(fn (SimClaimItem $item) => $item->result === ClaimResult::Eligible)
            ->sum(fn (SimClaimItem $item) => (float) $item->guarantor_amount), 2);
        $difference = round($document->amount - $share, 2);
        $groups = (new LineGroups)
            ->debit($accounts->id(JournalAccountKey::Bank), $document->amount)
            ->credit($accounts->id(JournalAccountKey::PayerReceivable), $share, null, $claim->claim_number);

        if ($difference > 0) {
            $groups->credit($accounts->id(JournalAccountKey::ClaimDifference), $difference, null, 'tarif paket di atas tagihan');
        } elseif ($difference < 0) {
            $groups->debit($accounts->id(JournalAccountKey::ClaimDifference), abs($difference), null, 'tarif paket di bawah tagihan');
        }

        return $groups->drafts($claim->receipt_number);
    }
}
