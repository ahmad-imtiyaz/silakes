<?php

namespace App\Actions\Simulation\Quality;

use App\Actions\Simulation\Hr\HrRules;
use App\Enums\AuditStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimAudit;
use App\Models\Simulation\SimAuditCriterion;
use App\Models\Simulation\SimAuditSample;
use App\Models\Simulation\SimVisit;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Auditor menyusun rencana audit ("susun jadwal, ruang lingkup, kriteria, sampel, dan daftar periksa").
 * Sampel yang ditulis dengan nomor kunjungan (KJ-…) ruang ini otomatis ditautkan ke kunjungannya.
 * Rencana hanya bisa diubah selama belum ada hasil audit.
 */
class SaveAudit
{
    public function __construct(private SimContext $sim) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(?SimAudit $audit, array $data): SimAudit
    {
        $this->sim->authorize(SimAbility::ManageAudits);
        QualityRules::facility();

        if ($audit !== null) {
            $this->sim->assertInWorkspace($audit);
            if ($audit->status !== AuditStatus::Planned) {
                throw new BusinessRuleException("Audit {$audit->audit_number} sudah dilaksanakan; rencananya tidak bisa diubah.");
            }
        }

        $title = QualityRules::required($data['title'] ?? null, 'judul audit', 5, 200);
        $unit = QualityRules::qualityUnit($data['unit_id'] ?? null, 'unit yang diaudit');
        $scope = QualityRules::required($data['scope'] ?? null, 'ruang lingkup', 10, 2000);
        $scheduled = HrRules::date($data['scheduled_on'] ?? null, 'jadwal audit');
        $criteria = HrRules::items($data['criteria'] ?? null, 'kriteria', 20);
        $samples = HrRules::items($data['samples'] ?? null, 'sampel', 30);

        foreach ($samples as $sample) {
            if (mb_strlen($sample) > 150) {
                throw new BusinessRuleException('Uraian satu sampel paling panjang 150 karakter.');
            }
        }

        return DB::transaction(function () use ($audit, $title, $unit, $scope, $scheduled, $data, $criteria, $samples): SimAudit {
            $fields = [
                'title' => $title,
                'sim_quality_unit_id' => $unit->id,
                'scope' => $scope,
                'scheduled_on' => $scheduled->toDateString(),
                'sample_note' => HrRules::text($data['sample_note'] ?? null, 1000),
            ];

            if ($audit === null) {
                $audit = SimAudit::query()->create($fields + [
                    'audit_number' => $this->sim->numbers->qualityNumber($this->sim->workspace(), 'AUD'),
                    'status' => AuditStatus::Planned,
                    'created_by' => auth()->id(),
                    'creator_sim_role' => $this->sim->current->role()?->value,
                ]);
            } else {
                $audit->update($fields);
                $audit->criteria()->delete();
                $audit->samples()->delete();
            }

            foreach ($criteria as $index => $criterion) {
                SimAuditCriterion::query()->create(['sim_audit_id' => $audit->id, 'position' => $index + 1, 'criterion' => $criterion]);
            }

            $visits = SimVisit::query()->pluck('id', 'visit_number');
            foreach ($samples as $index => $label) {
                $number = preg_match('/\bKJ-[0-9A-Z-]+/', $label, $match) === 1 ? $match[0] : null;
                SimAuditSample::query()->create(['sim_audit_id' => $audit->id, 'position' => $index + 1, 'label' => $label, 'sim_visit_id' => $number ? ($visits[$number] ?? null) : null]);
            }

            $this->sim->activity->log('audit_saved', "Menyusun rencana audit {$audit->audit_number}: {$title}", $audit);

            return $audit;
        });
    }
}
