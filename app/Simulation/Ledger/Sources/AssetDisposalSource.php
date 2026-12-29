<?php

namespace App\Simulation\Ledger\Sources;

use App\Enums\AssetDisposalStatus;
use App\Enums\JournalAccountKey;
use App\Enums\JournalSourceType;
use App\Models\Simulation\SimAssetDisposal;
use App\Simulation\Ledger\JournalAccounts;
use App\Simulation\Ledger\LineGroups;
use App\Simulation\Ledger\SourceDocument;
use App\Simulation\Logistics\DepreciationSchedule;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Penghapusan aset PHA- yang disetujui: Dr Akumulasi penyusutan (perolehan − nilai buku) + Kerugian penghapusan
 * (nilai buku, pusat biaya lokasi aset), Cr Aset tetap sebesar harga perolehan.
 */
final class AssetDisposalSource implements JournalSource
{
    public function type(): JournalSourceType
    {
        return JournalSourceType::AssetDisposal;
    }

    public function documents(?CarbonImmutable $from, ?CarbonImmutable $to): Collection
    {
        return SimAssetDisposal::query()
            ->with('asset.location')
            ->where('status', AssetDisposalStatus::Approved->value)
            ->whereNotNull('decided_at')
            ->when($from, fn ($query) => $query->where('decided_at', '>=', $from))
            ->when($to, fn ($query) => $query->where('decided_at', '<', $to))
            ->orderBy('decided_at')->orderBy('id')
            ->get()
            ->filter(fn (SimAssetDisposal $disposal) => $disposal->asset !== null)
            ->map(fn (SimAssetDisposal $disposal) => new SourceDocument(
                $this->type(),
                $disposal->id,
                $disposal->disposal_number,
                CarbonImmutable::instance($disposal->decided_at),
                "Penghapusan aset {$disposal->disposal_number}: {$disposal->asset->asset_number} {$disposal->asset->name}",
                round((float) $disposal->asset->acquisition_cost, 2),
                $disposal,
            ))
            ->filter(fn (SourceDocument $document) => $document->amount > 0)
            ->values();
    }

    public function lines(SourceDocument $document, JournalAccounts $accounts): array
    {
        /** @var SimAssetDisposal $disposal */
        $disposal = $document->model;
        $asset = $disposal->asset;
        $bookValue = $disposal->book_value !== null
            ? (float) $disposal->book_value
            : DepreciationSchedule::bookValueAfter($asset, $disposal->decided_at);
        $bookValue = min($document->amount, max(0.0, round($bookValue, 2)));

        return (new LineGroups)
            ->debit($accounts->id(JournalAccountKey::AccumulatedDepreciation), $document->amount - $bookValue)
            ->debit($accounts->id(JournalAccountKey::DisposalLoss), $bookValue, $asset->location?->sim_cost_center_id)
            ->credit($accounts->id(JournalAccountKey::FixedAsset), $document->amount, null, $asset->asset_number)
            ->drafts($disposal->disposal_number);
    }
}
