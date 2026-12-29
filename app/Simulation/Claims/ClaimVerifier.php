<?php

namespace App\Simulation\Claims;

use App\Models\Simulation\SimClaim;
use App\Models\Simulation\SimVisit;
use App\Models\SimWorkspace;

/**
 * Penerima berkas klaim. Di SILAKES hanya ada verifikator tiruan (MockClaimVerifier): deterministik, tanpa
 * sambungan keluar ke BPJS/asuransi mana pun (AGENT.md §2 butir 4).
 */
interface ClaimVerifier
{
    public function verify(SimWorkspace $workspace, SimClaim $claim, SimVisit $visit, float $guarantorShare): ClaimVerification;
}
