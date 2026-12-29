<?php

namespace App\Livewire\Simulation\Hr;

use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\SimWorkspace;
use App\Simulation\Hr\HrAccess;
use App\Simulation\Hr\HrDashboard;
use App\Simulation\Hr\HrReports;
use App\Simulation\Hr\HrSettings;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Menu "Dasbor Ketenagaan" (dokumen Bu Arum U-05A: "Rekap sebaran pegawai, kebutuhan dan kekurangan
 * tenaga, cuti, kehadiran, dan dokumen yang memerlukan tindak lanjut." Keluaran: "Laporan SDM per periode").
 * Angka kartu dan tabel berasal dari sumber yang sama dengan cetak dan ekspor.
 */
class HrDashboardIndex extends Component
{
    use InteractsWithSimulation;

    #[Url(as: 'bulan')]
    public string $month = '';

    public function mount(SimWorkspace $workspace): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        abort_unless(HrAccess::canOpenDashboard(), 403, 'Dasbor ketenagaan untuk Bagian SDM, Kepala Unit, dan Pimpinan (U-05A).');
        HrAccess::applyDueChanges();

        $this->month = AttendanceIndex::resolveMonth($this->month)->format('Y-m');
    }

    public function render(HrDashboard $dashboard, HrReports $reports): View
    {
        $settings = HrSettings::for($this->workspace);
        $month = AttendanceIndex::resolveMonth($this->month);
        $data = $dashboard->for($month, $settings);

        return $this->simView('livewire.simulation.hr.dashboard-index', 'Dasbor Ketenagaan', [
            'data' => $data,
            'report' => $reports->monthly($month, $settings),
            'shortage' => array_sum(array_map(fn (array $row) => min(0, $row['gap']), $data['workforce'])),
            'documentTotal' => array_sum($data['documents']),
            'settings' => $settings,
        ]);
    }
}
