<?php

namespace App\Simulation\Ledger;

use App\Enums\JournalSourceType;
use App\Models\Simulation\SimJournal;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Dokumen sumber sejak tanggal saldo awal yang belum punya jurnal yang berlaku (usulan, menunggu, atau
 * terposting dan belum dibalik). Dokumen sebelum saldo awal sudah tercakup dalam jurnal saldo awal.
 */
final class PendingDocuments
{
    public function __construct(private SourceRegistry $sources, private AccountingPeriods $periods) {}

    /**
     * @return Collection<int, SourceDocument>
     */
    public function list(?JournalSourceType $type = null, ?string $period = null): Collection
    {
        $opening = $this->periods->openingDate();

        if ($opening === null) {
            return collect();
        }

        [$from, $to] = [$opening, null];

        if ($period !== null && preg_match('/^\d{4}-\d{2}$/', $period) === 1) {
            $start = CarbonImmutable::createFromFormat('!Y-m', $period)->startOfMonth();
            $from = $start->max($opening);
            $to = $start->addMonthNoOverflow();
        }

        $journaled = SimJournal::query()->whereNotNull('source_key')->pluck('source_key')->flip();
        $sources = $type !== null ? [$this->sources->for($type)] : $this->sources->all();

        return collect($sources)
            ->flatMap(fn ($source) => $source->documents($from, $to)->all())
            ->reject(fn (SourceDocument $document) => $journaled->has($document->key()))
            ->sortBy(fn (SourceDocument $document) => [$document->date->getTimestamp(), $document->type->value, $document->id])
            ->values();
    }

    /** Satu dokumen sumber yang belum dijurnal, dicari dari kuncinya ("jenis:id"). */
    public function find(string $key): ?SourceDocument
    {
        [$type, $id] = array_pad(explode(':', $key, 2), 2, null);
        $type = JournalSourceType::tryFrom((string) $type);

        if ($type === null || ! ctype_digit((string) $id)) {
            return null;
        }

        return $this->list($type)->first(fn (SourceDocument $document) => $document->id === (int) $id);
    }

    /**
     * Jumlah dokumen belum dijurnal per bulan lalu per jenis.
     *
     * @return array<string, array<string, int>> bulan => jenis => jumlah
     */
    public function counts(): array
    {
        $counts = [];

        foreach ($this->list() as $document) {
            $counts[$document->period()][$document->type->value] = ($counts[$document->period()][$document->type->value] ?? 0) + 1;
        }

        krsort($counts);

        return $counts;
    }
}
