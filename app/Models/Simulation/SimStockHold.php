<?php

namespace App\Models\Simulation;

use App\Enums\StockHoldReason;
use App\Enums\StockHoldStatus;
use App\Models\Concerns\BelongsToWorkspace;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Stok tertahan (dokumen Bu Arum: "Blokir pengeluaran stok rusak, kedaluwarsa, atau ditarik. Simpan
 * nomor bets, penyebab, lokasi tujuan, dan bukti retur atau pemusnahan"). Stoknya dipindah ke Area
 * Karantina sehingga tidak bisa dikirim atau dipakai.
 */
#[Fillable(['sim_workspace_id', 'sim_facility_id', 'hold_number', 'sim_item_id', 'batch_number', 'expires_on', 'source_location_id', 'quarantine_location_id', 'quarantine_batch_id', 'quantity', 'reason', 'cause', 'status', 'held_at', 'held_by', 'holder_sim_role', 'disposal_requested_at', 'disposal_requested_by', 'disposal_request_note', 'decided_at', 'decided_by', 'decision_note', 'sim_supplier_id', 'follow_up_number', 'follow_up_at', 'follow_up_by', 'follow_up_note'])]
class SimStockHold extends Model
{
    use BelongsToWorkspace;

    /** Nilai reference_type di kartu stok untuk dokumen ini (tahan, retur, dan pemusnahan). */
    public const REFERENCE = 'stock_hold';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'reason' => StockHoldReason::class,
            'status' => StockHoldStatus::class,
            'expires_on' => 'date',
            'quantity' => 'integer',
            'held_at' => 'datetime',
            'disposal_requested_at' => 'datetime',
            'decided_at' => 'datetime',
            'follow_up_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<SimItem, $this>
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(SimItem::class, 'sim_item_id')->withTrashed();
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
    public function quarantine(): BelongsTo
    {
        return $this->belongsTo(SimStockLocation::class, 'quarantine_location_id');
    }

    /**
     * @return BelongsTo<SimStockBatch, $this>
     */
    public function quarantineBatch(): BelongsTo
    {
        return $this->belongsTo(SimStockBatch::class, 'quarantine_batch_id');
    }

    /**
     * @return BelongsTo<SimSupplier, $this>
     */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(SimSupplier::class, 'sim_supplier_id')->withTrashed();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function holder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'held_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function disposalRequester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disposal_requested_by');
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
    public function followUpUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'follow_up_by');
    }
}
