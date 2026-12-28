<?php

namespace App\Livewire\Simulation\Finance;

use App\Actions\Simulation\Finance\DecideBudget;
use App\Actions\Simulation\Finance\SaveBudget;
use App\Actions\Simulation\Finance\SubmitBudget;
use App\Enums\AccountType;
use App\Enums\BudgetStatus;
use App\Enums\FundingSource;
use App\Enums\SimAbility;
use App\Enums\SimRole;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimAccount;
use App\Models\Simulation\SimBudget;
use App\Models\Simulation\SimBudgetLine;
use App\Models\Simulation\SimCostCenter;
use App\Models\SimWorkspace;
use App\Simulation\Finance\BudgetReport;
use App\Simulation\Finance\BudgetRow;
use App\Simulation\Finance\FinanceAccess;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Satu usulan anggaran: baris akun × volume × harga satuan + sumber dana. Draf bisa diubah dan
 * diajukan oleh Unit Pemakai/Bagian Keuangan; Pemberi Persetujuan menyetujui atau menolak.
 * Halaman yang sama dipakai untuk menyusun usulan baru (tanpa nomor).
 */
class BudgetShow extends Component
{
    use InteractsWithSimulation;

    #[Locked]
    public ?int $budgetId = null;

    public string $costCenter = '';

    public string $fiscalYear = '';

    public string $notes = '';

    /** @var list<array{sim_account_id: string, description: string, volume: string, unit: string, unit_price: string, funding_source: string}> */
    public array $lines = [];

    public string $decisionNote = '';

    public function mount(SimWorkspace $workspace, ?int $budget = null): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        abort_unless(FinanceAccess::canOpen(), 403, 'Halaman ini untuk peran keuangan (U-05B).');

        if ($budget === null) {
            abort_unless(FinanceAccess::allows(SimAbility::ProposeBudget), 403, 'Usulan anggaran disusun oleh Unit Pemakai atau Bagian Keuangan.');
            $this->fiscalYear = (string) now()->year;
            $this->lines = [$this->blankLine()];

            return;
        }

