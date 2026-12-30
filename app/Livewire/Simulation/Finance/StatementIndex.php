<?php

namespace App\Livewire\Simulation\Finance;

use App\Actions\Simulation\Ledger\DecideFinancialStatements;
use App\Actions\Simulation\Ledger\SubmitFinancialStatements;
use App\Enums\AccountingPeriodStatus;
use App\Enums\SimAbility;
use App\Enums\SimRole;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimAccountingPeriod;
use App\Models\SimWorkspace;
use App\Simulation\Finance\FinanceCheck;
use App\Simulation\Ledger\AccountingPeriods;
use App\Simulation\Ledger\LedgerReports;
use App\Simulation\Ledger\Statements\FinancialStatements;
use App\Simulation\Ledger\Statements\StatementAccess;
use App\Simulation\Ledger\Statements\StatementChecks;
use App\Simulation\Ledger\Statements\StatementReports;
use App\Simulation\Ledger\Statements\StatementSet;
use Carbon\CarbonImmutable;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Menu "Laporan Keuangan" (rancangan 20 bagian D): pilih bulan → empat laporan (neraca saldo, laba rugi, neraca,
 * arus kas) dari buku besar + pemeriksaan LK-1–LK-8 → Bagian Keuangan mengajukan (catatan wajib untuk peringatan) →
 * Pemberi Persetujuan menetapkan (tutup buku, angka dibekukan LKB-) atau mengembalikan.
 */
class StatementIndex extends Component
{
    use InteractsWithSimulation;

    #[Url(as: 'bulan')]
    public string $month = '';

    #[Url(as: 'tab')]
    public string $tab = 'neraca-saldo';

    /** @var array<string, string> kode pemeriksaan => catatan */
    public array $notes = [];

    public string $decisionNote = '';

    public function mount(SimWorkspace $workspace): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        abort_unless(StatementAccess::canOpen(), 403, 'Halaman ini untuk Bagian Keuangan, Pemberi Persetujuan, dan Pimpinan (U-05B).');

        if (! array_key_exists($this->tab, StatementReports::KEYS)) {
            $this->tab = 'neraca-saldo';
        }

        $months = (new AccountingPeriods)->months();
        if (! in_array($this->month, $months, true)) {
            $this->month = self::defaultMonth($months);
        }
    }

    /**
     * Bawaan: bulan tertua yang sudah berakhir dan belum ditetapkan (giliran tutup buku), atau bulan berjalan.
     *
     * @param  list<string>  $months  terbaru di depan
     */
    public static function defaultMonth(array $months): string
    {
        $closed = SimAccountingPeriod::query()->where('status', AccountingPeriodStatus::Closed->value)->pluck('period')->all();
        $current = now()->format('Y-m');

        foreach (array_reverse($months) as $month) {
            if ($month < $current && ! in_array($month, $closed, true)) {
                return $month;
            }
        }

        return $months[0] ?? '';
    }

    public function updatedMonth(): void
    {
        $this->notes = [];
        $this->resetValidation();
    }

    public function submit(SubmitFinancialStatements $submit): void
    {
        $this->validate(['notes.*' => ['nullable', 'string', 'max:500']]);

        $row = $this->attempt(fn () => $submit->handle($this->month, $this->notes));

        if ($row instanceof SimAccountingPeriod) {
            Flux::toast('Laporan keuangan '.LedgerReports::monthLabel($this->month).' diajukan ke Pemberi Persetujuan. Selama diajukan, jurnal bulan itu ditahan.', variant: 'success');
        }
    }

    public function openDecision(string $name): void
    {
        $this->resetValidation();
        $this->decisionNote = '';
        Flux::modal($name)->show();
    }

    public function approve(DecideFinancialStatements $decide): void
    {
        $this->validate(['decisionNote' => ['nullable', 'string', 'max:500']]);

        $row = $this->attempt(fn () => $decide->handle($this->month, true, $this->decisionNote));

        if ($row instanceof SimAccountingPeriod) {
            Flux::modal('approve-statements')->close();
            Flux::toast("Laporan ditetapkan sebagai {$row->statement_number}. Buku bulan itu ditutup; jurnal sesudahnya masuk bulan terbuka berikutnya.", variant: 'success');
        }
    }

    public function returnStatements(DecideFinancialStatements $decide): void
    {
        $this->validate(['decisionNote' => ['required', 'string', 'min:5', 'max:500']], attributes: ['decisionNote' => 'alasan pengembalian']);

        if ($this->attempt(fn () => $decide->handle($this->month, false, $this->decisionNote)) instanceof SimAccountingPeriod) {
            Flux::modal('return-statements')->close();
            Flux::toast('Laporan keuangan dikembalikan ke Bagian Keuangan.', variant: 'success');
        }
    }

    public function render(FinancialStatements $statements, StatementChecks $checker, StatementReports $reports): View
    {
        $periods = new AccountingPeriods;
        $months = $periods->months();
        $ready = $months !== [] && $this->month !== '';
        $row = $ready ? SimAccountingPeriod::query()->where('period', $this->month)->first() : null;
        $status = $row?->status ?? AccountingPeriodStatus::Open;
        $frozen = $row !== null && $status !== AccountingPeriodStatus::Open && is_array($row->statements) && $row->statements !== [];
        $current = $this->month >= now()->format('Y-m');

        $set = null;
        $checks = [];
        if ($ready) {
            $set = $frozen ? StatementSet::fromArray((array) $row->statements) : $statements->for($this->month);
            $checks = $frozen ? FinanceCheck::listFrom($row->checks) : $checker->for($set);
        }

        $statusLabel = match (true) {
            $status === AccountingPeriodStatus::Closed => 'Ditetapkan',
            $status === AccountingPeriodStatus::Submitted => 'Diajukan, menunggu penetapan',
            $current => 'Sementara (bulan berjalan)',
            default => 'Terbuka (belum ditetapkan)',
        };

        $blocking = collect($checks)->contains(fn (FinanceCheck $check) => $check->blocks());

        return $this->simView('livewire.simulation.finance.statement-index', 'Laporan Keuangan', [
            'ready' => $ready,
            'months' => collect($months)->mapWithKeys(fn (string $month) => [$month => LedgerReports::monthLabel($month)])->all(),
            'row' => $row,
            'status' => $status,
            'statusLabel' => $statusLabel,
            'current' => $current,
            'set' => $set,
            'checks' => $checks,
            'blocking' => $blocking,
            'table' => $set !== null ? $reports->table($this->tab, $set, $row?->statement_number, $statusLabel) : null,
            'canSubmit' => StatementAccess::allows(SimAbility::ManageJournals) && $ready && ! $current && $status === AccountingPeriodStatus::Open,
            'canDecide' => StatementAccess::allows(SimAbility::CloseBooks) && $status === AccountingPeriodStatus::Submitted,
            'finals' => SimAccountingPeriod::query()->where('status', AccountingPeriodStatus::Closed->value)->orderByDesc('period')->get(),
            'roles' => [
                'submitter' => SimRole::tryFrom((string) $row?->submitter_sim_role)?->label(),
                'decider' => SimRole::tryFrom((string) $row?->decider_sim_role)?->label(),
            ],
            'monthStart' => $ready ? CarbonImmutable::createFromFormat('!Y-m', $this->month) : null,
        ]);
    }
}
