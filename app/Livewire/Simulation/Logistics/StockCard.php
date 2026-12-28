<?php

namespace App\Livewire\Simulation\Logistics;

use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimItem;
use App\Models\Simulation\SimStockBatch;
use App\Models\Simulation\SimStockLocation;
use App\Models\Simulation\SimStockMovement;
use App\Models\SimWorkspace;
use App\Simulation\Logistics\LogisticsAccess;
use App\Simulation\Logistics\StockOverview;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Kartu stok satu barang di satu lokasi: bets yang tersimpan dan setiap gerakan masuk/keluar
 * beserta saldo sesudahnya (seperti buku tabungan).
 */
class StockCard extends Component
{
    use InteractsWithSimulation;
    use WithPagination;

    #[Locked]
    public int $itemId;

    #[Url(as: 'lokasi')]
    public string $location = '';

    public function mount(SimWorkspace $workspace, int $item): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        abort_unless(LogisticsAccess::canOpen(), 403, 'Halaman ini untuk peran logistik (U-05C).');
        $this->itemId = SimItem::query()->findOrFail($item)->id;
    }

    public function updatedLocation(): void
    {
        $this->resetPage();
    }

    /**
     * Lokasi yang pernah menyimpan barang ini (gudangnya selalu ada).
     *
     * @return Collection<int, SimStockLocation>
     */
    public static function locationsFor(SimItem $item): Collection
    {
        $ids = SimStockBatch::query()->where('sim_item_id', $item->id)->distinct()->pluck('sim_stock_location_id')->push($item->warehouse_id);

        return SimStockLocation::query()->whereKey($ids->unique()->all())->orderBy('id')->get();
    }

    /** Lokasi terpilih dari kode di URL; bawaan gudang barang. */
    public static function resolveLocation(SimItem $item, string $code): SimStockLocation
    {
        return self::locationsFor($item)->firstWhere('code', $code) ?? $item->warehouse;
    }

    public function render(): View
    {
        $item = SimItem::query()->with(['warehouse', 'defaultSupplier'])->findOrFail($this->itemId);
        $location = self::resolveLocation($item, $this->location);
        $batches = SimStockBatch::query()->where('sim_item_id', $item->id)->where('sim_stock_location_id', $location->id)
            ->orderByRaw('case when expires_on is null then 1 else 0 end')->orderBy('expires_on')->orderBy('received_at')->orderBy('id')->get();

        $movements = SimStockMovement::query()
            ->with(['batch:id,batch_number', 'user:id,name'])
            ->where('sim_item_id', $item->id)
            ->where('sim_stock_location_id', $location->id)
            ->orderByDesc('moved_at')
            ->orderByDesc('id')
            ->paginate(20);

        return $this->simView('livewire.simulation.logistics.stock-card', 'Kartu Stok '.$item->name, [
            'item' => $item,
            'current' => $location,
            'locations' => self::locationsFor($item),
            'row' => StockOverview::row($item, $location, $batches),
            'batches' => $batches->filter(fn (SimStockBatch $batch) => $batch->quantity > 0)->values(),
            'movements' => $movements,
        ]);
    }
}
