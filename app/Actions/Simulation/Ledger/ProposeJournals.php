<?php

namespace App\Actions\Simulation\Ledger;

use App\Enums\JournalKind;
use App\Enums\JournalSourceType;
use App\Enums\JournalStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Simulation\Ledger\AccountingPeriods;
use App\Simulation\Ledger\JournalAccounts;
use App\Simulation\Ledger\JournalWriter;
use App\Simulation\Ledger\PendingDocuments;
use App\Simulation\Ledger\ProposalResult;
use App\Simulation\Ledger\SourceDocument;
use App\Simulation\Ledger\SourceRegistry;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Bagian Keuangan menarik dokumen sumber yang belum dijurnal menjadi usulan jurnal (✅ Keputusan 1 rancangan 20):
 * debit/kredit dari pemetaan akun, tanggal = tanggal dokumen (atau awal bulan terbuka berikutnya bila bulannya
 * sudah ditutup, ditandai terlambat). Dokumen yang pemasangan akunnya belum lengkap dilewati dan dilaporkan.
 */
class ProposeJournals
{
    public function __construct(
        private SimContext $sim,
        private SourceRegistry $sources,
        private JournalWriter $writer,
    ) {}

    /**
     * @param  list<string>|null  $keys  kunci dokumen tertentu ("jenis:id"); null = semua dokumen yang tersaring
     */
    public function handle(?JournalSourceType $type = null, ?string $period = null, ?array $keys = null): ProposalResult
    {
        $this->sim->authorize(SimAbility::ManageJournals);
        $periods = new AccountingPeriods;

        if ($periods->openingDate() === null) {
            throw new BusinessRuleException('Paket data ruang ini belum memuat saldo awal jurnal. Minta dosen memuat ulang paket data.');
        }

        return DB::transaction(function () use ($type, $period, $keys, $periods): ProposalResult {
            $documents = (new PendingDocuments($this->sources, $periods))->list($type, $period);

            if ($keys !== null) {
                $documents = $documents->filter(fn (SourceDocument $document) => in_array($document->key(), $keys, true))->values();
            }

            if ($documents->isEmpty()) {
                throw new BusinessRuleException('Tidak ada dokumen sumber yang belum dijurnal untuk pilihan ini.');
            }

            $accounts = new JournalAccounts;
            $created = [];
            $problems = [];

            foreach ($documents as $document) {
                try {
                    $lines = $this->sources->for($document->type)->lines($document, $accounts);
                    $this->writer->assertBalanced($lines, "Usulan {$document->number}");
                } catch (BusinessRuleException $exception) {
                    $problems[] = "{$document->number}: {$exception->getMessage()}";

                    continue;
                }

                [$date, $late] = $periods->postingDate($document->date);
                $created[] = $this->writer->create([
                    'journal_date' => $date->toDateString(),
                    'period' => $date->format('Y-m'),
                    'kind' => JournalKind::Auto,
                    'status' => JournalStatus::Proposed,
                    'source_type' => $document->type,
                    'source_id' => $document->id,
                    'source_number' => $document->number,
                    'source_date' => $document->date->toDateString(),
                    'source_key' => $document->key(),
                    'is_late' => $late,
                    'description' => $document->description,
                    'prepared_by' => auth()->id(),
                    'preparer_sim_role' => $this->sim->current->role()?->value,
                ], $lines);
            }

            if ($created !== []) {
                $this->sim->activity->log('journals_proposed', 'Mengusulkan '.count($created).' jurnal dari dokumen sumber', null, [
                    'count' => count($created),
                    'documents' => array_map(fn ($journal) => $journal->source_number, $created),
                    'problems' => $problems,
                ]);
            }

            return new ProposalResult($created, $problems);
        });
    }
}
