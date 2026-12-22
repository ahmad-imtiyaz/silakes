<?php

namespace App\Actions\Simulation\Inpatient;

use App\Enums\BedStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimBed;
use App\Simulation\SimContext;

/**
 * Menandai tempat tidur yang sudah dibersihkan sebagai siap dipakai.
 */
class MarkBedReady
{
    public function __construct(private SimContext $sim) {}

    public function handle(SimBed $bed): SimBed
    {
        $this->sim->authorize(SimAbility::ManageAdmission);
        $this->sim->assertInWorkspace($bed);

        if ($bed->status !== BedStatus::Cleaning) {
            throw new BusinessRuleException("Tempat tidur {$bed->code} tidak sedang dibersihkan.");
        }

        $bed->update(['status' => BedStatus::Available]);

        return $bed;
    }
}
