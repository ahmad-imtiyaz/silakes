<?php

namespace App\Livewire\Simulation\Logistics;

use App\Actions\Simulation\Logistics\HoldStock;
use App\Actions\Simulation\Logistics\ResolveStockHold;
use App\Enums\SimAbility;
use App\Enums\StockHoldReason;
use App\Enums\StockHoldStatus;
use App\Enums\StockLocationType;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimItem;
use App\Models\Simulation\SimStockBatch;
use App\Models\Simulation\SimStockHold;
use App\Models\Simulation\SimStockLocation;
use App\Models\Simulation\SimSupplier;
use App\Models\SimWorkspace;
use App\Simulation\Logistics\LogisticsAccess;
use Carbon\CarbonImmutable;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * U-05C "Retur dan penarikan" (dokumen Bu Arum: "Blokir pengeluaran stok rusak, kedaluwarsa, atau
 * ditarik. Simpan nomor bets, penyebab, lokasi tujuan, dan bukti retur atau pemusnahan"; keluaran
 * "Daftar stok tertahan dan tindak lanjut"). Tambahan: pemberitahuan penarikan tiruan dari paket data.
 */
class HoldIndex extends Component
{
    use InteractsWithSimulation;
    use WithPagination;

    public const VIEWS = ['tertahan' => 'Belum ditindaklanjuti', 'selesai' => 'Sudah diretur / dimusnahkan', 'semua' => 'Semua'];

    #[Url(as: 'tampil')]
    public string $view = 'tertahan';

    // Formulir tahan stok
    public string $holdLocation = '';

    public string $holdBatch = '';

    public string $holdQuantity = '';

    public string $holdReason = '';

    public string $holdCause = '';

    // Tindak lanjut
    public ?int $activeHoldId = null;

    public string $returnSupplier = '';

    public string $note = '';

    public function mount(SimWorkspace $workspace): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        abort_unless(LogisticsAccess::canOpen(), 403, 'Halaman ini untuk peran logistik (U-05C).');

