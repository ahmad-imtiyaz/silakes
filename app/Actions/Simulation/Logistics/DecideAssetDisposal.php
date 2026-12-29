<?php

namespace App\Actions\Simulation\Logistics;

use App\Enums\AssetDisposalStatus;
use App\Enums\AssetStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimAsset;
use App\Models\Simulation\SimAssetDisposal;
use App\Simulation\Logistics\DepreciationSchedule;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Pemberi Persetujuan memutuskan penghapusan aset. Bila disetujui: status aset *dihapus*, tanggal penghapusan
 * hari ini, nilai buku dibekukan (sesudah penyusutan bulan penghapusan, karena bulan itu masih disusutkan),
 * dan penyusutan berhenti sesudah bulan ini.
 */
class DecideAssetDisposal
{
    public function __construct(private SimContext $sim) {}

    public function approve(SimAssetDisposal $disposal, ?string $note = null): SimAssetDisposal
    {
        return $this->decide($disposal, true, LogisticsRules::text($note));
    }

    public function reject(SimAssetDisposal $disposal, string $reason): SimAssetDisposal
    {
        $reason = LogisticsRules::text($reason);

        if ($reason === null || mb_strlen($reason) < 5) {
            throw new BusinessRuleException('Tulis alasan penolakan (minimal 5 karakter).');
        }

        return $this->decide($disposal, false, $reason);
    }

    private function decide(SimAssetDisposal $disposal, bool $approved, ?string $note): SimAssetDisposal
    {
        $this->sim->authorize(SimAbility::ApproveLogistics);
        $this->sim->assertInWorkspace($disposal);

        return DB::transaction(function () use ($disposal, $approved, $note): SimAssetDisposal {
            $disposal = SimAssetDisposal::query()->lockForUpdate()->findOrFail($disposal->id);
            $asset = SimAsset::query()->lockForUpdate()->findOrFail($disposal->sim_asset_id);

            if ($disposal->status !== AssetDisposalStatus::Submitted) {
                throw new BusinessRuleException("Pengajuan {$disposal->disposal_number} berstatus {$disposal->status->label()}; hanya pengajuan yang menunggu yang bisa diputuskan.");
            }

            $values = ['status' => $approved ? AssetDisposalStatus::Approved : AssetDisposalStatus::Rejected,
                'decided_at' => now(), 'decided_by' => auth()->id(), 'decision_note' => $note];

            if ($approved) {
                $values['book_value'] = DepreciationSchedule::bookValueAfter($asset, now());
                $asset->update(['status' => AssetStatus::Disposed, 'disposed_on' => now()->toDateString()]);
            }

            $disposal->update($values);

            $this->sim->activity->log($approved ? 'asset_disposal_approved' : 'asset_disposal_rejected',
                ($approved ? 'Menyetujui' : 'Menolak')." penghapusan aset {$asset->asset_number} {$asset->name} ({$disposal->disposal_number})", $disposal, [
                    'asset' => $asset->asset_number,
                    'book_value' => $values['book_value'] ?? null,
                ], $note);

            return $disposal;
        });
    }
}
