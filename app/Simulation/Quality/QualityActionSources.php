<?php

namespace App\Simulation\Quality;

use App\Enums\AuditStatus;
use App\Enums\IncidentStatus;
use App\Enums\InvestigationKind;
use App\Enums\MeasurementOutcome;
use App\Enums\MeasurementStatus;
use App\Enums\QualityActionSource;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimAuditFinding;
use App\Models\Simulation\SimFmeaMode;
use App\Models\Simulation\SimIncident;
use App\Models\Simulation\SimQualityAction;
use App\Models\Simulation\SimQualityMeasurement;
use App\Models\Simulation\SimRcaSheet;
use App\Models\Simulation\SimRisk;
use App\Models\SimWorkspace;
use App\Simulation\SimContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Route;

/**
 * Sumber tindak lanjut perbaikan (rancangan 21 tafsiran 7): satu tabel untuk indikator tidak tercapai,
 * insiden (investigasi sederhana), RCA, temuan audit, risiko, mode kegagalan FMEA, atau manual.
 * Tim Mutu membuat & memverifikasi semuanya; tindakan bersumber temuan audit dibuat dan diverifikasi
 * Auditor ("lalu memverifikasi hasil perbaikan").
 */
final class QualityActionSources
{
    public static function canCreate(QualityActionSource $type): bool
    {
        $gate = app(SimContext::class)->gate;

        return $gate->allows(SimAbility::ManageQualityActions) || ($type === QualityActionSource::Finding && $gate->allows(SimAbility::ManageAudits));
    }

    public static function canVerify(SimQualityAction $action): bool
    {
        return app(SimContext::class)->gate->allows(self::verifyAbility($action));
    }

    public static function verifyAbility(SimQualityAction $action): SimAbility
    {
        return $action->source_type === QualityActionSource::Finding ? SimAbility::ManageAudits : SimAbility::VerifyQualityActions;
    }

    /** Model sumber sebuah tindakan (null untuk manual / sumber terhapus). */
    public static function find(SimQualityAction $action): ?Model
    {
        return self::model($action->source_type, $action->source_id);
    }

    public static function model(QualityActionSource $type, ?int $id): ?Model
    {
        if ($id === null) {
            return null;
        }

        return match ($type) {
            QualityActionSource::Measurement => SimQualityMeasurement::query()->with(['indicator', 'unit'])->find($id),
            QualityActionSource::Incident => SimIncident::query()->find($id),
            QualityActionSource::Rca => SimRcaSheet::query()->with('incident')->find($id),
            QualityActionSource::Finding => SimAuditFinding::query()->with('audit')->find($id),
            QualityActionSource::Risk => SimRisk::query()->find($id),
            QualityActionSource::FmeaMode => SimFmeaMode::query()->with('sheet')->find($id),
            QualityActionSource::Manual => null,
        };
    }

    /**
     * Sumber yang sah untuk tindakan baru (keadaan sumber diperiksa).
     *
     * @throws BusinessRuleException
     */
    public static function resolveForCreate(QualityActionSource $type, ?int $id): ?Model
    {
        if ($type === QualityActionSource::Manual) {
            return null;
        }

        $source = self::model($type, $id) ?? throw new BusinessRuleException('Sumber tindak lanjut tidak ditemukan di ruang ini.');

        $problem = match (true) {
            $source instanceof SimQualityMeasurement => $source->status !== MeasurementStatus::Validated || $source->outcome !== MeasurementOutcome::NotAchieved
                ? 'Tindak lanjut indikator dibuat dari pengukuran tervalidasi yang tidak tercapai.' : null,
            $source instanceof SimIncident => $source->status !== IncidentStatus::Investigating || $source->investigation !== InvestigationKind::Simple
                ? 'Tindak lanjut langsung dari insiden hanya untuk investigasi sederhana yang belum selesai (insiden RCA: buat dari lembar RCA).' : null,
            $source instanceof SimRcaSheet => $source->incident?->status === IncidentStatus::Closed ? 'Insiden RCA ini sudah selesai.' : null,
            $source instanceof SimAuditFinding => $source->audit?->status === AuditStatus::Closed ? 'Audit temuan ini sudah ditutup.' : null,
            default => null,
        };

        if ($problem !== null) {
            throw new BusinessRuleException($problem);
        }

        return $source;
    }

    /** Teks sumber yang disimpan di tindakan (nomor dokumen asal). */
    public static function label(QualityActionSource $type, ?Model $source): ?string
    {
        return match (true) {
            $source instanceof SimQualityMeasurement => $source->indicator->code.' · '.$source->unit->name.' · '.QualityPeriod::fromStart($source->indicator->period_type, $source->period_start)->label(),
            $source instanceof SimIncident => $source->incident_number.' · '.$source->case_code,
            $source instanceof SimRcaSheet => $source->rca_number.' · '.$source->incident->incident_number,
            $source instanceof SimAuditFinding => $source->finding_number.' · '.$source->audit->audit_number,
            $source instanceof SimRisk => $source->risk_number.' · '.mb_strimwidth($source->risk, 0, 80, '…'),
            $source instanceof SimFmeaMode => $source->sheet->fmea_number.' · '.mb_strimwidth($source->failure_mode, 0, 80, '…'),
            default => null,
        };
    }

    /** Unit bawaan tindakan dari sumbernya. */
    public static function defaultUnitId(?Model $source): ?int
    {
        return match (true) {
            $source instanceof SimQualityMeasurement => $source->sim_quality_unit_id,
            $source instanceof SimIncident => $source->sim_quality_unit_id,
            $source instanceof SimRcaSheet => $source->incident->sim_quality_unit_id,
            $source instanceof SimAuditFinding => $source->audit->sim_quality_unit_id,
            $source instanceof SimRisk => $source->sim_quality_unit_id,
            default => null,
        };
    }

    /** Tautan ke dokumen asal tindakan (null bila manual / halaman belum ada). */
    public static function url(SimQualityAction $action, SimWorkspace $workspace): ?string
    {
        $source = self::find($action);

        $target = match (true) {
            $source instanceof SimQualityMeasurement => ['sim.quality.indicator', ['indicator' => $source->sim_quality_indicator_id]],
            $source instanceof SimIncident => ['sim.quality.incident', ['incident' => $source->id]],
            $source instanceof SimRcaSheet => ['sim.quality.incident', ['incident' => $source->sim_incident_id]],
            $source instanceof SimAuditFinding => ['sim.quality.audit', ['audit' => $source->sim_audit_id]],
            $source instanceof SimRisk => ['sim.quality.risks', ['cari' => $source->risk_number]],
            $source instanceof SimFmeaMode => ['sim.quality.fmea', ['sheet' => $source->sim_fmea_sheet_id]],
            default => null,
        };

        return $target !== null && Route::has($target[0]) ? route($target[0], ['workspace' => $workspace, ...$target[1]]) : null;
    }
}
