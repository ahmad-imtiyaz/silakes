<?php

namespace App\Simulation\Quality;

use App\Enums\AuditResult;
use App\Enums\AuditStatus;
use App\Enums\FindingCategory;
use App\Enums\IncidentGrade;
use App\Enums\IncidentStatus;
use App\Enums\IncidentType;
use App\Enums\InvestigationKind;
use App\Enums\QualityActionKind;
use App\Enums\QualityActionSource;
use App\Enums\QualityActionStatus;
use App\Enums\ResidualStatus;
use App\Enums\RiskLevel;
use App\Enums\SimRole;
use App\Models\Simulation\SimAudit;
use App\Models\Simulation\SimAuditCriterion;
use App\Models\Simulation\SimAuditFinding;
use App\Models\Simulation\SimAuditResult;
use App\Models\Simulation\SimAuditSample;
use App\Models\Simulation\SimIncident;
use App\Models\Simulation\SimQualityAction;
use App\Models\Simulation\SimQualityActionEvent;
use App\Models\Simulation\SimQualityUnit;
use App\Models\Simulation\SimRisk;
use App\Models\SimWorkspace;
use App\Simulation\SimNumberGenerator;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Menyalin riwayat keselamatan pasien & perbaikan U-04 dari paket (payload['quality']['safety'],
 * RsuQualitySafetyData): insiden, audit + hasil + temuan, risiko, dan tindak lanjut riwayat. Tanggal
 * relatif terhadap saat data dimuat. Nomor dokumen baru melanjutkan nomor riwayat.
 */
class QualitySafetyCopier
{
    private CarbonImmutable $today;

