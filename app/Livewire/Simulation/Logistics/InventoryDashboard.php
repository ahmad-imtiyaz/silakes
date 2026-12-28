<?php

namespace App\Livewire\Simulation\Logistics;

use App\Enums\StockLocationType;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimStockLocation;
use App\Models\Simulation\SimStockMovement;
use App\Models\SimWorkspace;
use App\Simulation\Logistics\InventoryReport;
use App\Simulation\Logistics\LogisticsAccess;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * U-05C "Dasbor persediaan" (dokumen Bu Arum: "Sajikan barang masuk dan keluar, saldo per gudang, stok
 * minimum atau kosong, kedaluwarsa, dan distribusi per unit"; keluaran "Laporan persediaan bulanan").
 * Semua angka dihitung dari kartu stok. Pimpinan ikut melihat (izin view_inventory_dashboard).
 */
class InventoryDashboard extends Component
{
    use InteractsWithSimulation;

    #[Url(as: 'bulan')]
    public string $month = '';

    /** Lokasi laporan bulanan: kosong = semua gudang, atau kode lokasi. */
    #[Url(as: 'lokasi')]
    public string $location = '';

    public function mount(SimWorkspace $workspace): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        abort_unless(LogisticsAccess::canOpenDashboard(), 403, 'Dasbor persediaan untuk peran logistik, Bagian Keuangan, dan Pimpinan.');

        if (ProcurementIndex::parseMonth($this->month) === null) {
            $this->month = now()->format('Y-m');
        }
    }

    /**
     * Bulan yang bisa dipilih: dari baris kartu stok pertama sampai bulan berjalan (terbaru dulu).
     *
     * @return list<CarbonImmutable>
     */
    public static function monthOptions(): array
    {
        $first = SimStockMovement::query()->min('moved_at');
        $start = $first === null ? now()->toImmutable()->startOfMonth() : CarbonImmutable::parse((string) $first)->startOfMonth();
        $months = [];

        for ($month = now()->toImmutable()->startOfMonth(); $month->greaterThanOrEqualTo($start) && count($months) < 24; $month = $month->subMonth()) {
            $months[] = $month;
        }

        return $months;
    }

    /**
     * Lokasi laporan bulanan dari kode di URL (kosong/tidak dikenal = semua gudang).
     *
     * @return array{0: ?SimStockLocation, 1: list<int>|null}
     */
    public static function reportLocation(string $code): array
    {
        $location = $code === '' ? null : SimStockLocation::query()->where('code', $code)->first();

        return [$location, $location === null ? null : [$location->id]];
    }

    public function render(InventoryReport $report): View
    {
        $month = ProcurementIndex::parseMonth($this->month) ?? now()->toImmutable()->startOfMonth();
        [$location, $locationIds] = self::reportLocation($this->location);
        $rows = $report->monthly($month, $locationIds);

        return $this->simView('livewire.simulation.logistics.inventory-dashboard', 'Dasbor Persediaan', [
            'monthDate' => $month,
            'months' => self::monthOptions(),
            'dashboard' => $report->dashboard($month),
            'rows' => $rows,
            'reportLocation' => $location,
            'locations' => SimStockLocation::query()->where('type', '!=', StockLocationType::Quarantine->value)->orderBy('id')->get(),
            'canSeeStock' => LogisticsAccess::canOpen(),
            'exportQuery' => array_filter(['bulan' => $month->format('Y-m'), 'lokasi' => $location?->code]),
        ]);
    }
}
