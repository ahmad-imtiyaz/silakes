<?php

namespace App\Livewire\Simulation\Reports;

use App\Actions\Simulation\Reports\SaveReport;
use App\Enums\ReportType;
use App\Enums\SimAbility;
use App\Livewire\Concerns\HasReportFilters;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimFacility;
use App\Models\Simulation\SimProgramIndicator;
use App\Models\Simulation\SimRegion;
use App\Models\SimWorkspace;
use App\Simulation\Puskesmas\ProgramReportChecks;
use App\Simulation\Reports\IndicatorCatalog;
use App\Simulation\Reports\ReportBuilder;
use App\Simulation\Reports\ReportFilters;
use Carbon\CarbonImmutable;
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

    /** Cakupan program U-06 (ruang Puskesmas): indikator, desa, dan bulan. */
    #[Url(as: 'indikator')]
    public string $indicator = '';

    #[Url(as: 'desa')]
    public string $region = '';

    #[Url(as: 'bulan')]
    public string $month = '';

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
        $this->fillProgramFilters();
    }

    /** Isian bulan & indikator cakupan program diisi nilai bawaannya agar tidak tampil kosong. */
    private function fillProgramFilters(): void
    {
        if ($this->type !== ReportType::ProgramCoverage->value) {
            return;
        }

        $filters = self::programFilters($this->month, $this->indicator, $this->region);
        $this->month = $filters->from->format('Y-m');
        $this->indicator = (string) ($filters->indicatorId ?: '');
    }

    /**
     * Saringan cakupan program: satu bulan (bawaan bulan lalu), indikator (bawaan indikator aktif pertama), desa opsional.
     * Nama parameter URL sama dengan cetak/ekspor rekap.
     */
    public static function programFilters(string $month, string $indicator, string $region): ReportFilters
    {
        $start = preg_match('/^\d{4}-\d{2}$/', $month) === 1 ? CarbonImmutable::createFromFormat('!Y-m', $month) : null;
        if (! $start instanceof CarbonImmutable || $start->format('Y-m') !== $month) {
            $start = CarbonImmutable::today()->startOfMonth()->subMonth();
        }

        $indicatorId = ctype_digit($indicator) ? (int) $indicator : null;
        $indicatorId ??= SimProgramIndicator::query()->where('is_active', true)->orderBy('code')->value('id');

        return ReportFilters::programMonth($start, (int) $indicatorId, ctype_digit($region) ? (int) $region : null);
    }

    /** Saringan rekap untuk jenis yang dipilih. */
    private function filtersFor(ReportType $type): ReportFilters
    {
        return $type === ReportType::ProgramCoverage ? self::programFilters($this->month, $this->indicator, $this->region) : $this->filters();
    }

    /**
     * Parameter URL cetak/ekspor untuk jenis yang dipilih.
     *
     * @return array<string, string|int>
     */
    public function exportParams(): array
    {
        $type = ReportType::tryFrom($this->type);
        if ($type !== ReportType::ProgramCoverage) {
            return $this->filterParams();
        }

        $filters = self::programFilters($this->month, $this->indicator, $this->region);

        return array_filter(['bulan' => $filters->from->format('Y-m'), 'indikator' => (int) $filters->indicatorId, 'desa' => (int) $filters->regionId]);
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
        $this->fillProgramFilters();
    }

    public function openSave(): void
    {
        $type = ReportType::tryFrom($this->type);
        if ($type === null) {
            return;
        }

        $this->title = $type === ReportType::ProgramCoverage ? '' : $type->label().' '.$this->filters()->periodLabel();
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

        $report = $this->attempt(fn () => $action->handle($type, $this->filtersFor($type), $this->title, $this->notes), 'Laporan disimpan sebagai draf.');

        if ($report !== null) {
            Flux::modal('save-report')->close();
            $this->redirectRoute('sim.reports.show', [$this->workspace, $report->id], navigate: true);
        }
    }

    public function render(ReportBuilder $builder): View
    {
        $type = ReportType::tryFrom($this->type);
        $program = $type === ReportType::ProgramCoverage;
        $filters = $type !== null ? $this->filtersFor($type) : $this->filters();
        $indicator = $program ? SimProgramIndicator::query()->find((int) $filters->indicatorId) : null;

        return $this->simView('livewire.simulation.reports.recap', 'Rekap & Indikator', [
            'program' => $program,
            'programFilters' => $filters,
            'programIndicators' => $program ? SimProgramIndicator::query()->with('program')->orderBy('code')->get() : collect(),
            'programRegions' => $program ? SimRegion::query()->orderBy('code')->pluck('name', 'id') : collect(),
            'checks' => $indicator !== null ? ProgramReportChecks::run($indicator, $filters->from, $filters->regionId !== null ? [$filters->regionId] : null) : [],
            'types' => ReportType::forFacility($this->isPuskesmas()),
            'reportType' => $type,
            'fromImport' => $this->filters()->fromImport(),
            'table' => $type !== null ? $builder->build($type, $filters) : null,
            'indicators' => IndicatorCatalog::INDICATORS,
            'canManage' => $this->allows(SimAbility::ManageReports),
        ]);
    }
}
