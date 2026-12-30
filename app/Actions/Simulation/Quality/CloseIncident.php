<?php

namespace App\Actions\Simulation\Quality;

use App\Actions\Simulation\Hr\HrRules;
use App\Enums\IncidentStatus;
use App\Enums\InvestigationKind;
use App\Enums\QualityActionSource;
use App\Enums\RcaStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimIncident;
use App\Models\Simulation\SimQualityAction;
use App\Simulation\SimContext;

/**
 * Menyelesaikan laporan insiden: investigasi sederhana sudah dicatat dan punya tindak lanjut, atau lembar
 * RCA sudah final. Tindak lanjutnya tetap berjalan sampai diverifikasi di menu Tindak Lanjut Perbaikan.
 */
class CloseIncident
{
    public function __construct(private SimContext $sim) {}

    public function handle(SimIncident $incident, mixed $note = null): SimIncident
    {
        $this->sim->authorize(SimAbility::ReviewIncidents);
        QualityRules::facility();
        $this->sim->assertInWorkspace($incident);

        if ($incident->status !== IncidentStatus::Investigating) {
            throw new BusinessRuleException("Insiden {$incident->incident_number} belum ditelaah atau sudah selesai.");
        }

        if ($incident->investigation === InvestigationKind::Rca) {
            if ($incident->rca?->status !== RcaStatus::Final) {
                throw new BusinessRuleException('Finalkan dulu lembar RCA insiden ini.');
            }
        } else {
            if (blank($incident->simple_findings)) {
                throw new BusinessRuleException('Catat dulu hasil investigasi sederhana.');
            }
            if (! SimQualityAction::query()->fromSource(QualityActionSource::Incident, $incident->id)->exists()) {
                throw new BusinessRuleException('Buat paling sedikit satu tindak lanjut dari insiden ini sebelum diselesaikan.');
            }
        }

        $incident->update([
            'status' => IncidentStatus::Closed,
            'closing_note' => HrRules::text($note, 2000),
            'closed_by' => auth()->id(),
            'closed_at' => now(),
        ]);

        $this->sim->activity->log('incident_closed', "Menyelesaikan laporan insiden {$incident->incident_number}", $incident);

        return $incident;
    }
}
