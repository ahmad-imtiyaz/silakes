<?php

namespace App\Livewire\Simulation\Logistics;

use App\Actions\Simulation\Logistics\ReceiveGoods;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimGoodsReceipt;
use App\Models\Simulation\SimPurchaseOrder;
use App\Models\Simulation\SimPurchaseOrderLine;
use App\Models\SimWorkspace;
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
            Flux::toast("Bukti penerimaan {$receipt->receipt_number} terbit. Stok bertambah sebesar jumlah yang lolos.", heading: 'Barang diterima', variant: 'success');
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
            ->with(['lines.item', 'receiver:id,name'])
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
