<?php

namespace App\Livewire\Simulation\Finance;

use App\Enums\BudgetStatus;
use App\Enums\SimAbility;
use App\Enums\SimRole;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimBudget;
use App\Models\Simulation\SimCostCenter;
use App\Models\SimWorkspace;
use App\Simulation\Finance\BudgetReport;
use App\Simulation\Finance\BudgetRow;
use App\Simulation\Finance\BudgetSummary;
use App\Simulation\Finance\FinanceAccess;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Menu "Rencana Anggaran" (dokumen Bu Arum: "Isi usulan per unit dan periode, volume, harga satuan,
 * sumber dana, serta persetujuan. Tampilkan pagu, komitmen pesanan, realisasi, dan sisa anggaran").
 */
class BudgetIndex extends Component
{
    use InteractsWithSimulation;

    public const TABS = ['ringkasan' => 'Ringkasan realisasi', 'usulan' => 'Usulan anggaran'];

    #[Url(as: 'tab')]
    public string $tab = 'ringkasan';

    #[Url(as: 'tahun')]
    public string $year = '';

    #[Url(as: 'pusat')]
    public string $center = '';

    #[Url(as: 'status')]
    public string $status = '';

    public function mount(SimWorkspace $workspace): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        abort_unless(FinanceAccess::canOpen(), 403, 'Halaman ini untuk peran keuangan (U-05B).');

        if (! array_key_exists($this->tab, self::TABS)) {
            $this->tab = 'ringkasan';
        }

        if (! ctype_digit($this->year)) {
            $this->year = (string) now()->year;
        }
    }

    /** Ringkasan satu tahun, disaring pusat biaya (dipakai juga oleh halaman cetak). */
    public static function summary(int $year, string $center): BudgetSummary
    {
        $summary = app(BudgetReport::class)->forYear($year);

        if ($center === '') {
            return $summary;
        }

        return new BudgetSummary($year, array_values(array_filter($summary->rows, fn (BudgetRow $row) => (string) $row->costCenter?->id === $center)));
    }

    public function render(BudgetReport $report): View
    {
        $year = (int) $this->year;
        $budgets = SimBudget::query()->with(['costCenter', 'lines', 'proposer:id,name'])
            ->where('fiscal_year', $year)
            ->when($this->center !== '', fn ($q) => $q->where('sim_cost_center_id', (int) $this->center))
            ->when($this->status !== '', fn ($q) => $q->where('status', $this->status))
            ->orderByDesc('id')
            ->get();

        return $this->simView('livewire.simulation.finance.budget-index', 'Rencana Anggaran', [
            'summary' => self::summary($year, $this->center),
            'budgets' => $budgets,
            'years' => $report->years(),
            'centers' => SimCostCenter::query()->orderBy('code')->get(),
            'statuses' => BudgetStatus::cases(),
            'waiting' => SimBudget::query()->where('status', BudgetStatus::Submitted->value)->count(),
            'canPropose' => FinanceAccess::allows(SimAbility::ProposeBudget),
            'canApprove' => FinanceAccess::allows(SimAbility::ApproveFinance),
            'roleLabels' => collect(SimRole::cases())->mapWithKeys(fn (SimRole $role) => [$role->value => $role->label()])->all(),
        ]);
    }
}
