<?php

namespace App\Actions\Simulation\Claims;

use App\Enums\ClaimStatus;
use App\Models\Simulation\SimClaim;
use App\Models\Simulation\SimClaimItem;

/**
 * Berkas klaim selesai bila tidak ada lagi yang perlu dibayar (sudah dibayar atau jumlah disetujui nol) dan semua
 * kunjungan pending/tidak layak sudah ditindaklanjuti.
 */
final class ClaimStatusRefresher
{
    public static function refresh(SimClaim $claim): void
    {
        $claim->loadMissing('items');
        $open = $claim->items->contains(fn (SimClaimItem $item) => $item->needsFollowUp());
        $settled = $claim->status === ClaimStatus::Paid
            || ($claim->status === ClaimStatus::Verified && (float) $claim->approved_amount <= 0);

        if ($settled && ! $open) {
            $claim->update(['status' => ClaimStatus::Closed, 'closed_at' => now()]);
        }
    }
}
