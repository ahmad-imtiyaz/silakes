<?php

namespace App\Actions\Simulation\Quality;

use App\Actions\Simulation\Hr\HrRules;
use App\Enums\AuditResult;
use App\Enums\AuditStatus;
use App\Enums\FindingCategory;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimAudit;
use App\Models\Simulation\SimAuditFinding;
use App\Simulation\SimContext;

/**
 * Mencatat temuan audit (TMU-) + rekomendasi. Temuan mayor/minor harus menunjuk butir kriteria yang punya
 * hasil "Tidak sesuai"; observasi boleh tanpa butir.
 */
class AddAuditFinding
{
    public function __construct(private SimContext $sim) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(SimAudit $audit, array $data): SimAuditFinding
    {
        $this->sim->authorize(SimAbility::ManageAudits);
        QualityRules::facility();
        $this->sim->assertInWorkspace($audit);

        if (! in_array($audit->status, [AuditStatus::InProgress, AuditStatus::Reported], true)) {
            throw new BusinessRuleException('Temuan dicatat setelah daftar periksa mulai diisi dan sebelum audit ditutup.');
        }

        $category = QualityRules::option(FindingCategory::class, $data['category'] ?? null, 'kategori temuan');
        $criterion = null;
        if (! HrRules::isBlank($data['criterion_id'] ?? null)) {
            $criterion = $audit->criteria()->find((int) $data['criterion_id']) ?? throw new BusinessRuleException('Butir kriteria tidak ditemukan di audit ini.');
        }

        if ($category !== FindingCategory::Observation) {
            if ($criterion === null) {
                throw new BusinessRuleException('Temuan mayor/minor harus menunjuk butir kriteria yang tidak sesuai.');
            }
            if (! $audit->results()->where('sim_audit_criterion_id', $criterion->id)->where('result', AuditResult::Nonconforming->value)->exists()) {
                throw new BusinessRuleException('Butir kriteria ini tidak punya hasil "Tidak sesuai". Pilih butir lain atau kategori Observasi.');
            }
        }

        $finding = SimAuditFinding::query()->create([
            'sim_audit_id' => $audit->id,
            'finding_number' => $this->sim->numbers->qualityNumber($this->sim->workspace(), 'TMU'),
            'sim_audit_criterion_id' => $criterion?->id,
            'category' => $category,
            'description' => QualityRules::required($data['description'] ?? null, 'uraian temuan', 10, 2000),
            'recommendation' => QualityRules::required($data['recommendation'] ?? null, 'rekomendasi', 10, 2000),
            'created_by' => auth()->id(),
            'creator_sim_role' => $this->sim->current->role()?->value,
        ]);

        $this->sim->activity->log('audit_finding_added', "Mencatat temuan {$finding->finding_number} ({$category->label()}) audit {$audit->audit_number}", $finding);

        return $finding;
    }
}
