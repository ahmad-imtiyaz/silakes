<?php

namespace App\Actions\Simulation\Logistics;

use App\Enums\AssetDisposalReason;
use App\Enums\AssetDisposalStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimAsset;
use App\Models\Simulation\SimAssetDisposal;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Petugas Gudang Umum mengajukan penghapusan aset (`PHA-`) dengan alasan rusak berat, hilang, atau usang.
 * Satu aset hanya punya satu pengajuan yang menunggu keputusan.
 */
class RequestAssetDisposal
{
    public function __construct(private SimContext $sim) {}

    public function handle(SimAsset $asset, AssetDisposalReason $reason, string $explanation): SimAssetDisposal
    {
        $this->sim->authorize(SimAbility::ManageAssets);
        $this->sim->assertInWorkspace($asset);

        $explanation = LogisticsRules::text($explanation);

        if ($explanation === null || mb_strlen($explanation) < 10) {
            throw new BusinessRuleException('Tulis keterangan penghapusan (minimal 10 karakter), mis. hasil pemeriksaan kondisi.');
        }

        return DB::transaction(function () use ($asset, $reason, $explanation): SimAssetDisposal {
            $asset = SimAsset::query()->lockForUpdate()->findOrFail($asset->id);

            if ($asset->isDisposed()) {
                throw new BusinessRuleException("Aset {$asset->asset_number} sudah dihapus.");
            }

            if ($asset->disposals()->where('status', AssetDisposalStatus::Submitted->value)->exists()) {
                throw new BusinessRuleException("Aset {$asset->asset_number} sudah diajukan penghapusan dan menunggu keputusan.");
            }

            $disposal = SimAssetDisposal::query()->create([
                'sim_facility_id' => $asset->sim_facility_id,
                'disposal_number' => $this->sim->numbers->logisticsNumber($this->sim->workspace(), 'PHA'),
                'sim_asset_id' => $asset->id,
                'reason' => $reason,
                'explanation' => $explanation,
                'status' => AssetDisposalStatus::Submitted,
                'requested_at' => now(),
                'requested_by' => auth()->id(),
                'requester_sim_role' => $this->sim->current->role()?->value,
            ]);

            $this->sim->activity->log('asset_disposal_requested', "Mengajukan penghapusan aset {$asset->asset_number} {$asset->name} ({$disposal->disposal_number})", $disposal, [
                'asset' => $asset->asset_number,
                'reason' => $reason->value,
            ], $explanation);

            return $disposal;
        });
    }
}
