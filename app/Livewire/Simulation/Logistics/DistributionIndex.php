<?php

namespace App\Livewire\Simulation\Logistics;

use App\Actions\Simulation\Logistics\RecordStockUsage;
use App\Actions\Simulation\Logistics\RequestStock;
use App\Enums\SimAbility;
use App\Enums\StockLocationType;
use App\Enums\StockTransferStatus;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimItem;
use App\Models\Simulation\SimStockLocation;
use App\Models\Simulation\SimStockMovement;
use App\Models\Simulation\SimStockTransfer;
use App\Models\Simulation\SimStockUsage;
use App\Models\SimWorkspace;
use App\Simulation\Logistics\BarcodeResolver;
use App\Simulation\Logistics\LogisticsAccess;
use App\Simulation\Logistics\StockLedger;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * U-05C "Permintaan dan distribusi" (dokumen Bu Arum: "Catat permintaan dan persetujuan. Kurangi
 * saldo sumber saat dikirim, lacak barang dalam perjalanan, dan tambah saldo tujuan saat diterima.
 * Catat pemakaian di unit"; keluaran "Bukti serah terima dan mutasi").
 */
class DistributionIndex extends Component
{
    use InteractsWithSimulation;
    use WithPagination;

    public const TABS = ['permintaan' => 'Permintaan', 'pemakaian' => 'Pemakaian di unit'];

    #[Url(as: 'tab')]
    public string $tab = 'permintaan';

    #[Url(as: 'status')]
    public string $status = '';

    #[Url(as: 'unit')]
    public string $unit = '';

    // Formulir permintaan
    public string $requestDestination = '';

    public string $requestSource = '';

    /** @var list<array{item_id: string, quantity: string, unit: string}> */
    public array $requestLines = [];

    public string $requestNotes = '';

    // Formulir pemakaian
    public string $usageLocation = '';

    public string $usageItem = '';

    public string $usageQuantity = '';

    public string $usageUnit = 'base';

    public string $usagePurpose = '';

    /** Kolom pindai label bets di formulir pemakaian (Tahap 3). */
    public string $usageScan = '';

    /** @var array{tone: string, text: string}|null */
    public ?array $usageScanResult = null;

    public function mount(SimWorkspace $workspace): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        abort_unless(LogisticsAccess::canOpen(), 403, 'Halaman ini untuk peran logistik (U-05C).');

        if (! array_key_exists($this->tab, self::TABS)) {
            $this->tab = 'permintaan';
        }
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['tab', 'status', 'unit'], true)) {
            $this->resetPage();
        }

        if ($property === 'requestSource') {
            $this->requestLines = [self::blankLine()];
        }

        if ($property === 'usageLocation') {
            $this->usageItem = '';
            $this->usageScanResult = null;
        }
    }

    public function openRequest(): void
    {
        $this->resetValidation();
        $units = self::units();
        $this->requestDestination = (string) ($units->firstWhere('code', $this->unit) ?? $units->first())?->id;
        $this->requestSource = (string) self::warehouses()->first()?->id;
        $this->requestLines = [self::blankLine()];
        $this->requestNotes = '';
        Flux::modal('request-form')->show();
    }

    public function addRequestLine(): void
    {
        $this->requestLines[] = self::blankLine();
    }

    public function removeRequestLine(int $index): void
    {
        $lines = array_values(array_filter($this->requestLines, fn (int $key) => $key !== $index, ARRAY_FILTER_USE_KEY));
        $this->requestLines = $lines === [] ? [self::blankLine()] : $lines;
    }

    public function submitRequest(RequestStock $request): void
    {
        $this->validate([
            'requestDestination' => ['required', 'integer'],
            'requestSource' => ['required', 'integer'],
            'requestLines.*.item_id' => ['nullable', 'integer'],
            'requestLines.*.quantity' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'requestLines.*.unit' => ['required', 'in:base,package'],
            'requestNotes' => ['nullable', 'string', 'max:500'],
        ], attributes: ['requestDestination' => 'unit peminta', 'requestSource' => 'gudang', 'requestLines.*.quantity' => 'jumlah']);

        $items = SimItem::query()->whereKey(collect($this->requestLines)->pluck('item_id')->filter()->all())->get()->keyBy('id');
        $quantities = [];

        foreach ($this->requestLines as $line) {
            $item = $items->get((int) $line['item_id']);

            if ($item !== null && (int) $line['quantity'] > 0) {
                $quantities[$item->id] = ($quantities[$item->id] ?? 0) + $item->toBaseQuantity((int) $line['quantity'], $line['unit'] === 'package');
            }
        }

        $transfer = $this->attempt(fn () => $request->handle(
            SimStockLocation::query()->findOrFail((int) $this->requestDestination),
            SimStockLocation::query()->findOrFail((int) $this->requestSource),
            $quantities,
            $this->requestNotes,
        ));

        if ($transfer instanceof SimStockTransfer) {
            Flux::modal('request-form')->close();
            Flux::toast("Permintaan {$transfer->transfer_number} diajukan. Menunggu persetujuan Pemberi Persetujuan.", variant: 'success');
        }
    }

    public function openUsage(): void
    {
        $this->resetValidation();
        $units = self::units();
        $this->usageLocation = (string) ($units->firstWhere('code', $this->unit) ?? $units->first())?->id;
        $this->usageItem = '';
        $this->usageQuantity = '';
        $this->usageUnit = 'base';
        $this->usagePurpose = '';
        $this->usageScan = '';
        $this->usageScanResult = null;
        Flux::modal('usage-form')->show();
    }

    /**
     * Pindai label bets (atau barang) saat mencatat pemakaian: barang terisi otomatis. Karena stok selalu
     * dikeluarkan FEFO lalu FIFO, muncul peringatan bila bets yang dipindai bukan bets yang diambil sistem.
     */
    public function scanUsage(BarcodeResolver $resolver, StockLedger $ledger): void
    {
        $code = BarcodeResolver::normalize($this->usageScan);
        $this->usageScan = '';
        $location = SimStockLocation::query()->find((int) $this->usageLocation);

        if ($code === '' || $location === null) {
            return;
        }

        $match = $resolver->resolve($code);

        if ($match === null) {
            $this->usageScanResult = ['tone' => 'danger', 'text' => "Kode {$code} tidak ditemukan di ruang ini."];

            return;
        }

        $issuable = $ledger->issuableBatches($match->item, $location);

        if ($issuable->isEmpty()) {
            $this->usageScanResult = ['tone' => 'danger', 'text' => "{$match->item->name} tidak punya stok layak di {$location->name}."];

            return;
        }

        $this->usageItem = (string) $match->item->id;
        $first = $issuable->first();

        if (! $match->isBatch()) {
            $this->usageScanResult = ['tone' => 'success', 'text' => "{$match->item->name} dipilih. Sistem akan mengambil bets {$first->batch_number} lebih dulu (FEFO/FIFO)."];

            return;
        }

        $scanned = $match->batches->firstWhere('sim_stock_location_id', $location->id);
        $recall = collect(HoldIndex::recallNotices($this->workspace))
            ->first(fn (array $notice) => $notice['item']?->id === $match->item->id && in_array($notice['batch'], [$match->batchNumber, $first->batch_number], true));

        if ($recall !== null) {
            $this->usageScanResult = ['tone' => 'danger', 'text' => "Bets {$recall['batch']} punya pemberitahuan penarikan {$recall['number']}. Jangan dipakai dulu; minta gudang menahannya ke karantina lewat menu Retur & Penarikan."];

            return;
        }

        $this->usageScanResult = match (true) {
            $scanned === null => ['tone' => 'warning', 'text' => "Bets {$match->batchNumber} tidak tercatat di {$location->name}. Periksa label; sistem akan mengambil bets {$first->batch_number}."],
            $scanned->id === $first->id => ['tone' => 'success', 'text' => "Bets {$first->batch_number} sesuai urutan FEFO/FIFO."],
            default => ['tone' => 'warning', 'text' => "Bets {$match->batchNumber} bukan giliran pertama. Menurut FEFO/FIFO ambil dulu bets {$first->batch_number}".($first->expires_on ? ' (kedaluwarsa '.$first->expires_on->translatedFormat('d M Y').')' : '').'; sistem mengeluarkan bets itu lebih dulu.'],
        };
    }

    public function submitUsage(RecordStockUsage $record): void
    {
        $this->validate([
            'usageLocation' => ['required', 'integer'],
            'usageItem' => ['required', 'integer'],
            'usageQuantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'usageUnit' => ['required', 'in:base,package'],
            'usagePurpose' => ['nullable', 'string', 'max:200'],
        ], attributes: ['usageLocation' => 'unit', 'usageItem' => 'barang', 'usageQuantity' => 'jumlah', 'usagePurpose' => 'keperluan']);

        $item = SimItem::query()->findOrFail((int) $this->usageItem);
        $usage = $this->attempt(fn () => $record->handle(
            SimStockLocation::query()->findOrFail((int) $this->usageLocation),
            $item,
            $item->toBaseQuantity((int) $this->usageQuantity, $this->usageUnit === 'package'),
            $this->usagePurpose,
        ));

        if ($usage instanceof SimStockUsage) {
            Flux::modal('usage-form')->close();
            Flux::toast("Pemakaian {$usage->usage_number} tercatat: {$item->quantityLabel($usage->quantity)} {$item->name}.", variant: 'success');
        }
    }

    /**
     * @return Collection<int, SimStockLocation>
     */
    public static function units(): Collection
    {
        return SimStockLocation::query()->where('type', StockLocationType::Unit->value)->orderBy('id')->get();
    }

    /**
     * @return Collection<int, SimStockLocation>
     */
    public static function warehouses(): Collection
    {
        return SimStockLocation::query()->where('type', StockLocationType::Warehouse->value)->orderBy('id')->get();
    }

    /**
     * @return array{item_id: string, quantity: string, unit: string}
     */
    private static function blankLine(): array
    {
        return ['item_id' => '', 'quantity' => '', 'unit' => 'base'];
    }

    public function render(StockLedger $ledger): View
    {
        $units = self::units();
        $unitFilter = $units->firstWhere('code', $this->unit);
        $transfers = null;
        $usages = null;
        $usageValues = collect();

        if ($this->tab === 'permintaan') {
            $transfers = SimStockTransfer::query()
                ->with(['source', 'destination', 'lines.item'])
                ->when(StockTransferStatus::tryFrom($this->status), fn ($q, StockTransferStatus $status) => $q->where('status', $status->value))
                ->when($unitFilter, fn ($q) => $q->where('destination_location_id', $unitFilter?->id))
                ->latest('requested_at')
                ->latest('id')
                ->paginate(15);
        } else {
            $usages = SimStockUsage::query()
                ->with(['location', 'item', 'user:id,name'])
                ->when($unitFilter, fn ($q) => $q->where('sim_stock_location_id', $unitFilter?->id))
                ->latest('used_at')
                ->latest('id')
                ->paginate(20);

            // Nilai rupiah pemakaian = jumlah × harga satuan bets yang keluar (bahan biaya unit U-05B).
            $usageValues = SimStockMovement::query()
                ->where('reference_type', SimStockUsage::REFERENCE)
                ->whereIn('reference_id', $usages->pluck('id'))
                ->get()
                ->groupBy('reference_id')
                ->map(fn ($moves) => round((float) $moves->sum(fn (SimStockMovement $m) => -$m->quantity * (float) $m->unit_cost), 2));
        }

        $source = $this->requestSource === '' ? null : SimStockLocation::query()->find((int) $this->requestSource);
        $sourceItems = $source === null ? new Collection : SimItem::query()->stockable()->where('warehouse_id', $source->id)->where('is_active', true)->orderBy('code')->get();
        $usageLocation = $this->usageLocation === '' ? null : SimStockLocation::query()->find((int) $this->usageLocation);
        $usageItems = $usageLocation === null ? collect() : SimItem::query()
            ->whereHas('batches', fn ($q) => $q->where('sim_stock_location_id', $usageLocation->id)->where('quantity', '>', 0))
            ->orderBy('code')->get()
            ->map(fn (SimItem $item) => ['item' => $item, 'available' => $ledger->available($item, $usageLocation)]);

        return $this->simView('livewire.simulation.logistics.distribution-index', 'Permintaan & Distribusi', [
            'transfers' => $transfers,
            'usages' => $usages,
            'usageValues' => $usageValues,
            'units' => $units,
            'warehouses' => self::warehouses(),
            'statuses' => StockTransferStatus::cases(),
            'canRequest' => LogisticsAccess::allows(SimAbility::RequestStock),
            'sourceItems' => $sourceItems,
            'sourceAvailable' => $source === null ? [] : $sourceItems->mapWithKeys(fn (SimItem $item) => [$item->id => $ledger->available($item, $source)])->all(),
            'usageItems' => $usageItems,
            'selectedUsageItem' => $this->usageItem === '' ? null : SimItem::query()->find((int) $this->usageItem),
        ]);
    }
}
