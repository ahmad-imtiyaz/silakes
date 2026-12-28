<?php

namespace App\Livewire\Simulation\Finance;

use App\Actions\Simulation\Finance\FinalizeReconciliation;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Livewire\Simulation\Billing\BillIndex;
use App\Models\Simulation\SimBill;
use App\Models\Simulation\SimReconciliation;
use App\Models\SimWorkspace;
use App\Simulation\Finance\FinanceAccess;
use App\Simulation\Finance\FinanceReports;
use App\Simulation\Finance\ReconciliationChecker;
use App\Simulation\Finance\ReconciliationFinding;
use Carbon\CarbonImmutable;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Menu "Rekonsiliasi & Laporan" (dokumen Bu Arum: "Cocokkan kasir, tagihan, dan pembayaran serta
 * periksa transaksi ganda atau kosong"; keluaran laporan rekonsiliasi, ringkasan realisasi
 * anggaran, dan biaya per unit layanan). Angka layar, cetak, dan ekspor dari FinanceReports.
 */
class ReconciliationIndex extends Component
{
    use InteractsWithSimulation;

    #[Url(as: 'tab')]
    public string $tab = 'rekonsiliasi';

    #[Url(as: 'mulai')]
    public string $start = '';

    #[Url(as: 'sampai')]
    public string $end = '';

    public string $notes = '';

    public function mount(SimWorkspace $workspace): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        abort_unless(FinanceAccess::canReconcile(), 403, 'Halaman ini untuk Bagian Keuangan dan Kasir (U-05B).');

        if (! array_key_exists($this->tab, FinanceAccess::reports())) {
            $this->tab = 'rekonsiliasi';
        }

        if ($this->start === '' || $this->end === '') {
            [$this->start, $this->end] = self::defaultPeriod();
        }
    }

    /** @return array{0: string, 1: string} */
    public static function defaultPeriod(): array
    {
        return [now()->startOfMonth()->toDateString(), now()->toDateString()];
    }

    /**
     * Periode dari isian; bila tidak sah dipakai bulan berjalan beserta pesan kesalahannya.
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable, 2: ?string}
     */
    public static function resolvePeriod(string $start, string $end): array
    {
        try {
            [$from, $to] = FinalizeReconciliation::period($start, $end);

            return [$from, $to, null];
        } catch (BusinessRuleException $e) {
            [$defaultStart, $defaultEnd] = self::defaultPeriod();

            return [CarbonImmutable::parse($defaultStart), CarbonImmutable::parse($defaultEnd), $e->getMessage().' Ditampilkan bulan berjalan.'];
        }
    }

    public function thisMonth(): void
    {
        [$this->start, $this->end] = self::defaultPeriod();
    }

    public function lastMonth(): void
    {
        $month = now()->subMonthNoOverflow();
        $this->start = $month->copy()->startOfMonth()->toDateString();
        $this->end = $month->copy()->endOfMonth()->toDateString();
    }

    public function openFinalize(): void
    {
        $this->notes = '';
        $this->resetValidation();
        Flux::modal('finalize-reconciliation')->show();
    }

    public function finalize(FinalizeReconciliation $finalize): void
    {
        $this->validate(['notes' => ['nullable', 'string', 'max:1000']], attributes: ['notes' => 'catatan tindak lanjut']);

        $reconciliation = $this->attempt(fn () => $finalize->handle($this->start, $this->end, $this->notes));

        if ($reconciliation instanceof SimReconciliation) {
            Flux::modal('finalize-reconciliation')->close();
            Flux::toast("Berita rekonsiliasi {$reconciliation->reconciliation_number} difinalisasi.", variant: 'success');
        }
    }

    public function render(FinanceReports $reports, ReconciliationChecker $checker): View
    {
        [$from, $to, $periodError] = self::resolvePeriod($this->start, $this->end);
        $isReconciliation = $this->tab === 'rekonsiliasi';
        $result = $isReconciliation ? $checker->check($from, $to) : null;

        // Nomor tagihan di temuan ditautkan ke halaman tagihan bila peran boleh membukanya.
        $billLinks = [];
        if ($result !== null && BillIndex::canOpen()) {
            $refs = collect($result->findings)->flatMap(fn (ReconciliationFinding $finding) => $finding->refs)->unique()->values();
            $billLinks = SimBill::query()->whereIn('bill_number', $refs)->pluck('id', 'bill_number')->all();
        }

        return $this->simView('livewire.simulation.finance.reconciliation-index', 'Rekonsiliasi & Laporan', [
            'tabs' => FinanceAccess::reports(),
            'table' => $reports->build($this->tab, $from, $to),
            'result' => $result,
            'from' => $from,
            'to' => $to,
            'periodError' => $periodError,
            'billLinks' => $billLinks,
            'history' => $isReconciliation ? SimReconciliation::query()->with('preparer:id,name')->latest('id')->limit(10)->get() : collect(),
            'canFinalize' => FinanceAccess::allows(SimAbility::ManageReconciliation),
            'titles' => ReconciliationFinding::TITLES,
        ]);
    }
}
