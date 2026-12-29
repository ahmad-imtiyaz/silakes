<?php

namespace App\Models\Simulation;

use App\Models\Concerns\BelongsToWorkspace;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Mutasi aset U-05C (MTA-): penempatan dari gudang ke unit, pindah antarunit, atau kembali ke gudang.
 * Dasar berita acara serah terima aset.
 */
#[Fillable(['sim_workspace_id', 'sim_facility_id', 'movement_number', 'sim_asset_id', 'from_location_id', 'to_location_id', 'moved_at', 'reason', 'moved_by', 'mover_sim_role'])]
class SimAssetMovement extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'moved_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<SimAsset, $this>
     */
    public function asset(): BelongsTo
    {
        return $this->belongsTo(SimAsset::class, 'sim_asset_id');
    }

    /**
     * @return BelongsTo<SimStockLocation, $this>
     */
    public function fromLocation(): BelongsTo
    {
        return $this->belongsTo(SimStockLocation::class, 'from_location_id');
    }

    /**
     * @return BelongsTo<SimStockLocation, $this>
     */
    public function toLocation(): BelongsTo
    {
        return $this->belongsTo(SimStockLocation::class, 'to_location_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function mover(): BelongsTo
    {
        return $this->belongsTo(User::class, 'moved_by');
    }
}
