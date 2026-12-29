<?php

namespace App\Models\Simulation;

use App\Enums\AssetDisposalReason;
use App\Enums\AssetDisposalStatus;
use App\Models\Concerns\BelongsToWorkspace;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pengajuan penghapusan aset U-05C (PHA-): diajukan Petugas Gudang Umum dengan alasan, diputuskan Pemberi
 * Persetujuan. Nilai buku dibekukan saat disetujui.
 */
#[Fillable(['sim_workspace_id', 'sim_facility_id', 'disposal_number', 'sim_asset_id', 'reason', 'explanation', 'book_value', 'status', 'requested_at', 'requested_by', 'requester_sim_role', 'decided_at', 'decided_by', 'decision_note'])]
class SimAssetDisposal extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'reason' => AssetDisposalReason::class,
            'book_value' => 'decimal:2',
            'status' => AssetDisposalStatus::class,
            'requested_at' => 'datetime',
            'decided_at' => 'datetime',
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
}
