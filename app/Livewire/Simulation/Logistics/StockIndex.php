<?php

namespace App\Livewire\Simulation\Logistics;

use App\Enums\ItemCategory;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimStockLocation;
use App\Models\SimWorkspace;
use App\Simulation\Logistics\LogisticsAccess;
use App\Simulation\Logistics\ReorderPlanner;
use App\Simulation\Logistics\StockOverview;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * U-05C "Penyimpanan dan stok" (dokumen Bu Arum: "Tampilkan saldo per lokasi dan bets. Dahulukan
 * stok layak dengan kedaluwarsa terdekat (FEFO) ... (FIFO)"; keluaran "Kartu stok dan peringatan").
 * Hanya melihat; saldo berubah lewat penerimaan, distribusi, dan pemakaian.
 */
class StockIndex extends Component
{
    use InteractsWithSimulation;

    #[Url(as: 'lokasi')]
    public string $location = '';

    #[Url(as: 'kategori')]
    public string $category = '';

    #[Url(as: 'peringatan')]
    public string $warning = '';

    #[Url(as: 'cari')]
    public string $search = '';

    public function mount(SimWorkspace $workspace): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        abort_unless(LogisticsAccess::canOpen(), 403, 'Halaman ini untuk peran logistik (U-05C).');
    }

    public function render(): View
    {
        $all = StockOverview::rows();
        $rows = StockOverview::filter($all, [
            'location' => $this->location,
            'category' => ItemCategory::tryFrom($this->category) ? $this->category : '',
            'search' => $this->search,
            'warning' => array_key_exists($this->warning, StockOverview::WARNINGS) ? $this->warning : '',
        ]);

        return $this->simView('livewire.simulation.logistics.stock-index', 'Stok', [
            'rows' => $rows,
            'counts' => StockOverview::counts($all),
            'inTransit' => StockOverview::inTransit(),
            'locations' => SimStockLocation::query()->orderBy('id')->get(),
            'categories' => ItemCategory::cases(),
            'totalValue' => $rows->sum('value'),
            'reorderCount' => app(ReorderPlanner::class)->candidates()->count(),
        ]);
    }
}