        $this->budgetId = SimBudget::query()->findOrFail($budget)->id;
        $this->fillForm();
    }

    private function fillForm(): void
    {
        $budget = $this->budget();
        $this->costCenter = (string) $budget->sim_cost_center_id;
        $this->fiscalYear = (string) $budget->fiscal_year;
        $this->notes = (string) $budget->notes;
        $this->lines = array_values($budget->lines->map(fn (SimBudgetLine $line) => [
            'sim_account_id' => (string) $line->sim_account_id,
            'description' => $line->description,
            'volume' => (string) (float) $line->volume,
            'unit' => $line->unit,
            'unit_price' => (string) (float) $line->unit_price,
            'funding_source' => $line->funding_source->value,
        ])->all());
    }

    /**
     * @return array{sim_account_id: string, description: string, volume: string, unit: string, unit_price: string, funding_source: string}
     */
    private function blankLine(): array
    {
        return ['sim_account_id' => '', 'description' => '', 'volume' => '', 'unit' => 'bulan', 'unit_price' => '', 'funding_source' => FundingSource::ServiceRevenue->value];
    }

    public function addLine(): void
    {
        $this->lines[] = $this->blankLine();
    }

    public function removeLine(int $index): void
    {
        $this->lines = array_values(array_filter($this->lines, fn (int $key): bool => $key !== $index, ARRAY_FILTER_USE_KEY));

        if ($this->lines === []) {
            $this->lines = [$this->blankLine()];
        }
    }

    public function save(SaveBudget $save): void
    {
        $budget = $this->persist($save);

        if ($budget instanceof SimBudget) {
            Flux::toast("Usulan {$budget->budget_number} disimpan sebagai draf.", variant: 'success');

            if ($this->budgetId === null) {
                $this->redirectRoute('sim.finance.budget', [$this->workspace, $budget->id], navigate: true);
            }
        }
    }

    public function submit(SaveBudget $save, SubmitBudget $submit): void
    {
        $budget = $this->persist($save);

        if (! $budget instanceof SimBudget) {
            return;
        }

        if ($this->attempt(fn () => $submit->handle($budget)) instanceof SimBudget) {
            Flux::toast("Usulan {$budget->budget_number} diajukan ke Pemberi Persetujuan.", variant: 'success');
            $this->redirectRoute('sim.finance.budget', [$this->workspace, $budget->id], navigate: true);
        }
    }

    private function persist(SaveBudget $save): ?SimBudget
    {
        $this->validate([
            'costCenter' => ['required', 'integer'],
            'fiscalYear' => ['required', 'integer'],
            'notes' => ['nullable', 'string', 'max:500'],
            'lines' => ['required', 'array', 'min:1', 'max:30'],
            'lines.*.sim_account_id' => ['required', 'integer'],
            'lines.*.description' => ['required', 'string', 'max:200'],
            'lines.*.volume' => ['required', 'numeric', 'gt:0', 'max:100000'],
            'lines.*.unit' => ['required', 'string', 'max:30'],
            'lines.*.unit_price' => ['required', 'numeric', 'gt:0', 'max:10000000000'],
            'lines.*.funding_source' => ['required', 'string'],
        ], attributes: [
            'costCenter' => 'pusat biaya', 'fiscalYear' => 'tahun anggaran', 'lines.*.sim_account_id' => 'akun',
            'lines.*.description' => 'uraian', 'lines.*.volume' => 'volume', 'lines.*.unit' => 'satuan',
            'lines.*.unit_price' => 'harga satuan', 'lines.*.funding_source' => 'sumber dana',
        ]);

        return $this->attempt(fn () => $save->handle([
            'sim_cost_center_id' => (int) $this->costCenter,
            'fiscal_year' => (int) $this->fiscalYear,
            'notes' => $this->notes,
            'lines' => $this->lines,
        ], $this->budgetId !== null ? $this->budget() : null));
    }

    public function delete(SaveBudget $save): void
    {
        if ($this->budgetId === null) {
            return;
        }

        $number = $this->budget()->budget_number;

        $deleted = $this->attempt(function () use ($save): bool {
            $save->delete($this->budget());

            return true;
        });

        if ($deleted === true) {
            Flux::toast("Draf {$number} dihapus.", variant: 'success');
            $this->redirectRoute('sim.finance.budgets', [$this->workspace, 'tab' => 'usulan'], navigate: true);
        }
    }

    public function openApprove(): void
    {
        $this->resetValidation();
        $this->decisionNote = '';
        Flux::modal('approve-budget')->show();
    }

    public function openReject(): void
    {
        $this->resetValidation();
        $this->decisionNote = '';
        Flux::modal('reject-budget')->show();
    }

    public function approve(DecideBudget $decide): void
    {
        $this->validate(['decisionNote' => ['nullable', 'string', 'max:500']]);

        if ($this->attempt(fn () => $decide->approve($this->budget(), $this->decisionNote)) instanceof SimBudget) {
            Flux::modal('approve-budget')->close();
            Flux::toast('Usulan disetujui dan menjadi pagu anggaran.', variant: 'success');
        }
    }

    public function reject(DecideBudget $decide): void
    {
        $this->validate(['decisionNote' => ['required', 'string', 'min:5', 'max:500']], attributes: ['decisionNote' => 'alasan penolakan']);

        if ($this->attempt(fn () => $decide->reject($this->budget(), $this->decisionNote)) instanceof SimBudget) {
            Flux::modal('reject-budget')->close();
            Flux::toast('Usulan ditolak. Pengusul bisa menyusun usulan baru.', variant: 'success');
        }
    }

    private function budget(): SimBudget
    {
        return SimBudget::query()->with(['lines.account', 'costCenter', 'proposer:id,name', 'decider:id,name'])->findOrFail($this->budgetId);
    }

    public function render(BudgetReport $report): View
    {
        $budget = $this->budgetId !== null ? $this->budget() : null;
        $status = $budget?->status;
        $canPropose = FinanceAccess::allows(SimAbility::ProposeBudget);
        $canEdit = $canPropose && ($budget === null || $status === BudgetStatus::Draft);

        // Posisi anggaran pusat biaya ini pada tahun usulan, sebagai bahan pertimbangan.
        $context = null;
        if ($budget !== null) {
            $context = array_values(array_filter($report->forYear($budget->fiscal_year)->rows, fn (BudgetRow $row) => $row->costCenter?->id === $budget->sim_cost_center_id));
        }

        $thisYear = (int) now()->year;

        return $this->simView('livewire.simulation.finance.budget-show', $budget ? 'Usulan '.$budget->budget_number : 'Susun usulan anggaran', [
            'budget' => $budget,
            'canEdit' => $canEdit,
            'canDecide' => $status === BudgetStatus::Submitted && FinanceAccess::allows(SimAbility::ApproveFinance),
            'context' => $context,
            'centers' => SimCostCenter::query()->where('is_active', true)->orderBy('code')->get(),
            'accounts' => SimAccount::query()->where('type', AccountType::Expense->value)->where('is_active', true)->orderBy('code')->get(),
            'fundingSources' => FundingSource::cases(),
            'yearOptions' => [$thisYear - 1, $thisYear, $thisYear + 1],
            'draftTotal' => round(array_sum(array_map(fn (array $line) => (float) ($line['volume'] ?: 0) * (float) ($line['unit_price'] ?: 0), $this->lines)), 2),
            'proposerRole' => $budget !== null ? SimRole::tryFrom((string) $budget->proposer_sim_role)?->label() : null,
            'nextStep' => match ($status) {
                null => 'Pilih pusat biaya dan tahun, isi baris belanja (volume × harga satuan, sumber dana), lalu simpan sebagai draf atau langsung ajukan.',
                BudgetStatus::Draft => 'Draf. Periksa baris usulan, lalu ajukan ke Pemberi Persetujuan.',
                BudgetStatus::Submitted => 'Menunggu keputusan Pemberi Persetujuan.',
                BudgetStatus::Approved => 'Disetujui: baris usulan ini menjadi pagu. Perubahan dilakukan lewat usulan baru (anggaran tambahan).',
                BudgetStatus::Rejected => 'Ditolak. Usulan ini tidak bisa diubah; susun usulan baru bila perlu.',
            },
        ]);
    }
}
