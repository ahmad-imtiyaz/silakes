<?php

namespace App\Models\Simulation;

use App\Enums\StockOpnameStatus;
use App\Models\Concerns\BelongsToWorkspace;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Stok opname satu lokasi (dokumen Bu Arum: "Bandingkan hitungan fisik dan saldo sistem. Simpan
 * alasan selisih, persetujuan koreksi, dan saldo setelah koreksi").
 */
#[Fillable(['sim_workspace_id', 'sim_facility_id', 'opname_number', 'sim_stock_location_id', 'status', 'started_at', 'counted_by', 'counter_sim_role', 'submitted_at', 'decided_at', 'decided_by', 'decision_note', 'cancelled_at', 'cancel_reason', 'notes'])]
class SimStockOpname extends Model
{
    use BelongsToWorkspace;

    /** Nilai reference_type di kartu stok untuk dokumen ini. */
    public const REFERENCE = 'stock_opname';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => StockOpnameStatus::class,
            'started_at' => 'datetime',
            'submitted_at' => 'datetime',
            'decided_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<SimStockLocation, $this>
     */
    public function location(): BelongsTo
    {
        return $this->belongsTo(SimStockLocation::class, 'sim_stock_location_id');
    }

    /**
     * @return HasMany<SimStockOpnameLine, $this>
     */
    public function lines(): HasMany
    {
        return $this->hasMany(SimStockOpnameLine::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function counter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'counted_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }
}
