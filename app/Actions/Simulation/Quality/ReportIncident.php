<?php

namespace App\Actions\Simulation\Quality;

use App\Actions\Simulation\Hr\HrRules;
use App\Enums\IncidentStatus;
use App\Enums\IncidentType;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimIncident;
use App\Models\Simulation\SimPatient;
use App\Simulation\SimContext;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Melaporkan insiden keselamatan pasien fiktif ("catat kronologi, lokasi, tanggal, jenis insiden, tindak
 * awal"). Pasien ditulis sebagai kode kasus latihan; No. RM fiktif boleh ditautkan. Tenggat telaah awal
 * 2 × 24 jam sejak dilaporkan (rancangan 21 tafsiran 5). Semua peran ruang RS boleh melapor.
 */
class ReportIncident
{
    public const REVIEW_HOURS = 48;

    public function __construct(private SimContext $sim) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(array $data): SimIncident
    {
        $this->sim->authorize(SimAbility::ReportIncidents);
        QualityRules::facility();

        $caseCode = strtoupper(trim((string) ($data['case_code'] ?? '')));
        if (preg_match('/^[A-Z0-9][A-Z0-9-]{2,29}$/', $caseCode) !== 1) {
            throw new BusinessRuleException('Isi kode kasus latihan (huruf besar, angka, dan tanda hubung; mis. KASUS-U04-01). Jangan menulis nama pasien.');
        }

        $patient = null;
        if (! HrRules::isBlank($data['patient_id'] ?? null)) {
            $patient = SimPatient::query()->find((int) $data['patient_id']) ?? throw new BusinessRuleException('Pasien tidak ditemukan di ruang ini.');
        }

        $unit = QualityRules::qualityUnit($data['unit_id'] ?? null, 'lokasi kejadian');
        $now = CarbonImmutable::now();
        $occurred = HrRules::dateTime($data['occurred_at'] ?? null, 'tanggal dan jam kejadian');
        if ($occurred->gt($now)) {
            throw new BusinessRuleException('Tanggal dan jam kejadian tidak boleh melewati saat ini.');
        }

        $type = QualityRules::option(IncidentType::class, $data['incident_type'] ?? null, 'jenis insiden');
        $chronology = QualityRules::required($data['chronology'] ?? null, 'kronologi', 20, 5000);
        $immediate = QualityRules::required($data['immediate_action'] ?? null, 'tindakan segera yang sudah dilakukan', 5, 2000);

        return DB::transaction(function () use ($caseCode, $patient, $unit, $occurred, $now, $type, $chronology, $immediate): SimIncident {
            $incident = SimIncident::query()->create([
                'incident_number' => $this->sim->numbers->qualityNumber($this->sim->workspace(), 'INS'),
                'case_code' => $caseCode,
                'sim_patient_id' => $patient?->id,
                'sim_quality_unit_id' => $unit->id,
                'occurred_at' => $occurred,
                'reported_at' => $now,
                'review_due_at' => $now->addHours(self::REVIEW_HOURS),
                'reported_type' => $type,
                'incident_type' => $type,
                'chronology' => $chronology,
                'immediate_action' => $immediate,
                'reporter_id' => auth()->id(),
                'reporter_sim_role' => $this->sim->current->role()?->value,
                'status' => IncidentStatus::Reported,
            ]);

            $this->sim->activity->log('incident_reported', "Melaporkan insiden {$incident->incident_number} ({$type->label()}) kasus {$caseCode}", $incident);

            return $incident;
        });
    }
}
