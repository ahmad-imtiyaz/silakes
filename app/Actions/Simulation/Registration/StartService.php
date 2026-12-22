<?php

namespace App\Actions\Simulation\Registration;

use App\Enums\QueueStatus;
use App\Enums\SimAbility;
use App\Enums\VisitStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimVisit;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Pasien mulai dilayani di poli/IGD (menunggu → dilayani).
 */
class StartService
{
    public function __construct(private SimContext $sim) {}

    public function handle(SimVisit $visit): SimVisit
    {
        $this->sim->authorize(SimAbility::ServeVisit);
        $this->sim->assertInWorkspace($visit);

        if (! in_array($visit->status, [VisitStatus::Registered, VisitStatus::Waiting], true)) {
            throw new BusinessRuleException("Kunjungan {$visit->visit_number} tidak dalam antrean (status: {$visit->status->label()}).");
        }

        DB::transaction(function () use ($visit) {
            $now = now();

            $visit->update([
                'status' => VisitStatus::InService,
                'called_at' => $visit->called_at ?? $now,
                'started_at' => $now,
            ]);

            $visit->queueTickets()
                ->whereIn('status', [QueueStatus::Waiting->value, QueueStatus::Called->value])
                ->update(['status' => QueueStatus::Done->value]);
        });

        return $visit;
    }
}
