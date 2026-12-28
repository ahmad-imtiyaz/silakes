<?php

namespace App\Livewire\Simulation\Reports;

use App\Actions\Simulation\Reports\SaveReport;
use App\Enums\ReportType;
use App\Enums\SimAbility;
use App\Livewire\Concerns\HasReportFilters;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimFacility;
use App\Models\SimWorkspace;
use App\Simulation\Reports\IndicatorCatalog;
use App\Simulation\Reports\ReportBuilder;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Pengolahan & rekap U-03: saring per periode, unit, penjamin; kelompokkan menjadi tabel
 * beserta definisi indikatornya; ekspor atau simpan sebagai laporan (draf).
 */
class Recap extends Component
{
    use HasReportFilters;
    use InteractsWithSimulation;

    #[Url(as: 'jenis')]
    public string $type = 'visits';

    public string $title = '';

    public string $notes = '';

    public function mount(SimWorkspace $workspace): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        abort_unless(Dashboard::canOpen(), 403, 'Halaman ini untuk Operator Data, Analis, dan Pimpinan.');
        $this->initFilters();

        if (! (ReportType::tryFrom($this->type)?->availableAt($this->isPuskesmas()) ?? false) && $this->type !== 'kamus') {
            $this->type = ReportType::Visits->value;
        }

        $this->dataSourceChanged();
    }

    /** Sumber impor hanya bisa merekap kunjungan, waktu tunggu, dan diagnosis. */
    public function dataSourceChanged(): void
    {
        $type = ReportType::tryFrom($this->type);

        if ($this->dataSource !== '' && $type !== null && ! $type->supportsImport()) {
            $this->type = ReportType::Visits->value;
        }
    }

    /** Ruang Puskesmas: indikator tempat tidur disembunyikan, cakupan program tersedia. */
    private function isPuskesmas(): bool
    {
        return SimFacility::query()->orderBy('id')->first()?->isPuskesmas() ?? false;
    }

    public function updatedType(): void
    {
        $this->dataSourceChanged();
    }

    public function openSave(): void
    {
        $type = ReportType::tryFrom($this->type);
        if ($type === null) {
            return;
        }

        $this->title = $type->label().' '.$this->filters()->periodLabel();
        $this->notes = '';
        $this->resetValidation();
        Flux::modal('save-report')->show();
    }

    public function save(SaveReport $action): void
    {
        $type = ReportType::tryFrom($this->type);
        if ($type === null) {
            return;
        }

        $this->validate(['title' => ['nullable', 'string', 'max:150'], 'notes' => ['nullable', 'string', 'max:2000']], [], ['title' => 'judul', 'notes' => 'catatan']);

        $report = $this->attempt(fn () => $action->handle($type, $this->filters(), $this->title, $this->notes), 'Laporan disimpan sebagai draf.');

        if ($report !== null) {
            Flux::modal('save-report')->close();
            $this->redirectRoute('sim.reports.show', [$this->workspace, $report->id], navigate: true);
        }
    }

    public function render(ReportBuilder $builder): View
    {
        $type = ReportType::tryFrom($this->type);

        return $this->simView('livewire.simulation.reports.recap', 'Rekap & Indikator', [
            'types' => ReportType::forFacility($this->isPuskesmas()),
            'reportType' => $type,
            'fromImport' => $this->filters()->fromImport(),
            'table' => $type !== null ? $builder->build($type, $this->filters()) : null,
            'indicators' => IndicatorCatalog::INDICATORS,
            'canManage' => $this->allows(SimAbility::ManageReports),
        ]);
    }
}
