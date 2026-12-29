<?php

namespace App\Actions\Simulation\Ledger;

use App\Actions\Simulation\Finance\FinanceRules;
use App\Enums\JournalKind;
use App\Enums\JournalStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimJournal;
use App\Simulation\Ledger\AccountingPeriods;
use App\Simulation\Ledger\JournalLineDraft;
use App\Simulation\Ledger\JournalWriter;
use App\Simulation\Ledger\Ledger;
use App\Simulation\SimContext;
use Carbon\CarbonImmutable;
use Carbon\Exceptions\InvalidFormatException;
use Illuminate\Support\Facades\DB;

/**
 * Bagian Keuangan mengajukan jurnal balik untuk jurnal terposting yang salah (AGENT.md §2.6: data final tidak
 * diubah, koreksinya transaksi koreksi). Semua baris dibalik sisinya, bertanggal di bulan terbuka, wajib
 * beralasan, dan baru berlaku setelah disetujui Pemberi Persetujuan. Saldo awal dan jurnal balik tidak bisa dibalik.
 */
class RequestJournalReversal
{
    public function __construct(private SimContext $sim, private JournalWriter $writer) {}

    public function handle(SimJournal $journal, ?string $reason, ?string $date = null): SimJournal
    {
        $this->sim->authorize(SimAbility::ManageJournals);
        $this->sim->assertInWorkspace($journal);
        $reason = FinanceRules::reason($reason, 'jurnal balik');

        try {
            $date = $date !== null && $date !== '' ? CarbonImmutable::createFromFormat('!Y-m-d', $date) : CarbonImmutable::today();
        } catch (InvalidFormatException) {
            throw new BusinessRuleException('Isi tanggal jurnal balik.');
        }

        (new AccountingPeriods)->assertOpenDate($date);

        return DB::transaction(function () use ($journal, $reason, $date): SimJournal {
            $journal = SimJournal::query()->with('lines')->lockForUpdate()->findOrFail($journal->id);

            if (! Ledger::reversible($journal)) {
                throw new BusinessRuleException("Jurnal {$journal->label()} tidak bisa dibalik: hanya jurnal terposting dari dokumen sumber atau jurnal umum yang belum pernah dibalik.");
            }

            $pending = SimJournal::query()->where('reverses_journal_id', $journal->id)->where('status', JournalStatus::Submitted->value)->first();
            if ($pending !== null) {
                throw new BusinessRuleException("Jurnal balik {$pending->journal_number} untuk {$journal->journal_number} masih menunggu persetujuan.");
            }

            $reversal = $this->writer->create([
                'journal_number' => $this->writer->number($this->sim->workspace()),
                'journal_date' => $date->toDateString(),
                'period' => $date->format('Y-m'),
                'kind' => JournalKind::Reversal,
                'status' => JournalStatus::Submitted,
                'source_type' => $journal->source_type,
                'source_id' => $journal->source_id,
                'source_number' => $journal->source_number,
                'source_date' => $journal->source_date?->toDateString(),
                'description' => "Jurnal balik {$journal->journal_number}: {$journal->description}",
                'reverses_journal_id' => $journal->id,
                'reason' => $reason,
                'prepared_by' => auth()->id(),
                'preparer_sim_role' => $this->sim->current->role()?->value,
                'submitted_at' => now(),
            ], $journal->lines->map(fn ($line) => JournalLineDraft::fromLine($line)->swapped())->all());

            $this->sim->activity->log('journal_reversal_requested', "Mengajukan jurnal balik {$reversal->journal_number} untuk {$journal->journal_number}: {$reason}", $reversal, [
                'journal_number' => $reversal->journal_number,
                'reverses' => $journal->journal_number,
                'reason' => $reason,
            ]);

            return $reversal;
        });
    }
}
