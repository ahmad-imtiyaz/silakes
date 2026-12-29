<?php

namespace App\Models\Simulation;

use App\Models\Concerns\BelongsToWorkspace;
use App\Simulation\Logistics\BarcodeResolver;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Saldo satu bets barang di satu lokasi. Hanya diubah oleh StockLedger, yang selalu menulis
 * baris kartu stok (sim_stock_movements) untuk setiap perubahan.
 *
 * @property CarbonInterface|null $expires_on
 */
#[Fillable(['sim_workspace_id', 'sim_item_id', 'sim_stock_location_id', 'batch_number', 'expires_on', 'unit_cost', 'received_at', 'quantity'])]
class SimStockBatch extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'expires_on' => 'date',
            'unit_cost' => 'decimal:2',
            'received_at' => 'datetime',
            'quantity' => 'integer',
        ];
    }

    /** Kedaluwarsa bila tanggalnya hari ini atau sudah lewat. */
    public function isExpired(?CarbonInterface $today = null): bool
    {
        return $this->expires_on !== null && $this->expires_on->lte(($today ?? now())->copy()->startOfDay());
    }

    /** Sisa hari sampai kedaluwarsa (negatif bila sudah lewat), null bila tanpa kedaluwarsa. */
    public function daysToExpiry(?CarbonInterface $today = null): ?int
    {
        return $this->expires_on === null ? null : (int) ($today ?? now())->copy()->startOfDay()->diffInDays($this->expires_on, false);
    }

    /** Isi kode batang label bets (Tahap 3): kode barang/nomor bets. */
    public function barcode(): string
    {
        return BarcodeResolver::batchCode($this->item->code, $this->batch_number);
    }

    /**
     * @return BelongsTo<SimItem, $this>
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(SimItem::class, 'sim_item_id');
    }

    /**
     * @return BelongsTo<SimStockLocation, $this>
     */
    public function location(): BelongsTo
    {
        return $this->belongsTo(SimStockLocation::class, 'sim_stock_location_id');
    }

    /**
     * @return HasMany<SimStockMovement, $this>
     */
    public function movements(): HasMany
    {
        return $this->hasMany(SimStockMovement::class);
    }
}
