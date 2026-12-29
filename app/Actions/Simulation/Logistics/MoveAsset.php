<?php

namespace App\Actions\Simulation\Logistics;

use App\Enums\AssetDisposalStatus;
use App\Enums\AssetStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimAsset;
use App\Models\Simulation\SimAssetMovement;
use App\Models\Simulation\SimStockLocation;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Petugas Gudang Umum memindahkan aset (`MTA-`): penempatan dari gudang ke unit (status *dipakai*), pindah
 * antarunit, atau kembali ke gudang (status *di gudang*). Dasar berita acara serah terima aset.
 */
class MoveAsset
{
    public function __construct(private SimContext $sim) {}

    public function handle(SimAsset $asset, SimStockLocation $to, string $reason): SimAssetMovement
    {
        $this->sim->authorize(SimAbility::ManageAssets);
        $this->sim->assertInWorkspace($asset, $to);

        $reason = LogisticsRules::text($reason);

        if ($reason === null || mb_strlen($reason) < 5) {
            throw new BusinessRuleException('Tulis alasan atau keperluan mutasi (minimal 5 karakter).');
        }

        if ($to->isQuarantine()) {
            throw new BusinessRuleException('Aset ditempatkan di gudang atau unit pemakai, bukan di area karantina.');
        }

        return DB::transaction(function () use ($asset, $to, $reason): SimAssetMovement {
            $asset = SimAsset::query()->with('location')->lockForUpdate()->findOrFail($asset->id);

            if ($asset->isDisposed()) {
                throw new BusinessRuleException("Aset {$asset->asset_number} sudah dihapus.");
            }

            if ($asset->disposals()->where('status', AssetDisposalStatus::Submitted->value)->exists()) {
                throw new BusinessRuleException("Aset {$asset->asset_number} sedang diajukan penghapusan. Tunggu keputusan Pemberi Persetujuan.");
            }

            if ($asset->sim_stock_location_id === $to->id) {
                throw new BusinessRuleException("Aset {$asset->asset_number} sudah berada di {$to->name}.");
            }

            $from = $asset->location;
            $movement = SimAssetMovement::query()->create([
                'sim_facility_id' => $asset->sim_facility_id,
                'movement_number' => $this->sim->numbers->logisticsNumber($this->sim->workspace(), 'MTA'),
                'sim_asset_id' => $asset->id,
                'from_location_id' => $from?->id,
                'to_location_id' => $to->id,
                'moved_at' => now(),
                'reason' => $reason,
                'moved_by' => auth()->id(),
                'mover_sim_role' => $this->sim->current->role()?->value,
            ]);

            $asset->update([
                'sim_stock_location_id' => $to->id,
                'status' => $to->isWarehouse() ? AssetStatus::InStorage : AssetStatus::InUse,
            ]);

            $this->sim->activity->log('asset_moved', "Memindahkan aset {$asset->asset_number} {$asset->name} dari {$from?->name} ke {$to->name} ({$movement->movement_number})", $movement, [
                'asset' => $asset->asset_number,
                'from' => $from?->code,
                'to' => $to->code,
            ], $reason);

            return $movement;
        });
    }
}
