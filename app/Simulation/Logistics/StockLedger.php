<?php

namespace App\Simulation\Logistics;

use App\Enums\StockMovementType;
use App\Enums\StockTransferStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimItem;
use App\Models\Simulation\SimStockBatch;
use App\Models\Simulation\SimStockLocation;
use App\Models\Simulation\SimStockMovement;
use App\Models\Simulation\SimStockTransferLine;
use App\Simulation\CurrentWorkspace;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use LogicException;

/**
 * Kartu stok U-05C. Satu-satunya jalan untuk mengubah saldo: setiap perubahan
 * sim_stock_batches.quantity selalu disertai satu baris sim_stock_movements beserta
 * saldo barang di lokasi itu sesudahnya (seperti buku tabungan).
 *
 * Pengeluaran (kirim, pakai) memilih bets otomatis: kedaluwarsa terdekat dulu (FEFO),
 * lalu yang masuk lebih awal (FIFO). Bets kedaluwarsa dan stok di karantina dilewati.
 * Pemanggil wajib membungkus pemakaian kelas ini dalam DB::transaction.
 */
class StockLedger
{
    /** Baris yang ditulis saat paket data disalin tidak dicatat atas nama pengguna. */
    private bool $fromDataset = false;

    public function __construct(private CurrentWorkspace $current) {}

    /** Salinan yang mencatat baris kartu stok tanpa pengguna (untuk penyalin paket data). */
    public function forDataset(): static
    {
        $ledger = clone $this;
        $ledger->fromDataset = true;

        return $ledger;
    }

    /** Saldo barang di satu lokasi: semua bets, termasuk yang kedaluwarsa. */
    public function balance(SimItem $item, SimStockLocation $location): int
    {
        return (int) SimStockBatch::query()
            ->where('sim_item_id', $item->id)
            ->where('sim_stock_location_id', $location->id)
            ->sum('quantity');
    }

    /** Stok layak keluar: saldo bets yang belum kedaluwarsa dan bukan di karantina. */
    public function available(SimItem $item, SimStockLocation $location): int
    {
        return (int) $this->issuableBatches($item, $location)->sum('quantity');
    }

    /**
     * Jumlah yang sudah dikirim gudang tetapi belum diterima unit (tidak dihitung di saldo mana pun).
     */
    public function inTransit(SimItem $item, ?SimStockLocation $destination = null): int
    {
        return (int) SimStockTransferLine::query()
            ->where('sim_item_id', $item->id)
            ->whereHas('transfer', fn ($q) => $q->where('status', StockTransferStatus::InTransit->value)
                ->when($destination, fn ($q) => $q->where('destination_location_id', $destination?->id)))
            ->sum('shipped_quantity');
    }

    /**
     * Bets layak keluar, sudah urut FEFO lalu FIFO.
     *
     * @return Collection<int, SimStockBatch>
     */
    public function issuableBatches(SimItem $item, SimStockLocation $location, bool $lock = false): Collection
    {
        if ($location->isQuarantine()) {
            return new Collection;
        }

        $query = SimStockBatch::query()
            ->where('sim_item_id', $item->id)
            ->where('sim_stock_location_id', $location->id)
            ->where('quantity', '>', 0)
            ->where(fn ($q) => $q->whereNull('expires_on')->orWhereDate('expires_on', '>', now()->toDateString()))
            ->orderByRaw('case when expires_on is null then 1 else 0 end')
            ->orderBy('expires_on')
            ->orderBy('received_at')
            ->orderBy('id');

        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->get();
    }

    /**
     * Pilih bets untuk dikeluarkan (FEFO, lalu FIFO). Ditolak bila stok layak kurang.
     *
     * @return list<array{batch: SimStockBatch, quantity: int}>
     */
    public function allocate(SimItem $item, SimStockLocation $location, int $quantity): array
    {
        if ($quantity <= 0) {
            throw new BusinessRuleException('Jumlah harus lebih dari nol.');
        }

        $batches = $this->issuableBatches($item, $location, lock: true);
        $available = (int) $batches->sum('quantity');

        if ($quantity > $available) {
            throw new BusinessRuleException("Stok layak {$item->name} di {$location->name} hanya {$item->quantityLabel($available)}, sedangkan yang diminta {$item->quantityLabel($quantity)}. Bets kedaluwarsa dan stok di karantina tidak ikut dihitung.");
        }

        $plan = [];
        $left = $quantity;

        foreach ($batches as $batch) {
            if ($left === 0) {
                break;
            }

            $take = min($left, $batch->quantity);
            $plan[] = ['batch' => $batch, 'quantity' => $take];
            $left -= $take;
        }

        return $plan;
    }

