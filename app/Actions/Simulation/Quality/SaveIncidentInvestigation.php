<?php

namespace App\Actions\Simulation\Quality;

use App\Enums\IncidentStatus;
use App\Enums\InvestigationKind;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimIncident;
use App\Simulation\SimContext;

/** Hasil investigasi sederhana (insiden Biru/Hijau): ringkasan sebab dan pelajaran. */
class SaveIncidentInvestigation
{
    public function __construct(private SimContext $sim) {}

    public function handle(SimIncident $incident, mixed $findings): SimIncident
    {
        $this->sim->authorize(SimAbility::ReviewIncidents);
        QualityRules::facility();
        $this->sim->assertInWorkspace($incident);

        if ($incident->status !== IncidentStatus::Investigating || $incident->investigation !== InvestigationKind::Simple) {
            throw new BusinessRuleException('Hasil investigasi sederhana hanya untuk insiden yang sedang diinvestigasi sederhana.');
        }

        $incident->update(['simple_findings' => QualityRules::required($findings, 'hasil investigasi (sebab dan pelajaran)', 20, 3000)]);
        $this->sim->activity->log('incident_investigation_saved', "Mencatat hasil investigasi sederhana {$incident->incident_number}", $incident);

        return $incident;
    }
}