    public function __construct(private SimNumberGenerator $numbers) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, SimQualityUnit>  $units  nama unit pengelola => unit
     * @param  Collection<string, int>  $employees  nomor pegawai => id
     */
    public function copy(SimWorkspace $workspace, array $data, array $units, Collection $employees): void
    {
        $this->today = CarbonImmutable::now()->startOfDay();
        $refs = [];

        foreach ($data['incidents'] ?? [] as $row) {
            $refs['incident'][$row['number']] = $this->incident($row, $units);
        }

        foreach ($data['audits'] ?? [] as $row) {
            foreach ($this->audit($row, $units) as $number => $finding) {
                $refs['finding'][$number] = $finding;
            }
        }

        foreach ($data['risks'] ?? [] as $row) {
            $refs['risk'][$row['number']] = $this->risk($row, $units, $employees);
        }

        foreach ($data['actions'] ?? [] as $row) {
            $this->action($row, $refs, $units, $employees);
        }

        $counts = [
            'INS' => count($data['incidents'] ?? []),
            'AUD' => count($data['audits'] ?? []),
            'TMU' => count($refs['finding'] ?? []),
            'RSK' => count($data['risks'] ?? []),
            'TLP' => count($data['actions'] ?? []),
        ];
        foreach ($counts as $prefix => $count) {
            if ($count > 0) {
                $this->numbers->bumpTo($workspace, 'mutu:'.$prefix, $count);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  array<string, SimQualityUnit>  $units
     */
    private function incident(array $row, array $units): SimIncident
    {
        $reported = $this->at($row['reported']);
        $reviewed = isset($row['reviewed']) ? $this->at($row['reviewed']) : null;
        $grade = $row['impact'] !== null ? IncidentGrade::fromMatrix($row['impact'], $row['probability']) : null;
        $closed = isset($row['closed']) ? $this->at($row['closed']) : null;

        return SimIncident::query()->create([
            'incident_number' => $row['number'],
            'case_code' => $row['case_code'],
            'sim_quality_unit_id' => $units[$row['unit']]->id,
            'occurred_at' => $this->at($row['occurred']),
            'reported_at' => $reported,
            'review_due_at' => $reported->addHours(48),
            'reported_type' => IncidentType::from($row['type']),
            'incident_type' => IncidentType::from($row['type']),
            'chronology' => $row['chronology'],
            'immediate_action' => $row['immediate'],
            'reporter_label' => $row['reporter'],
            'reporter_sim_role' => SimRole::IncidentReporter->value,
            'status' => $closed ? IncidentStatus::Closed : ($reviewed ? IncidentStatus::Investigating : IncidentStatus::Reported),
            'impact' => $row['impact'],
            'probability' => $row['probability'],
            'grade' => $grade,
            'investigation' => $row['investigation'] ? InvestigationKind::from($row['investigation']) : null,
            'review_note' => $row['review_note'],
            'reviewer_sim_role' => $reviewed ? SimRole::QualityTeam->value : null,
            'reviewed_at' => $reviewed,
            'simple_findings' => $row['findings'],
            'closed_at' => $closed,
            'closing_note' => $closed ? 'Riwayat sebelum ruang simulasi dibuka (paket data).' : null,
            'is_history' => true,
        ]);
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  array<string, SimQualityUnit>  $units
     * @return array<string, SimAuditFinding>
     */
    private function audit(array $row, array $units): array
    {
        $audit = SimAudit::query()->create([
            'audit_number' => $row['number'],
            'title' => $row['title'],
            'sim_quality_unit_id' => $units[$row['unit']]->id,
            'scope' => $row['scope'],
            'scheduled_on' => $this->at($row['scheduled'])->toDateString(),
            'sample_note' => $row['sample_note'],
            'status' => AuditStatus::Reported,
            'conclusion' => $row['conclusion'],
            'creator_sim_role' => SimRole::Auditor->value,
            'reported_at' => $this->at($row['reported']),
            'is_history' => true,
        ]);

        $criteria = [];
        foreach ($row['criteria'] as $index => $text) {
            $criteria[$index + 1] = SimAuditCriterion::query()->create(['sim_audit_id' => $audit->id, 'position' => $index + 1, 'criterion' => $text]);
        }
        $samples = [];
        foreach ($row['samples'] as $index => $label) {
            $samples[$index + 1] = SimAuditSample::query()->create(['sim_audit_id' => $audit->id, 'position' => $index + 1, 'label' => $label]);
        }

        $bad = [];
        foreach ($row['nonconforming'] as [$c, $s, $evidence]) {
            $bad["{$c}:{$s}"] = $evidence;
        }
        $results = [];
        $now = now();
        foreach ($criteria as $c => $criterion) {
            foreach ($samples as $s => $sample) {
                $results[] = [
                    'sim_workspace_id' => $audit->sim_workspace_id,
                    'sim_audit_id' => $audit->id,
                    'sim_audit_criterion_id' => $criterion->id,
                    'sim_audit_sample_id' => $sample->id,
                    'result' => isset($bad["{$c}:{$s}"]) ? AuditResult::Nonconforming->value : AuditResult::Conforming->value,
                    'evidence' => $bad["{$c}:{$s}"] ?? null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }
        DB::table((new SimAuditResult)->getTable())->insert($results);

        $findings = [];
        foreach ($row['findings'] as $finding) {
            $findings[$finding['number']] = SimAuditFinding::query()->create([
                'sim_audit_id' => $audit->id,
                'finding_number' => $finding['number'],
                'sim_audit_criterion_id' => $criteria[$finding['criterion']]->id,
                'category' => FindingCategory::from($finding['category']),
                'description' => $finding['description'],
                'recommendation' => $finding['recommendation'],
                'creator_sim_role' => SimRole::Auditor->value,
            ]);
        }

        return $findings;
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  array<string, SimQualityUnit>  $units
     * @param  Collection<string, int>  $employees
     */
    private function risk(array $row, array $units, Collection $employees): SimRisk
    {
        $residual = $row['rl'] !== null ? $row['rl'] * $row['ri'] : null;

        return SimRisk::query()->create([
            'risk_number' => $row['number'],
            'sim_quality_unit_id' => $units[$row['unit']]->id,
            'process' => $row['process'],
            'risk' => $row['risk'],
            'cause' => $row['cause'],
            'impact_text' => $row['impact_text'],
            'existing_controls' => $row['controls'],
            'likelihood' => $row['l'],
            'impact' => $row['i'],
            'score' => $row['l'] * $row['i'],
            'level' => RiskLevel::fromScore($row['l'] * $row['i']),
            'residual_likelihood' => $row['rl'],
            'residual_impact' => $row['ri'],
            'residual_score' => $residual,
            'residual_level' => $residual !== null ? RiskLevel::fromScore($residual) : null,
            'residual_status' => $row['residual'] ? ResidualStatus::from($row['residual']) : null,
            'owner_employee_id' => $employees[$row['owner']] ?? null,
            'creator_sim_role' => SimRole::QualityTeam->value,
            'is_history' => true,
        ]);
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  array<string, array<string, mixed>>  $refs
     * @param  array<string, SimQualityUnit>  $units
     * @param  Collection<string, int>  $employees
     */
    private function action(array $row, array $refs, array $units, Collection $employees): void
    {
        $type = QualityActionSource::from($row['source']);
        $source = $refs[$row['source']][$row['ref']];
        $due = $this->at($row['due'])->toDateString();
        $created = $this->at($row['created']);
        $evidenceAt = isset($row['evidence']) ? $this->at($row['evidence']) : null;
        $closedAt = isset($row['closed']) ? $this->at($row['closed']) : null;
        $verifier = ($row['verifier'] ?? null) === 'auditor' ? SimRole::Auditor : SimRole::QualityTeam;

        $action = SimQualityAction::query()->create([
            'action_number' => $row['number'],
            'source_type' => $type,
            'source_id' => $source->getKey(),
            'source_label' => QualityActionSources::label($type, $source),
            'kind' => QualityActionKind::from($row['kind']),
            'title' => $row['title'],
            'sim_quality_unit_id' => $units[$row['unit']]->id,
            'pic_employee_id' => $employees[$row['pic']] ?? null,
            'due_on' => $due,
            'original_due_on' => $due,
            'status' => $closedAt ? QualityActionStatus::Closed : ($evidenceAt ? QualityActionStatus::AwaitingVerification : QualityActionStatus::Open),
            'evidence' => $evidenceAt ? $row['evidence_text'] : null,
            'evidence_doc_number' => $evidenceAt ? ($row['doc'] ?? null) : null,
            'evidence_sim_role' => $evidenceAt ? SimRole::UnitHead->value : null,
            'evidence_at' => $evidenceAt,
            'completed_at' => $evidenceAt,
            'effectiveness_note' => $closedAt ? $row['verify'] : null,
            'verifier_sim_role' => $closedAt ? $verifier->value : null,
            'verified_at' => $closedAt,
            'closed_on' => $closedAt?->toDateString(),
            'creator_sim_role' => $type === QualityActionSource::Finding ? SimRole::Auditor->value : SimRole::QualityTeam->value,
            'is_history' => true,
        ]);

        $events = [['event' => 'created', 'note' => $row['title'], 'new_due_on' => $due, 'occurred_at' => $created]];
        if ($evidenceAt) {
            $events[] = ['event' => 'evidence', 'note' => $row['evidence_text'], 'occurred_at' => $evidenceAt];
        }
        if ($closedAt) {
            $events[] = ['event' => 'effective', 'note' => $row['verify'], 'occurred_at' => $closedAt];
        }
        foreach ($events as $event) {
            SimQualityActionEvent::query()->create($event + ['sim_quality_action_id' => $action->id]);
        }
    }

    /**
     * @param  array{m?: int, d?: int, days?: int, t?: string}  $spec
     */
    private function at(array $spec): CarbonImmutable
    {
        $date = isset($spec['days'])
            ? $this->today->addDays($spec['days'])
            : $this->today->startOfMonth()->addMonthsNoOverflow($spec['m'])->addDays($spec['d'] - 1);
        [$hour, $minute] = array_map('intval', explode(':', $spec['t'] ?? '09:00'));

        return $date->setTime($hour, $minute);
    }
}
