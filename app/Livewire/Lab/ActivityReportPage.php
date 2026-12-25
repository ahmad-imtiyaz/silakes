<?php

namespace App\Livewire\Lab;

use App\Lab\ActivityReport;
use App\Lab\ReportPeriod;
use App\Models\AcademicTerm;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Laporan kegiatan lab per bulan atau per semester (Panduan Bab 7.3). Laboran (/lab/laporan) dan
 * Kepala Lab (/admin/laporan); bisa dicetak/disimpan PDF.
 */
#[Title('Laporan Kegiatan Lab')]
class ActivityReportPage extends Component
{
    #[Locked]
    public string $printRoute = 'lab.report.print';

    #[Url(as: 'periode')]
    public string $mode = 'bulan';

    #[Url(as: 'bulan')]
    public string $month = '';

    public function mount(): void
    {
        Gate::authorize('view-lab-report');

        $this->printRoute = str_starts_with((string) request()->route()?->getName(), 'admin.') ? 'admin.report.print' : 'lab.report.print';
        [$from, , $mode] = ReportPeriod::resolve($this->mode, $this->month);
        $this->mode = $mode;
        $this->month = $mode === 'bulan' ? $from->format('Y-m') : ($this->month ?: now()->format('Y-m'));
    }

    public function setMode(string $mode): void
    {
        $this->mode = in_array($mode, ['bulan', 'semester'], true) ? $mode : 'bulan';
    }

    public function shiftMonth(int $months): void
    {
        $this->mode = 'bulan';
        $this->month = CarbonImmutable::createFromFormat('Y-m-d', ($this->month ?: now()->format('Y-m')).'-01')->addMonthsNoOverflow($months)->format('Y-m');
    }

    public function render(): View
    {
        [$from, $to] = ReportPeriod::resolve($this->mode, $this->month);

        return view('livewire.lab.activity-report-page', [
            'report' => ActivityReport::for($from, $to),
            'term' => AcademicTerm::query()->active()->first(),
        ]);
    }
}
