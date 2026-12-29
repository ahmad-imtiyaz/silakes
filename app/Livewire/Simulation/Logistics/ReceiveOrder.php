<?php

namespace App\Livewire\Simulation\Logistics;

use App\Actions\Simulation\Logistics\ReceiveGoods;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimAsset;
use App\Models\Simulation\SimGoodsReceipt;
use App\Models\Simulation\SimItem;
use App\Models\Simulation\SimPurchaseOrder;
use App\Models\Simulation\SimPurchaseOrderLine;
use App\Models\SimWorkspace;
use App\Simulation\Logistics\BarcodeResolver;
use App\Simulation\Logistics\LogisticsAccess;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Satu pesanan: isi, sisa, riwayat penerimaan, dan formulir terima barang (dokumen Bu Arum:
 * "Cocokkan barang dengan pesanan. Verifikasi kuantitas dan kondisi. Catat bets dan kedaluwarsa
 * jika berlaku. Tambah stok hanya untuk jumlah yang diterima dan lolos").
 * Jumlah boleh diisi per kemasan (mis. 10 box), lalu disimpan dalam satuan dasar.
 */
class ReceiveOrder extends Component
{
    use InteractsWithSimulation;

    #[Locked]
    public int $orderId;

    /** @var list<array{line_id: int, unit: string, delivered: string, accepted: string, condition_note: string, batch_number: string, expires_on: string}> */
    public array $entries = [];

    public string $deliveryNote = '';

    public string $notes = '';

    /** Kolom pindai kode batang (Tahap 3): kode barang atau kode barang/nomor bets. */
    public string $scanCode = '';

    /** Baris pesanan yang cocok dengan pindai terakhir (disorot). */
    public ?int $highlightLineId = null;

    /** @var array{tone: string, text: string}|null hasil pindai terakhir */
    public ?array $scanResult = null;

    /** Bukti penerimaan terakhir yang dibuat di halaman ini (untuk tautan cetak). */
    #[Locked]
    public ?int $lastReceiptId = null;

    private ?SimPurchaseOrder $cachedOrder = null;

    public function mount(SimWorkspace $workspace, int $order): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        abort_unless(LogisticsAccess::canOpen(), 403, 'Halaman ini untuk peran logistik (U-05C).');
        $this->orderId = SimPurchaseOrder::query()->findOrFail($order)->id;
        $this->resetForm();
    }

    public function resetForm(): void
    {
        $this->entries = [];
        $this->deliveryNote = '';
        $this->notes = '';

        foreach ($this->order()->lines as $line) {
            if ($line->remaining() > 0) {
                $this->entries[] = self::blankEntry($line->id);
            }
        }

        $this->resetValidation();
    }

    /** Satu baris pesanan diterima dalam beberapa bets. */
    public function addBatch(int $lineId): void
    {
        $position = collect($this->entries)->keys()->last(fn (int $key) => $this->entries[$key]['line_id'] === $lineId);
        $entries = [];

        foreach ($this->entries as $key => $existing) {
            $entries[] = $existing;

            if ($key === $position) {
                $entries[] = self::blankEntry($lineId);
            }
        }

        if ($position === null) {
            $entries[] = self::blankEntry($lineId);
        }

        $this->entries = $entries;
    }

    public function removeEntry(int $index): void
    {
        $lineId = $this->entries[$index]['line_id'] ?? null;

        // Baris pertama setiap barang tetap ada; yang dihapus hanya bets tambahan.
        if ($lineId !== null && collect($this->entries)->where('line_id', $lineId)->count() > 1) {
            $this->entries = array_values(array_filter($this->entries, fn (int $key) => $key !== $index, ARRAY_FILTER_USE_KEY));
        }
    }

    /**
     * Pindai label barang → baris pesanan barang itu disorot ("cocokkan barang dengan pesanan").
     * Label bets (KODE/BETS) juga mengisi nomor bets pada isian kosong pertama barang itu.
     */
    public function scan(): void
    {
        $code = BarcodeResolver::normalize($this->scanCode);
        $this->scanCode = '';

        if ($code === '') {
            return;
        }

        [$itemCode, $batchNumber] = array_pad(explode(BarcodeResolver::SEPARATOR, $code, 2), 2, null);
        $item = SimItem::query()->where('code', $itemCode)->first();

        if ($item === null) {
            $this->highlightLineId = null;
            $this->scanResult = ['tone' => 'danger', 'text' => "Kode {$code} tidak dikenal di ruang ini."];

            return;
        }

        $line = $this->order()->lines->firstWhere('sim_item_id', $item->id);

        if ($line === null) {
            $this->highlightLineId = null;
            $this->scanResult = ['tone' => 'danger', 'text' => "{$item->name} tidak ada di pesanan {$this->order()->po_number}. Jangan diterima dari pesanan ini; kembalikan ke pengirim atau periksa pesanan lain."];

            return;
        }

        $this->highlightLineId = $line->id;

        if ($line->remaining() <= 0) {
            $this->scanResult = ['tone' => 'warning', 'text' => "{$item->name} ada di pesanan, tetapi sudah diterima seluruhnya. Kelebihan tidak boleh ditambahkan ke stok."];

            return;
        }

        $filled = '';
        if ($batchNumber !== null && $batchNumber !== '' && $item->has_expiry) {
            foreach ($this->entries as $index => $entry) {
                if ($entry['line_id'] === $line->id && $entry['batch_number'] === '') {
                    $this->entries[$index]['batch_number'] = $batchNumber;
                    $filled = " Nomor bets {$batchNumber} diisikan.";
                    break;
                }
            }
        }

        $this->scanResult = ['tone' => 'success', 'text' => "{$item->name} cocok dengan pesanan: sisa {$item->quantityLabel($line->remaining())}.{$filled}"];
    }

    public function receive(ReceiveGoods $receive): void
    {
        $this->validate([
            'entries.*.delivered' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'entries.*.accepted' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'entries.*.unit' => ['required', 'in:base,package'],
            'entries.*.condition_note' => ['nullable', 'string', 'max:200'],
            'entries.*.batch_number' => ['nullable', 'string', 'max:40'],
            'entries.*.expires_on' => ['nullable', 'date'],
            'deliveryNote' => ['nullable', 'string', 'max:50'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], attributes: [
            'entries.*.delivered' => 'jumlah datang', 'entries.*.accepted' => 'jumlah lolos', 'entries.*.condition_note' => 'kondisi',
            'entries.*.batch_number' => 'nomor bets', 'entries.*.expires_on' => 'tanggal kedaluwarsa', 'deliveryNote' => 'no. surat jalan',
        ]);

        $order = $this->order();
        $lines = $order->lines->keyBy('id');
        $rows = [];

        foreach ($this->entries as $entry) {
            $line = $lines->get($entry['line_id']);

            if ($line === null) {
                continue;
            }

            $packages = $entry['unit'] === 'package';
            $rows[] = [
                'line_id' => $line->id,
                'delivered' => $line->item->toBaseQuantity((int) $entry['delivered'], $packages),
                'accepted' => $line->item->toBaseQuantity((int) $entry['accepted'], $packages),
                'condition_note' => $entry['condition_note'],
                'batch_number' => $entry['batch_number'],
                'expires_on' => $entry['expires_on'],
            ];
        }

        $receipt = $this->attempt(fn () => $receive->handle($order, $rows, $this->deliveryNote, $this->notes));

        if ($receipt instanceof SimGoodsReceipt) {
            $this->cachedOrder = null;
            $this->lastReceiptId = $receipt->id;
            $this->resetForm();
            $this->highlightLineId = null;
            $this->scanResult = null;
            $assets = SimAsset::query()->whereIn('sim_goods_receipt_line_id', $receipt->lines()->pluck('id'))->orderBy('asset_number')->pluck('asset_number');
            Flux::toast("Bukti penerimaan {$receipt->receipt_number} terbit. ".($assets->isEmpty()
                ? 'Stok bertambah sebesar jumlah yang lolos.'
                : "{$assets->count()} aset terbentuk ({$assets->implode(', ')}); tempatkan ke unit lewat menu Aset & Penyusutan."), heading: 'Barang diterima', variant: 'success');
        }
    }

    private function order(): SimPurchaseOrder
    {
        return $this->cachedOrder ??= SimPurchaseOrder::query()->with(['supplier', 'location', 'lines.item'])->findOrFail($this->orderId);
    }

    /**
     * @return array{line_id: int, unit: string, delivered: string, accepted: string, condition_note: string, batch_number: string, expires_on: string}
     */
    private static function blankEntry(int $lineId): array
    {
        return ['line_id' => $lineId, 'unit' => 'base', 'delivered' => '', 'accepted' => '', 'condition_note' => '', 'batch_number' => '', 'expires_on' => ''];
    }

    public function render(): View
    {
        $this->cachedOrder = null;
        $order = $this->order();
        $receipts = SimGoodsReceipt::query()
            ->with(['lines.item', 'lines.assets', 'receiver:id,name'])
            ->where('sim_purchase_order_id', $order->id)
            ->latest('received_at')
            ->latest('id')
            ->get();

        return $this->simView('livewire.simulation.logistics.receive-order', 'Pesanan '.$order->po_number, [
            'order' => $order,
            'lines' => $order->lines->keyBy('id'),
            'receipts' => $receipts,
            'canReceive' => $order->status->isOpen() && LogisticsAccess::canManageAt($order->location),
            'remainingTotal' => $order->lines->sum(fn (SimPurchaseOrderLine $line) => $line->remaining()),
            'lastReceipt' => $this->lastReceiptId === null ? null : $receipts->firstWhere('id', $this->lastReceiptId),
        ]);
    }
}
