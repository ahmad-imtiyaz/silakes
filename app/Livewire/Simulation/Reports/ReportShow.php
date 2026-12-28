<?php

namespace App\Livewire\Simulation\Reports;

use App\Actions\Simulation\Reports\DeleteReport;
use App\Actions\Simulation\Reports\FinalizeReport;
use App\Actions\Simulation\Reports\SaveReport;
use App\Enums\ReportStatus;
use App\Enums\SimAbility;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimReport;
use App\Models\SimWorkspace;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Detail laporan: draf dihitung ulang dari data terbaru; final memakai angka yang dibekukan.
 *
 * @property-read SimReport $report
 */
class ReportShow extends Component
{
    use InteractsWithSimulation;

    #[Locked]
    public int $reportId;

    public string $notes = '';

    public function mount(SimWorkspace $workspace, int $report): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        abort_unless(Dashboard::canOpen(), 403, 'Halaman ini untuk Operator Data, Analis, dan Pimpinan.');

        $this->reportId = SimReport::query()->findOrFail($report)->id;
        $this->notes = (string) $this->report->notes;
    }

    #[Computed]
    public function report(): SimReport
    {
        return SimReport::query()->with(['facility', 'generator:id,name', 'finalizer:id,name'])->findOrFail($this->reportId);
    }

    public function saveNotes(SaveReport $action): void
    {
        $this->validate(['notes' => ['nullable', 'string', 'max:2000']], [], ['notes' => 'catatan']);
        $report = $this->report;
        $this->attempt(fn () => $action->handle($report->type, $report->reportFilters(), $report->title, $this->notes, $report), 'Catatan analisis disimpan.');
        unset($this->report);
    }

    public function finalize(FinalizeReport $action): void
    {
        $this->attempt(fn () => $action->handle($this->report), 'Laporan difinalisasi. Angkanya sekarang dibekukan.');
        unset($this->report);
    }

    public function delete(DeleteReport $action): void
    {
        $deleted = $this->attempt(function () use ($action): bool {
            $action->handle($this->report);

            return true;
        }, 'Draf laporan dihapus.');

        if ($deleted === true) {
            $this->redirectRoute('sim.reports.index', [$this->workspace], navigate: true);
        }
    }

    public function render(): View
    {
        $report = $this->report;

        return $this->simView('livewire.simulation.reports.report-show', $report->title, [
            'report' => $report,
            'table' => $report->table(),
            'labels' => $report->filterLabels(),
            'checks' => $report->programChecks(),
            'isFinal' => $report->status === ReportStatus::Final,
            'canManage' => $this->allows(SimAbility::ManageReports),
        ]);
    }
}
