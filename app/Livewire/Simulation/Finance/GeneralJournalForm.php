<?php

namespace App\Livewire\Simulation\Finance;

use App\Actions\Simulation\Finance\FinanceRules;
use App\Actions\Simulation\Ledger\SaveGeneralJournal;
use App\Actions\Simulation\Ledger\SubmitGeneralJournal;
use App\Enums\AccountType;
use App\Enums\JournalKind;
use App\Enums\JournalStatus;
use App\Enums\SimAbility;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimAccount;
use App\Models\Simulation\SimCostCenter;
use App\Models\Simulation\SimJournal;
use App\Models\SimWorkspace;
use App\Simulation\Ledger\AccountingPeriods;
use App\Simulation\Ledger\GeneralJournalCase;
use App\Simulation\Ledger\GeneralJournalCases;
use App\Simulation\Ledger\LedgerAccess;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Formulir jurnal umum (rancangan 20 bagian B): tanggal, keterangan, dokumen pendukung, dan baris debit-kredit
 * yang harus seimbang. Bisa disusun dari kasus latihan paket (memo transaksi tanpa dokumen di aplikasi);
 * akun debit/kredit tetap ditentukan mahasiswa.
 */
class GeneralJournalForm extends Component
{
    use InteractsWithSimulation;

    #[Locked]
    public ?int $journalId = null;

    #[Url(as: 'kasus')]
    public string $caseKey = '';

    public string $journalDate = '';

    public string $description = '';

    public string $supportNote = '';

    /** @var list<array{account_id: string, cost_center_id: string, debit: string, credit: string, description: string}> */
    public array $rows = [];

    public function mount(SimWorkspace $workspace, ?int $journal = null): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        abort_unless(LedgerAccess::canOpen(), 403, 'Halaman ini untuk Bagian Keuangan dan Pemberi Persetujuan (U-05B).');
        abort_unless(LedgerAccess::allows(SimAbility::ManageJournals), 403, 'Jurnal umum disusun oleh peran Bagian Keuangan.');
        abort_if((new AccountingPeriods)->openingDate() === null, 404);

        if ($journal !== null) {
            $model = SimJournal::query()->with('lines')->findOrFail($journal);

            if ($model->kind !== JournalKind::General || $model->status !== JournalStatus::Draft) {
                $this->redirectRoute('sim.finance.journal', [$workspace, $model->id], navigate: true);

                return;
            }

            $this->journalId = $model->id;
            $this->journalDate = $model->journal_date->toDateString();
            $this->description = $model->description;
            $this->supportNote = (string) $model->support_note;
            $this->rows = $model->lines->map(fn ($line) => [
                'account_id' => (string) $line->sim_account_id,
                'cost_center_id' => (string) $line->sim_cost_center_id,
                'debit' => (float) $line->debit > 0 ? (string) (float) $line->debit : '',
                'credit' => (float) $line->credit > 0 ? (string) (float) $line->credit : '',
                'description' => (string) $line->description,
            ])->all();

            return;
        }

        $case = $this->case();
        $this->journalDate = ($case?->date ?? now())->toDateString();
        $this->description = $case?->title ?? '';
        $this->supportNote = $case !== null ? "Dokumen tiruan {$case->document}" : '';
        $this->rows = [self::emptyRow(), self::emptyRow()];
    }

    /** @return array{account_id: string, cost_center_id: string, debit: string, credit: string, description: string} */
    private static function emptyRow(): array
    {
        return ['account_id' => '', 'cost_center_id' => '', 'debit' => '', 'credit' => '', 'description' => ''];
    }

    public function addRow(): void
    {
        if (count($this->rows) < 20) {
            $this->rows[] = self::emptyRow();
        }
    }

    public function removeRow(int $index): void
    {
        if (count($this->rows) > 2 && isset($this->rows[$index])) {
            unset($this->rows[$index]);
            $this->rows = array_values($this->rows);
        }
    }

    public function save(bool $andSubmit = false): void
    {
        $save = app(SaveGeneralJournal::class);
        $submit = app(SubmitGeneralJournal::class);

        $this->validate([
            'journalDate' => ['required', 'date_format:Y-m-d'],
            'description' => ['required', 'string', 'min:5', 'max:255'],
            'supportNote' => ['nullable', 'string', 'max:255'],
            'rows.*.debit' => ['nullable', 'numeric', 'min:0', 'max:1000000000'],
            'rows.*.credit' => ['nullable', 'numeric', 'min:0', 'max:1000000000'],
            'rows.*.description' => ['nullable', 'string', 'max:255'],
        ], attributes: [
            'journalDate' => 'tanggal jurnal', 'description' => 'keterangan', 'supportNote' => 'dokumen pendukung',
            'rows.*.debit' => 'debit', 'rows.*.credit' => 'kredit', 'rows.*.description' => 'keterangan baris',
        ]);

        $journal = $this->attempt(function () use ($save, $submit, $andSubmit): SimJournal {
            $journal = $save->handle($this->journalId !== null ? SimJournal::query()->findOrFail($this->journalId) : null, [
                'journal_date' => $this->journalDate,
                'description' => $this->description,
                'support_note' => $this->supportNote,
                'lines' => $this->rows,
            ]);
            $this->journalId = $journal->id;

            return $andSubmit ? $submit->handle($journal) : $journal;
        });

        if ($journal instanceof SimJournal) {
            Flux::toast($andSubmit
                ? "Jurnal umum {$journal->journal_number} diajukan ke Pemberi Persetujuan."
                : 'Draf jurnal umum disimpan. Ajukan bila barisnya sudah benar.', variant: 'success');
            $this->redirectRoute('sim.finance.journal', [$this->workspace, $journal->id], navigate: true);
        }
    }

    private function case(): ?GeneralJournalCase
    {
        return collect(GeneralJournalCases::for($this->workspace))->firstWhere('key', $this->caseKey);
    }

    public function render(): View
    {
        $accounts = SimAccount::query()->where('is_active', true)->orderBy('code')->get();
        $types = $accounts->mapWithKeys(fn (SimAccount $account) => [$account->id => $account->type])->all();
        $debit = 0.0;
        $credit = 0.0;
        foreach ($this->rows as $row) {
            $debit += is_numeric($row['debit']) ? FinanceRules::money($row['debit']) : 0.0;
            $credit += is_numeric($row['credit']) ? FinanceRules::money($row['credit']) : 0.0;
        }

        return $this->simView('livewire.simulation.finance.general-journal-form', $this->journalId !== null ? 'Ubah draf jurnal umum' : 'Susun jurnal umum', [
            'accountGroups' => $accounts->groupBy(fn (SimAccount $account) => $account->type->label()),
            'centers' => SimCostCenter::query()->where('is_active', true)->orderBy('code')->get(),
            'withCenter' => collect($types)->map(fn (AccountType $type) => ! $type->isBalanceSheet())->all(),
            'totalDebit' => round($debit, 2),
            'totalCredit' => round($credit, 2),
            'case' => $this->journalId === null ? $this->case() : null,
            'periods' => new AccountingPeriods,
        ]);
    }
}
