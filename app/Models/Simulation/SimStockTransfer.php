<?php

namespace App\Models\Simulation;

use App\Enums\StockMovementType;
use App\Enums\StockTransferStatus;
use App\Models\Concerns\BelongsToWorkspace;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Permintaan barang unit pemakai ke satu gudang, sampai serah terima (dokumen Bu Arum:
 * "Catat permintaan dan persetujuan. Kurangi saldo sumber saat dikirim, lacak barang dalam
 * perjalanan, dan tambah saldo tujuan saat diterima").
 */
#[Fillable(['sim_workspace_id', 'sim_facility_id', 'transfer_number', 'source_location_id', 'destination_location_id', 'status', 'requested_at', 'requested_by', 'requester_sim_role', 'decided_at', 'decided_by', 'decision_note', 'shipped_at', 'shipped_by', 'ship_note', 'received_at', 'received_by', 'receive_note', 'cancelled_at', 'cancel_reason', 'notes'])]
class SimStockTransfer extends Model
{
    use BelongsToWorkspace;

    /** Nilai reference_type di kartu stok untuk dokumen ini. */
    public const REFERENCE = 'stock_transfer';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => StockTransferStatus::class,
            'requested_at' => 'datetime',
            'decided_at' => 'datetime',
            'shipped_at' => 'datetime',
            'received_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<SimStockLocation, $this>
     */
    public function source(): BelongsTo
    {
        return $this->belongsTo(SimStockLocation::class, 'source_location_id');
    }

    /**
     * @return BelongsTo<SimStockLocation, $this>
     */
    public function destination(): BelongsTo
    {
        return $this->belongsTo(SimStockLocation::class, 'destination_location_id');
    }

    /**
     * @return HasMany<SimStockTransferLine, $this>
     */
    public function lines(): HasMany
    {
        return $this->hasMany(SimStockTransferLine::class);
    }

    /**
     * Baris kartu stok "kirim ke unit" milik permintaan ini: bets yang sedang/sudah dalam perjalanan.
     *
     * @return HasMany<SimStockMovement, $this>
     */
    public function shipments(): HasMany
    {
        return $this->hasMany(SimStockMovement::class, 'reference_id')
            ->where('reference_type', self::REFERENCE)
            ->where('type', StockMovementType::TransferOut->value);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function shipper(): BelongsTo
    {
        return $this->belongsTo(User::class, 'shipped_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }
}
