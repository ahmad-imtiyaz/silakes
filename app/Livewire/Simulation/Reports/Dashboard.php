<?php

namespace App\Livewire\Simulation\Reports;

use App\Enums\SimAbility;
use App\Livewire\Concerns\HasReportFilters;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\SimWorkspace;
use App\Simulation\CurrentWorkspace;
use App\Simulation\Reports\OperationalStats;
use App\Simulation\SimGate;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * Dasbor operasional U-03: volume kunjungan, median waktu tunggu, tempat tidur, kelengkapan RME,
 * pendapatan, dan 10 besar diagnosis. Semua angka dari OperationalStats (sama dengan rekap & ekspor).
 */
class Dashboard extends Component
{
    use HasReportFilters;
    use InteractsWithSimulation;

    public function mount(SimWorkspace $workspace): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        abort_unless(self::canOpen(), 403, 'Halaman ini untuk Operator Data, Analis, dan Pimpinan.');
        // Dasbor operasional selalu dari transaksi aplikasi (rancangan U-03 impor: dasbor tidak berubah).
        $this->dataSource = '';
        $this->initFilters();
    }

    /** Peran U-03 (operator data, analis, pimpinan) dan dosen pengampu. */
    public static function canOpen(): bool
    {
        return app(CurrentWorkspace::class)->isSupervisor() || app(SimGate::class)->canView(SimAbility::ViewReports);
    }

    public function render(): View
    {
        $stats = new OperationalStats($this->filters());

        return $this->simView('livewire.simulation.reports.dashboard', 'Dasbor Operasional', [
            'visits' => $stats->visitSummary(),
            'wait' => $stats->waitTimes(),
            'beds' => $stats->bedIndicators(),
            'diagnoses' => $stats->topDiagnoses(),
            'revenue' => $stats->revenue(),
            'records' => $stats->recordCompleteness(),
            'canSource' => $this->allows(SimAbility::ViewSourceData),
        ]);
    }
}
