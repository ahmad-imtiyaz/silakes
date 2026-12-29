<?php

namespace App\Livewire\Simulation\Logistics;

use App\Enums\AssetStatus;
use App\Enums\StockLocationType;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimAsset;
use App\Models\Simulation\SimItem;
use App\Models\Simulation\SimStockBatch;
use App\Models\SimWorkspace;
use App\Simulation\Logistics\BarcodeResolver;
use App\Simulation\Logistics\DepreciationSchedule;
use App\Simulation\Logistics\LogisticsAccess;
use App\Simulation\Logistics\ReorderPlanner;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * U-05C "Kode batang" (Tahap 3, rancangan 18 bagian A): kolom pindai untuk pemindai USB atau ketik,
 * lalu data barang (saldo per lokasi), bets (lokasi, saldo, kedaluwarsa, karantina, penarikan), atau aset
 * (lokasi, kondisi, nilai buku).
 * Hanya mencari; tidak mengubah data.
 */
class ScanIndex extends Component
{
    use InteractsWithSimulation;

    public string $code = '';

    /** Kode terakhir yang dibaca (sudah dirapikan). */
    public string $scanned = '';

    /** @var list<string> riwayat pindai di halaman ini, terbaru di depan */
    public array $recent = [];

    public function mount(SimWorkspace $workspace): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        abort_unless(LogisticsAccess::canOpen(), 403, 'Halaman ini untuk peran logistik (U-05C).');
    }

    public function scan(): void
    {
        $this->validate(['code' => ['required', 'string', 'max:80']], attributes: ['code' => 'kode']);
        $this->read($this->code);
        $this->code = '';
    }

    public function scanSample(string $code): void
    {
        $this->read($code);
    }

    private function read(string $code): void
    {
        $this->scanned = BarcodeResolver::normalize($code);
        $this->recent = array_values(array_slice(array_unique([$this->scanned, ...$this->recent]), 0, 6));
    }

    public function render(BarcodeResolver $resolver, ReorderPlanner $reorder): View
    {
        // Nomor aset (AST-…) dibaca lebih dulu; aset tidak punya saldo atau bets (Tahap 3, rancangan 18 bagian E).
        $asset = $this->scanned === '' ? null : $resolver->resolveAsset($this->scanned);
        $match = $this->scanned === '' || $asset !== null ? null : $resolver->resolve($this->scanned);
        $itemBatches = null;
        $recalls = [];

        if ($match !== null && ! $match->isBatch()) {
            $itemBatches = SimStockBatch::query()->with('location')
                ->where('sim_item_id', $match->item->id)
                ->where('quantity', '>', 0)
                ->orderBy('sim_stock_location_id')
                ->orderByRaw('case when expires_on is null then 1 else 0 end')
                ->orderBy('expires_on')
                ->get();
        }

        if ($match !== null) {
            $recalls = array_values(array_filter(HoldIndex::recallNotices($this->workspace), fn (array $notice) => $notice['item']?->id === $match->item->id
                && ($match->batchNumber === null || $notice['batch'] === $match->batchNumber)));
        }

        return $this->simView('livewire.simulation.logistics.scan-index', 'Pindai Kode Batang', [
            'match' => $match,
            'asset' => $asset?->load(['location', 'item']),
            'assetBookValue' => $asset === null ? null : DepreciationSchedule::bookValue($asset),
            'sampleAssets' => SimAsset::query()->where('status', '!=', AssetStatus::Disposed->value)->orderBy('asset_number')->limit(2)->get(),
            'itemBatches' => $itemBatches,
            'reorderFigures' => $match === null ? null : $reorder->figures($match->item->loadMissing('defaultSupplier')),
            'recalls' => $recalls,
            'sampleItems' => SimItem::query()->stockable()->where('is_active', true)->orderBy('code')->limit(4)->get(),
            'sampleBatches' => SimStockBatch::query()->with('item')
                ->where('quantity', '>', 0)
                ->whereHas('location', fn ($q) => $q->where('type', '!=', StockLocationType::Quarantine->value))
                ->whereNotNull('expires_on')
                ->orderBy('expires_on')
                ->get()
                ->unique(fn (SimStockBatch $batch) => $batch->barcode())
                ->take(4)
                ->values(),
        ]);
    }
}
