<?php

namespace App\Actions\Simulation\Quality;

use App\Enums\IncidentGrade;
use App\Enums\IncidentStatus;
use App\Enums\IncidentType;
use App\Enums\InvestigationKind;
use App\Enums\RcaStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimIncident;
use App\Models\Simulation\SimRcaSheet;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Telaah awal insiden oleh Tim Mutu: memastikan jenis insiden, menilai dampak × probabilitas → grading
 * (Biru/Hijau/Kuning/Merah), lalu memilih investigasi sederhana atau RCA. Kuning & Merah wajib RCA; Tim
 * Mutu boleh memilih RCA untuk insiden Biru/Hijau ("insiden terpilih"). Memilih RCA langsung membuka
 * lembar RCA draf.
 */
class ReviewIncident
{
    public function __construct(private SimContext $sim) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(SimIncident $incident, array $data): SimIncident
    {
        $this->sim->authorize(SimAbility::ReviewIncidents);
        QualityRules::facility();
        $this->sim->assertInWorkspace($incident);

        if ($incident->status !== IncidentStatus::Reported) {
            throw new BusinessRuleException("Insiden {$incident->incident_number} sudah ditelaah.");
        }

        $type = QualityRules::option(IncidentType::class, $data['incident_type'] ?? null, 'jenis insiden');
        $impact = QualityRules::score($data['impact'] ?? null, 'dampak', 1, 5);
        $probability = QualityRules::score($data['probability'] ?? null, 'probabilitas', 1, 5);
        $grade = IncidentGrade::fromMatrix($impact, $probability);
        $investigation = QualityRules::option(InvestigationKind::class, $data['investigation'] ?? null, 'cara investigasi');

        if ($grade->requiresRca() && $investigation !== InvestigationKind::Rca) {
            throw new BusinessRuleException("Grading {$grade->label()} wajib ditindaklanjuti dengan RCA.");
        }

        $note = QualityRules::required($data['review_note'] ?? null, 'catatan telaah', 10, 3000);

        return DB::transaction(function () use ($incident, $type, $impact, $probability, $grade, $investigation, $note): SimIncident {
            $incident->update([
                'incident_type' => $type,
                'impact' => $impact,
                'probability' => $probability,
                'grade' => $grade,
                'investigation' => $investigation,
                'review_note' => $note,
                'reviewed_by' => auth()->id(),
                'reviewer_sim_role' => $this->sim->current->role()?->value,
                'reviewed_at' => now(),
                'status' => IncidentStatus::Investigating,
            ]);

            if ($investigation === InvestigationKind::Rca) {
                SimRcaSheet::query()->create([
                    'rca_number' => $this->sim->numbers->qualityNumber($this->sim->workspace(), 'RCA'),
                    'sim_incident_id' => $incident->id,
                    'timeline' => [['time' => $incident->occurred_at->format('Y-m-d H:i'), 'event' => 'Insiden terjadi (lihat kronologi laporan).']],
                    'causes' => [],
                    'whys' => [],
                    'status' => RcaStatus::Draft,
                ]);
            }

            $late = $incident->isReviewLate() ? ' (lewat 2 × 24 jam)' : '';
            $this->sim->activity->log('incident_reviewed', "Menelaah insiden {$incident->incident_number}: {$type->label()}, grading {$grade->label()}, {$investigation->label()}{$late}", $incident);

            return $incident->refresh();
        });
    }
}