        if (! array_key_exists($this->view, self::VIEWS)) {
            $this->view = 'tertahan';
        }
    }

    public function updated(string $property): void
    {
        if ($property === 'view') {
            $this->resetPage();
        }

        if ($property === 'holdLocation') {
            $this->holdBatch = '';
        }
    }

    /** Formulir tahan stok kosong (pilih lokasi dan bets sendiri). */
    public function openHold(): void
    {
        $this->resetValidation();
        $this->holdLocation = (string) LogisticsAccess::manageableLocations()->first()?->id;
        $this->holdBatch = '';
        $this->holdQuantity = '';
        $this->holdReason = StockHoldReason::Damaged->value;
        $this->holdCause = '';
        Flux::modal('hold-form')->show();
    }

    /** Formulir tahan stok untuk satu bets (dari pemberitahuan penarikan atau daftar bets kedaluwarsa). */
    public function openHoldBatch(int $batchId): void
    {
        $batch = SimStockBatch::query()->findOrFail($batchId);
        $recall = collect(self::recallNotices($this->workspace))->first(fn (array $notice) => $notice['item']?->id === $batch->sim_item_id && $notice['batch'] === $batch->batch_number);

        $this->resetValidation();
        $this->holdLocation = (string) $batch->sim_stock_location_id;
        $this->holdBatch = (string) $batch->id;
        $this->holdQuantity = (string) $batch->quantity;
        $this->holdReason = match (true) {
            $recall !== null => StockHoldReason::Recalled->value,
            $batch->expires_on?->isPast() === true => StockHoldReason::Expired->value,
            default => StockHoldReason::Damaged->value,
        };
        $this->holdCause = $recall !== null ? "Pemberitahuan penarikan {$recall['number']}" : '';
        Flux::modal('hold-form')->show();
    }

    public function hold(HoldStock $hold): void
    {
        $this->validate([
            'holdBatch' => ['required', 'integer'],
            'holdQuantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'holdReason' => ['required', 'in:'.implode(',', array_column(StockHoldReason::cases(), 'value'))],
            'holdCause' => ['required', 'string', 'min:5', 'max:300'],
        ], attributes: ['holdBatch' => 'bets', 'holdQuantity' => 'jumlah', 'holdReason' => 'jenis', 'holdCause' => 'penyebab']);

        $result = $this->attempt(fn () => $hold->handle(
            SimStockBatch::query()->findOrFail((int) $this->holdBatch),
            (int) $this->holdQuantity,
            StockHoldReason::from($this->holdReason),
            $this->holdCause,
        ));

        if ($result instanceof SimStockHold) {
            Flux::modal('hold-form')->close();
            Flux::toast("{$result->hold_number}: stok dipindah ke {$result->quarantine->name} dan tidak bisa dikirim atau dipakai.", variant: 'success');
        }
    }

    public function openReturn(int $holdId): void
    {
        $hold = SimStockHold::query()->with('item')->findOrFail($holdId);
        $recall = collect(self::recallNotices($this->workspace))->first(fn (array $notice) => $notice['item']?->id === $hold->sim_item_id && $notice['batch'] === $hold->batch_number);

        $this->openFollowUp($hold->id, 'return-form');
        $this->returnSupplier = (string) ($recall['supplier']->id ?? $hold->item->default_supplier_id ?? '');
    }

    public function openDisposal(int $holdId): void
    {
        $this->openFollowUp($holdId, 'disposal-form');
    }

    public function openApproveDisposal(int $holdId): void
    {
        $this->openFollowUp($holdId, 'approve-disposal');
    }

    public function openRejectDisposal(int $holdId): void
    {
        $this->openFollowUp($holdId, 'reject-disposal');
    }

    private function openFollowUp(int $holdId, string $modal): void
    {
        $this->resetValidation();
        $this->activeHoldId = SimStockHold::query()->findOrFail($holdId)->id;
        $this->note = '';
        Flux::modal($modal)->show();
    }

    public function returnStock(ResolveStockHold $resolve): void
    {
        $this->validate([
            'returnSupplier' => ['required', 'integer'],
            'note' => ['nullable', 'string', 'max:500'],
        ], attributes: ['returnSupplier' => 'pemasok', 'note' => 'catatan']);

        $this->finish($this->attempt(fn () => $resolve->returnToSupplier($this->activeHold(), SimSupplier::query()->findOrFail((int) $this->returnSupplier), $this->note)), 'return-form', 'Stok diretur ke pemasok dan keluar dari Area Karantina.');
    }

    public function requestDisposal(ResolveStockHold $resolve): void
    {
        $this->validate(['note' => ['required', 'string', 'min:5', 'max:500']], attributes: ['note' => 'alasan / cara pemusnahan']);
        $this->finish($this->attempt(fn () => $resolve->requestDisposal($this->activeHold(), $this->note)), 'disposal-form', 'Pemusnahan diajukan. Menunggu keputusan Pemberi Persetujuan.');
    }

    public function approveDisposal(ResolveStockHold $resolve): void
    {
        $this->validate(['note' => ['nullable', 'string', 'max:500']]);
        $this->finish($this->attempt(fn () => $resolve->approveDisposal($this->activeHold(), $this->note)), 'approve-disposal', 'Pemusnahan disetujui. Stok keluar dari Area Karantina.');
    }

    public function rejectDisposal(ResolveStockHold $resolve): void
    {
        $this->validate(['note' => ['required', 'string', 'min:5', 'max:500']], attributes: ['note' => 'alasan penolakan']);
        $this->finish($this->attempt(fn () => $resolve->rejectDisposal($this->activeHold(), $this->note)), 'reject-disposal', 'Pengajuan pemusnahan ditolak. Stok kembali berstatus tertahan.');
    }

    private function finish(mixed $result, string $modal, string $message): void
    {
        if ($result instanceof SimStockHold) {
            Flux::modal($modal)->close();
            Flux::toast($message, variant: 'success');
        }
    }

    private function activeHold(): SimStockHold
    {
        return SimStockHold::query()->findOrFail((int) $this->activeHoldId);
    }

    /**
     * Pemberitahuan penarikan tiruan dari paket data, dengan lokasi yang masih menyimpan bets itu.
     *
     * @return list<array{number: string, supplier: ?SimSupplier, item: ?SimItem, batch: string, date: CarbonImmutable, reason: string, batches: Collection<int, SimStockBatch>}>
     */
    public static function recallNotices(SimWorkspace $workspace): array
    {
        $base = CarbonImmutable::instance($workspace->seeded_at ?? now());
        $notices = [];

        foreach ((array) ($workspace->datasetPayload()['recall_notices'] ?? []) as $notice) {
            $item = SimItem::query()->where('code', (string) ($notice['item'] ?? ''))->first();
            $batch = (string) ($notice['batch'] ?? '');

            $notices[] = [
                'number' => (string) ($notice['number'] ?? '–'),
                'supplier' => SimSupplier::query()->where('code', (string) ($notice['supplier'] ?? ''))->first(),
                'item' => $item,
                'batch' => $batch,
                'date' => $base->subDays((int) ($notice['days_ago'] ?? 0)),
                'reason' => (string) ($notice['reason'] ?? ''),
                'batches' => $item === null ? new Collection : SimStockBatch::query()->with('location')
                    ->where('sim_item_id', $item->id)
                    ->where('batch_number', $batch)
                    ->where('quantity', '>', 0)
                    ->whereHas('location', fn ($q) => $q->where('type', '!=', StockLocationType::Quarantine->value))
                    ->orderBy('sim_stock_location_id')
                    ->get(),
            ];
        }

        return $notices;
    }

    public function render(): View
    {
        $statuses = match ($this->view) {
            'tertahan' => [StockHoldStatus::Held, StockHoldStatus::DisposalRequested],
            'selesai' => [StockHoldStatus::Returned, StockHoldStatus::Disposed],
            default => StockHoldStatus::cases(),
        };

        $holds = SimStockHold::query()
            ->with(['item', 'source', 'supplier', 'holder:id,name'])
            ->whereIn('status', array_map(fn (StockHoldStatus $s) => $s->value, $statuses))
            ->latest('held_at')
            ->latest('id')
            ->paginate(15);

        // Bets kedaluwarsa yang masih di gudang/unit (dilewati FEFO, sebaiknya ditahan ke karantina).
        $expired = SimStockBatch::query()->with(['item', 'location'])
            ->where('quantity', '>', 0)
            ->whereNotNull('expires_on')
            ->whereDate('expires_on', '<=', now()->toDateString())
            ->whereHas('location', fn ($q) => $q->where('type', '!=', StockLocationType::Quarantine->value))
            ->orderBy('expires_on')
            ->get();

        $location = $this->holdLocation === '' ? null : SimStockLocation::query()->find((int) $this->holdLocation);
        $active = $this->activeHoldId === null ? null : SimStockHold::query()->with(['item', 'source'])->find($this->activeHoldId);

        return $this->simView('livewire.simulation.logistics.hold-index', 'Retur & Penarikan', [
            'holds' => $holds,
            'notices' => self::recallNotices($this->workspace),
            'expired' => $expired,
            'counts' => [
                'held' => SimStockHold::query()->where('status', StockHoldStatus::Held->value)->count(),
                'disposal_requested' => SimStockHold::query()->where('status', StockHoldStatus::DisposalRequested->value)->count(),
                'returned' => SimStockHold::query()->where('status', StockHoldStatus::Returned->value)->count(),
                'disposed' => SimStockHold::query()->where('status', StockHoldStatus::Disposed->value)->count(),
            ],
            'manageable' => LogisticsAccess::manageableLocations(),
            'locationBatches' => $location === null ? new Collection : SimStockBatch::query()->with('item')
                ->where('sim_stock_location_id', $location->id)->where('quantity', '>', 0)
                ->orderBy('sim_item_id')->orderBy('expires_on')->get(),
            'reasons' => StockHoldReason::cases(),
            'suppliers' => SimSupplier::query()->orderBy('code')->get(),
            'active' => $active,
            'canApprove' => LogisticsAccess::allows(SimAbility::ApproveLogistics),
            'canResolveAny' => LogisticsAccess::allows(SimAbility::ManagePharmacyStock) || LogisticsAccess::allows(SimAbility::ManageGeneralStock),
        ]);
    }
}
