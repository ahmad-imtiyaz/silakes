<?php

namespace App\Actions\Simulation\Registration;

use App\Enums\AncillaryOrderStatus;
use App\Enums\SimAbility;
use App\Enums\VisitStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimVisit;
use App\Simulation\SimContext;

/**
 * Menyelesaikan kunjungan rawat jalan/IGD. Setelah selesai, layanannya siap ditagihkan (U-05B)
 * dan RME-nya diteruskan ke unit rekam medis (U-02).
 */
class FinishVisit
{
    public function __construct(private SimContext $sim) {}

    public function handle(SimVisit $visit): SimVisit
    {
        $this->sim->authorize(SimAbility::ServeVisit);
        $this->sim->assertInWorkspace($visit);

        if ($visit->status !== VisitStatus::InService) {
            throw new BusinessRuleException('Hanya kunjungan yang sedang dilayani yang bisa diselesaikan.');
        }

        if ($visit->admission()->whereNull('discharged_at')->exists()) {
            throw new BusinessRuleException('Pasien sedang dirawat inap. Selesaikan melalui menu pulang rawat inap.');
        }

        $pending = $visit->ancillaryOrders()->where('status', '!=', AncillaryOrderStatus::Done->value)->count();
        if ($pending > 0) {
            throw new BusinessRuleException("Masih ada {$pending} pemeriksaan penunjang yang belum selesai.");
        }

        $visit->update(['status' => VisitStatus::Done, 'finished_at' => now()]);

        $this->sim->activity->log('visit_finished', "Pelayanan kunjungan {$visit->visit_number} selesai", $visit);

        return $visit;
    }
}
