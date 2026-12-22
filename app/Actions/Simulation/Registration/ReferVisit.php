<?php

namespace App\Actions\Simulation\Registration;

use App\Enums\SimAbility;
use App\Enums\VisitStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimReferral;
use App\Models\Simulation\SimVisit;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Rujukan keluar ke fasilitas lain (nama tujuan fiktif). Kunjungan rawat jalan selesai.
 * Pasien rawat inap yang dirujuk dicatat lewat pulang rawat inap dengan status "dirujuk".
 */
class ReferVisit
{
    public function __construct(private SimContext $sim) {}

    public function handle(SimVisit $visit, string $destination, ?string $reason = null): SimReferral
    {
        $this->sim->authorize(SimAbility::ServeVisit);
        $this->sim->assertInWorkspace($visit);

        if ($visit->status !== VisitStatus::InService || $visit->admission()->exists()) {
            throw new BusinessRuleException('Rujukan dari sini hanya untuk pasien rawat jalan/IGD yang sedang dilayani.');
        }

        if (trim($destination) === '') {
            throw new BusinessRuleException('Tujuan rujukan wajib diisi.');
        }

        return DB::transaction(function () use ($visit, $destination, $reason) {
            $referral = SimReferral::query()->create([
                'sim_visit_id' => $visit->id,
                'destination' => trim($destination),
                'reason' => $reason,
                'referred_at' => now(),
            ]);

            $visit->update(['status' => VisitStatus::Done, 'finished_at' => now()]);

            $this->sim->activity->log('visit_referred', "Kunjungan {$visit->visit_number} dirujuk ke {$referral->destination}", $referral, reason: $reason);

            return $referral;
        });
    }
}
