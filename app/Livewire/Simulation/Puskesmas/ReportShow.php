<?php

namespace App\Livewire\Simulation\Puskesmas;

use App\Actions\Simulation\Reports\DeleteReport;
use App\Actions\Simulation\Reports\FinalizeReport;
use App\Actions\Simulation\Reports\SaveReport;
use App\Enums\ReportStatus;
use App\Enums\ReportType;
use App\Enums\SimAbility;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimReport;
use App\Models\SimWorkspace;
use App\Simulation\Puskesmas\PuskesmasAccess;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Detail laporan bulanan cakupan program di menu Pelaporan & Profil Puskesmas: tabel per desa, pemeriksaan
 * V-1–V-5, catatan laporan, finalisasi oleh Pengelola Data. Datanya sama dengan laporan U-03 (aliran U-06 → U-03).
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
        PuskesmasAccess::ensure();

        $this->reportId = SimReport::query()->where('type', ReportType::ProgramCoverage->value)->findOrFail($report)->id;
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
        $this->attempt(fn () => $action->handle($report->type, $report->reportFilters(), $report->title, $this->notes, $report), 'Catatan laporan disimpan.');
        unset($this->report);
    }

    public function finalize(FinalizeReport $action): void
    {
        $this->attempt(fn () => $action->handle($this->report), 'Laporan bulanan difinalkan. Angkanya sekarang dibekukan.');
        unset($this->report);
    }

    public function delete(DeleteReport $action): void
    {
        $deleted = $this->attempt(function () use ($action): bool {
            $action->handle($this->report);

            return true;
        }, 'Draf laporan dihapus.');

        if ($deleted === true) {
            $this->redirectRoute('sim.puskesmas.reports', [$this->workspace], navigate: true);
        }
    }

    public function render(): View
    {
        PuskesmasAccess::ensure();
        $report = $this->report;

        return $this->simView('livewire.simulation.puskesmas.report-show', $report->title, [
            'report' => $report,
            'table' => $report->table(),
            'labels' => $report->filterLabels(),
            'checks' => $report->programChecks(),
            'isFinal' => $report->status === ReportStatus::Final,
            'canManage' => PuskesmasAccess::allows(SimAbility::ManageReports),
        ]);
    }
}
