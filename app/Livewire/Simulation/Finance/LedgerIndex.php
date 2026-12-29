<?php

namespace App\Livewire\Simulation\Finance;

use App\Enums\JournalAccountKey;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimAccount;
use App\Models\Simulation\SimCostCenter;
use App\Models\Simulation\SimJournalMapping;
use App\Models\SimWorkspace;
use App\Simulation\Ledger\AccountingPeriods;
use App\Simulation\Ledger\AccountLedgerRow;
use App\Simulation\Ledger\JournalSourceLinks;
use App\Simulation\Ledger\Ledger;
use App\Simulation\Ledger\LedgerAccess;
use App\Simulation\Ledger\LedgerReports;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Menu "Buku Besar" (rancangan 20 bagian C): buku besar satu akun per bulan (saldo awal, mutasi, saldo berjalan,
 * saringan pusat biaya) dan neraca saldo per bulan. Hanya jurnal terposting yang dihitung.
 */
class LedgerIndex extends Component
{
    use InteractsWithSimulation;

    public const TABS = ['buku-besar' => 'Buku besar per akun', 'neraca-saldo' => 'Neraca saldo'];

    #[Url(as: 'tab')]
    public string $tab = 'buku-besar';

    #[Url(as: 'periode')]
    public string $period = '';

    #[Url(as: 'akun')]
    public string $accountId = '';

    #[Url(as: 'pusat')]
    public string $centerId = '';

    public function mount(SimWorkspace $workspace): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        abort_unless(LedgerAccess::canOpen(), 403, 'Halaman ini untuk Bagian Keuangan dan Pemberi Persetujuan (U-05B).');

        if (! array_key_exists($this->tab, self::TABS)) {
            $this->tab = 'buku-besar';
        }

        $months = (new AccountingPeriods)->months();
        if (! in_array($this->period, $months, true)) {
            $this->period = $months[0] ?? now()->format('Y-m');
        }

        if ($this->accountId === '' || SimAccount::withTrashed()->find((int) $this->accountId) === null) {
            $cash = SimJournalMapping::query()->where('key', JournalAccountKey::Cash->value)->value('sim_account_id');
            $this->accountId = (string) ($cash ?? SimAccount::query()->orderBy('code')->value('id') ?? '');
        }
    }

    public function updatedAccountId(): void
    {
        $this->centerId = '';
    }

    public function openAccount(int $id): void
    {
        $this->accountId = (string) $id;
        $this->centerId = '';
        $this->tab = 'buku-besar';
    }

    public function render(Ledger $ledger, LedgerReports $reports): View
    {
        $periods = new AccountingPeriods;
        $ready = $periods->openingDate() !== null;
        $data = [
            'ready' => $ready,
            'months' => collect($periods->months())->mapWithKeys(fn (string $month) => [$month => LedgerReports::monthLabel($month)])->all(),
            'closed' => $ready && $periods->isClosed($this->period),
        ];

        if ($ready && $this->tab === 'buku-besar') {
            $account = SimAccount::withTrashed()->find((int) $this->accountId);
            $withCenter = $account !== null && ! $account->type->isBalanceSheet();
            $center = $withCenter && $this->centerId !== '' ? SimCostCenter::withTrashed()->find((int) $this->centerId) : null;
            $book = $account !== null ? $ledger->accountLedger($account, $this->period, $center) : null;

            $data += [
                'account' => $account,
                'book' => $book,
                'withCenter' => $withCenter,
                'accountGroups' => SimAccount::query()->orderBy('code')->get()->groupBy(fn (SimAccount $a) => $a->type->label()),
                'centers' => SimCostCenter::query()->orderBy('code')->get(),
                'sourceLinks' => $book !== null ? JournalSourceLinks::for($this->workspace, array_map(fn (AccountLedgerRow $row) => $row->journal, $book->rows)) : [],
            ];
        } elseif ($ready) {
            $data['balance'] = $ledger->trialBalance($this->period);
        }

        return $this->simView('livewire.simulation.finance.ledger-index', 'Buku Besar', $data);
    }
}
