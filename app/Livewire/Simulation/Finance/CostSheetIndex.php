<?php

namespace App\Livewire\Simulation\Finance;

use App\Enums\CostSheetStatus;
use App\Enums\SimAbility;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimCostSheet;
use App\Models\SimWorkspace;
use App\Simulation\Finance\CostCase;
use App\Simulation\Finance\CostSheetCalculator;
use App\Simulation\Finance\FinanceAccess;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Menu "Biaya Layanan & Unit" (dokumen Bu Arum: "Catat biaya langsung, biaya bersama, dasar alokasi,
 * periode, serta volume layanan. Hitung biaya per layanan dan bandingkan dengan tarif").
 */
class CostSheetIndex extends Component
{
    use InteractsWithSimulation;

    #[Url(as: 'status')]
    public string $status = '';

    public function mount(SimWorkspace $workspace): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        abort_unless(FinanceAccess::canOpen(), 403, 'Halaman ini untuk peran keuangan (U-05B).');
    }

    public function render(CostSheetCalculator $calculator): View
    {
        $sheets = SimCostSheet::query()->with(['lines', 'serviceType', 'costCenter', 'preparer:id,name'])
            ->when(CostSheetStatus::tryFrom($this->status), fn ($q, CostSheetStatus $status) => $q->where('status', $status->value))
            ->orderByDesc('period_start')->orderByDesc('id')
            ->get();

        $results = [];
        foreach ($sheets as $sheet) {
            $results[$sheet->id] = $calculator->calculate($sheet);
        }

        $final = $sheets->filter(fn (SimCostSheet $sheet) => ! $sheet->isDraft());

        return $this->simView('livewire.simulation.finance.cost-sheet-index', 'Biaya Layanan & Unit', [
            'sheets' => $sheets,
            'results' => $results,
            'case' => CostCase::for($this->workspace),
            'canManage' => FinanceAccess::allows(SimAbility::ManageCostSheets),
            'statuses' => CostSheetStatus::cases(),
            'stats' => [
                'final' => SimCostSheet::query()->where('status', CostSheetStatus::Final->value)->count(),
                'draft' => SimCostSheet::query()->where('status', CostSheetStatus::Draft->value)->count(),
                'below' => $final->filter(fn (SimCostSheet $sheet) => ($results[$sheet->id]->difference() ?? 0) < 0)->count(),
            ],
        ]);
    }
}