    /**
     * Stok masuk ke satu bets di satu lokasi (bets dibuat bila belum ada).
     */
    public function stockIn(
        SimItem $item,
        SimStockLocation $location,
        BatchData $data,
        int $quantity,
        StockMovementType $type,
        ?StockReference $reference = null,
        ?string $note = null,
        ?CarbonInterface $at = null,
    ): SimStockMovement {
        if ($quantity <= 0) {
            throw new LogicException('Jumlah stok masuk harus positif.');
        }

        $batch = SimStockBatch::query()
            ->where('sim_item_id', $item->id)
            ->where('sim_stock_location_id', $location->id)
            ->where('batch_number', $data->batchNumber)
            ->lockForUpdate()
            ->first();

        if ($batch === null) {
            $batch = SimStockBatch::query()->create([
                'sim_item_id' => $item->id,
                'sim_stock_location_id' => $location->id,
                'batch_number' => $data->batchNumber,
                'expires_on' => $data->expiresOn?->toDateString(),
                'unit_cost' => round($data->unitCost, 2),
                'received_at' => $data->receivedAt,
                'quantity' => 0,
            ]);
        } elseif ($batch->expires_on?->toDateString() !== $data->expiresOn?->toDateString()) {
            throw new BusinessRuleException("Bets {$data->batchNumber} untuk {$item->name} sudah tercatat dengan tanggal kedaluwarsa "
                .($batch->expires_on?->translatedFormat('d M Y') ?? 'kosong').'. Periksa lagi nomor bets atau tanggalnya.');
        } elseif ($batch->quantity > 0 && abs((float) $batch->unit_cost - $data->unitCost) >= 0.005) {
            // Bets yang sama datang lagi dengan harga lain: harga satuan bets menjadi rata-rata tertimbang.
            $batch->unit_cost = round(($batch->quantity * (float) $batch->unit_cost + $quantity * $data->unitCost) / ($batch->quantity + $quantity), 2);
        } elseif ($batch->quantity === 0) {
            $batch->unit_cost = round($data->unitCost, 2);
        }

        return $this->write($batch, $quantity, $type, $reference, $note, $at, $data->unitCost);
    }

    /**
     * Stok keluar dari satu bets. Saldo bets tidak boleh menjadi negatif.
     */
    public function stockOut(
        SimStockBatch $batch,
        int $quantity,
        StockMovementType $type,
        ?StockReference $reference = null,
        ?string $note = null,
        ?CarbonInterface $at = null,
    ): SimStockMovement {
        if ($quantity <= 0) {
            throw new LogicException('Jumlah stok keluar harus positif.');
        }

        $batch = SimStockBatch::query()->lockForUpdate()->findOrFail($batch->id);

        if ($quantity > $batch->quantity) {
            throw new BusinessRuleException("Saldo bets {$batch->batch_number} hanya {$batch->quantity}; tidak bisa mengeluarkan {$quantity}.");
        }

        return $this->write($batch, -$quantity, $type, $reference, $note, $at, (float) $batch->unit_cost);
    }

    private function write(
        SimStockBatch $batch,
        int $signedQuantity,
        StockMovementType $type,
        ?StockReference $reference,
        ?string $note,
        ?CarbonInterface $at,
        float $unitCost,
    ): SimStockMovement {
        $batch->quantity += $signedQuantity;
        $batch->save();

        $location = $batch->location;

        return SimStockMovement::query()->create([
            'sim_facility_id' => $location->sim_facility_id,
            'sim_item_id' => $batch->sim_item_id,
            'sim_stock_location_id' => $batch->sim_stock_location_id,
            'sim_stock_batch_id' => $batch->id,
            'type' => $type,
            'quantity' => $signedQuantity,
            'balance_after' => (int) SimStockBatch::query()
                ->where('sim_item_id', $batch->sim_item_id)
                ->where('sim_stock_location_id', $batch->sim_stock_location_id)
                ->sum('quantity'),
            'unit_cost' => round($unitCost, 2),
            'reference_type' => $reference?->type,
            'reference_id' => $reference?->id,
            'reference_number' => $reference?->number,
            'note' => $note,
            'moved_at' => $at ?? now(),
            'user_id' => $this->fromDataset ? null : auth()->id(),
            'sim_role' => $this->fromDataset ? null : $this->current->role()?->value,
        ]);
    }
}
