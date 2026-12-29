<?php

namespace App\Actions\Simulation\Claims;

use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimClaim;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Bagian Keuangan menghapus berkas klaim yang masih draf (kunjungannya kembali siap diklaim).
 */
class DeleteClaimDraft
{
    public function __construct(private SimContext $sim) {}

    public function handle(SimClaim $claim): void
    {
        $this->sim->authorize(SimAbility::ManageClaims);
        $this->sim->assertInWorkspace($claim);

        DB::transaction(function () use ($claim): void {
            $claim = SimClaim::query()->lockForUpdate()->findOrFail($claim->id);

            if (! $claim->isDraft()) {
                throw new BusinessRuleException("Berkas klaim {$claim->claim_number} sudah diajukan dan tidak bisa dihapus.");
            }

            $this->sim->activity->log('claim_deleted', "Menghapus draf berkas klaim {$claim->claim_number}", null, ['claim' => $claim->claim_number]);
            $claim->items()->delete();
            $claim->delete();
        });
    }
}
