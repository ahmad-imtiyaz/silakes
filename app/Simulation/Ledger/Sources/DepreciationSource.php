<?php

namespace App\Simulation\Ledger\Sources;

use App\Enums\JournalAccountKey;
use App\Enums\JournalSourceType;
use App\Models\Simulation\SimDepreciationRun;
use App\Simulation\Ledger\JournalAccounts;
use App\Simulation\Ledger\LineGroups;
use App\Simulation\Ledger\SourceDocument;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Penetapan penyusutan PSY- (U-05C): Dr Beban penyusutan per pusat biaya aset, Cr Akumulasi penyusutan.
 * Tanggal dokumen = hari terakhir bulan penyusutan.
 */
final class DepreciationSource implements JournalSource
{
    public function type(): JournalSourceType
    {
        return JournalSourceType::Depreciation;
    }

    public function documents(?CarbonImmutable $from, ?CarbonImmutable $to): Collection
    {
        return SimDepreciationRun::query()
            ->with('lines')
            ->orderBy('period')->orderBy('id')
            ->get()
            ->map(fn (SimDepreciationRun $run) => new SourceDocument(
                $this->type(),
                $run->id,
                $run->run_number,
                CarbonImmutable::instance($run->period)->endOfMonth()->startOfDay(),
                "Penyusutan aset {$run->period->translatedFormat('F Y')} ({$run->run_number}, {$run->asset_count} aset)",
                round((float) $run->total, 2),
                $run,
            ))
            ->filter(fn (SourceDocument $document) => $document->amount > 0
                && ($from === null || $document->date->gte($from))
                && ($to === null || $document->date->lt($to)))
            ->values();
    }

    public function lines(SourceDocument $document, JournalAccounts $accounts): array
    {
        /** @var SimDepreciationRun $run */
        $run = $document->model;
        $expense = $accounts->id(JournalAccountKey::DepreciationExpense);
        $groups = new LineGroups;

        foreach ($run->lines as $line) {
            $groups->debit($expense, (float) $line->amount, $line->sim_cost_center_id);
        }

        return $groups->credit($accounts->id(JournalAccountKey::AccumulatedDepreciation), $document->amount)->drafts($run->run_number);
    }
}
