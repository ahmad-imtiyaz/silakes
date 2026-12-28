<?php

namespace App\Livewire\Simulation\Puskesmas;

use App\Actions\Simulation\Reports\SaveReport;
use App\Enums\ReportType;
use App\Enums\SimAbility;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Livewire\Simulation\Reports\Recap;
use App\Models\Simulation\SimNetworkUnit;
use App\Models\Simulation\SimProgramIndicator;
use App\Models\Simulation\SimRegion;
use App\Models\Simulation\SimReport;
use App\Models\SimWorkspace;
use App\Simulation\Puskesmas\ProgramReportChecks;
use App\Simulation\Puskesmas\PuskesmasAccess;
use App\Simulation\Puskesmas\PuskesmasReports;
use App\Simulation\Reports\ReportBuilder;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Menu "Pelaporan & Profil Puskesmas" (dokumen Bu Arum U-06: "Rekap bulanan per program dan wilayah,
 * periksa kelengkapan angka dan penyebut, lalu susun ringkasan profil wilayah, layanan, dan capaian program."
 * Keluaran: "Laporan bulanan dan profil ringkas"). Laporan bulanan = laporan U-03 jenis cakupan program
 * (aliran U-06 → U-03), disimpan draf lalu difinalkan Pengelola Data setelah pemeriksaan V-1–V-5.
 */
class ReportIndex extends Component
{
    use InteractsWithSimulation;

    public const TABS = ['bulanan' => 'Laporan bulanan', 'profil' => 'Profil ringkas'];

    #[Url(as: 'tab')]
    public string $tab = 'bulanan';

    #[Url(as: 'bulan')]
    public string $month = '';

    #[Url(as: 'indikator')]
    public string $indicator = '';

    #[Url(as: 'desa')]
    public string $region = '';

    public string $title = '';

    public string $notes = '';

    public function mount(SimWorkspace $workspace): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        PuskesmasAccess::ensure();

        if (! array_key_exists($this->tab, self::TABS)) {
            $this->tab = 'bulanan';
        }

        $filters = Recap::programFilters($this->month, $this->indicator, $this->region);
        $this->month = $filters->from->format('Y-m');
        $this->indicator = (string) ($filters->indicatorId ?: '');
    }

    public function openSave(): void
    {
        if (! PuskesmasAccess::allows(SimAbility::ManageReports)) {
            return;
        }

        $this->resetValidation();
        $this->title = '';
        $this->notes = '';

        Flux::modal('program-report-save')->show();
    }

    public function save(SaveReport $save): void
    {
        $filters = Recap::programFilters($this->month, $this->indicator, $this->region);
        $report = $this->attempt(fn () => $save->handle(ReportType::ProgramCoverage, $filters, $this->title, $this->notes));

        if ($report instanceof SimReport) {
            Flux::modal('program-report-save')->close();
            Flux::toast("Draf \"{$report->title}\" disimpan. Periksa lalu finalkan.", variant: 'success');
            $this->redirectRoute('sim.puskesmas.report', [$this->workspace, $report->id], navigate: true);
        }
    }

    public function render(ReportBuilder $builder): View
    {
        PuskesmasAccess::ensure();
        $filters = Recap::programFilters($this->month, $this->indicator, $this->region);
        $data = [
            'tabs' => self::TABS,
            'filters' => $filters,
            'canManage' => PuskesmasAccess::allows(SimAbility::ManageReports),
        ];

        if ($this->tab === 'bulanan') {
            $indicator = SimProgramIndicator::query()->with('program')->find((int) $filters->indicatorId);
            $data += [
                'indicators' => SimProgramIndicator::query()->with('program')->orderBy('code')->get(),
                'regions' => SimRegion::query()->orderBy('code')->pluck('name', 'id'),
                'indicatorModel' => $indicator,
                'table' => $indicator !== null ? $builder->build(ReportType::ProgramCoverage, $filters) : null,
                'checks' => $indicator !== null ? ProgramReportChecks::run($indicator, $filters->from, $filters->regionId !== null ? [$filters->regionId] : null) : [],
                'reports' => SimReport::query()->with(['generator:id,name', 'finalizer:id,name'])->where('type', ReportType::ProgramCoverage->value)
                    ->orderByDesc('period_start')->orderByDesc('id')->get(),
            ];
        } else {
            $data['profile'] = PuskesmasReports::profile($filters->from);
            $data['networkCount'] = SimNetworkUnit::query()->where('is_active', true)->count();
        }

        return $this->simView('livewire.simulation.puskesmas.report-index', 'Pelaporan & Profil Puskesmas', $data);
    }
}
