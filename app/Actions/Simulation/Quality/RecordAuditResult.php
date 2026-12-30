<?php

namespace App\Actions\Simulation\Quality;

use App\Actions\Simulation\Hr\HrRules;
use App\Enums\AuditResult;
use App\Enums\AuditStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimAudit;
use App\Models\Simulation\SimAuditResult;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Mengisi daftar periksa: hasil satu butir kriteria pada satu sampel (Sesuai / Tidak sesuai / Tidak
 * berlaku) + bukti. Ketidaksesuaian wajib berbukti. Hasil kosong menghapus isian sel itu. Isian pertama
 * mengubah audit menjadi Dilaksanakan.
 */
class RecordAuditResult
{
    public function __construct(private SimContext $sim) {}

    public function handle(SimAudit $audit, int $criterionId, int $sampleId, mixed $result, mixed $evidence = null): ?SimAuditResult
    {
        $this->sim->authorize(SimAbility::ManageAudits);
        QualityRules::facility();
        $this->sim->assertInWorkspace($audit);

        if (! in_array($audit->status, [AuditStatus::Planned, AuditStatus::InProgress], true)) {
            throw new BusinessRuleException("Audit {$audit->audit_number} sudah dilaporkan; hasilnya dibekukan.");
        }

        $criterion = $audit->criteria()->find($criterionId) ?? throw new BusinessRuleException('Butir kriteria tidak ditemukan di audit ini.');
        $sample = $audit->samples()->find($sampleId) ?? throw new BusinessRuleException('Sampel tidak ditemukan di audit ini.');

        $existing = SimAuditResult::query()->where('sim_audit_criterion_id', $criterion->id)->where('sim_audit_sample_id', $sample->id)->first();

        if (HrRules::isBlank($result)) {
            if ($existing !== null && $audit->findings()->where('sim_audit_criterion_id', $criterion->id)->exists() && $existing->result === AuditResult::Nonconforming) {
                throw new BusinessRuleException('Butir ini sudah menjadi dasar temuan; hasil "Tidak sesuai" tidak bisa dikosongkan.');
            }
            $existing?->delete();

            return null;
        }

        $value = QualityRules::option(AuditResult::class, $result, 'hasil');
        $proof = HrRules::text($evidence, 1000);
        if ($value === AuditResult::Nonconforming && ($proof === null || mb_strlen($proof) < 5)) {
            throw new BusinessRuleException('Tulis bukti ketidaksesuaian (minimal 5 karakter).');
        }

        return DB::transaction(function () use ($audit, $criterion, $sample, $existing, $value, $proof): SimAuditResult {
            $row = $existing ?? new SimAuditResult(['sim_audit_id' => $audit->id, 'sim_audit_criterion_id' => $criterion->id, 'sim_audit_sample_id' => $sample->id]);
            $row->fill(['result' => $value, 'evidence' => $proof, 'recorded_by' => auth()->id()])->save();

            if ($audit->status === AuditStatus::Planned) {
                $audit->update(['status' => AuditStatus::InProgress]);
                $this->sim->activity->log('audit_started', "Mulai melaksanakan audit {$audit->audit_number}", $audit);
            }

            return $row;
        });
    }
}
