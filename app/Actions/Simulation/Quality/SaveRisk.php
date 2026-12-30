<?php

namespace App\Actions\Simulation\Quality;

use App\Actions\Simulation\Hr\HrRules;
use App\Enums\QualityActionSource;
use App\Enums\QualityActionStatus;
use App\Enums\ResidualStatus;
use App\Enums\RiskLevel;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimQualityAction;
use App\Models\Simulation\SimRisk;
use App\Simulation\SimContext;

/**
 * Menyusun/menilai satu baris register risiko ("rekam proses, risiko, sebab, dampak, kemungkinan, kendali
 * yang ada, tingkat risiko dan penanggung jawab. Nilai kembali risiko setelah mitigasi"). Tingkat risiko
 * = kemungkinan × dampak (matriks 5 × 5). Nilai residual berstatus *dinilai ulang* hanya bila risiko ini
 * punya tindakan mitigasi dan semuanya sudah ditutup efektif; sebelum itu *perkiraan* (tafsiran 9).
 */
class SaveRisk
{
    public function __construct(private SimContext $sim) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(?SimRisk $risk, array $data): SimRisk
    {
        $this->sim->authorize(SimAbility::ManageRisks);
        QualityRules::facility();
        if ($risk !== null) {
            $this->sim->assertInWorkspace($risk);
        }

        $likelihood = QualityRules::score($data['likelihood'] ?? null, 'kemungkinan', 1, 5);
        $impact = QualityRules::score($data['impact'] ?? null, 'dampak', 1, 5);
        $owner = QualityRules::employee($data['owner_id'] ?? null, 'penanggung jawab risiko') ?? throw new BusinessRuleException('Pilih penanggung jawab risiko.');

        $fields = [
            'sim_quality_unit_id' => QualityRules::qualityUnit($data['unit_id'] ?? null, 'unit')->id,
            'process' => QualityRules::required($data['process'] ?? null, 'proses', 3, 200),
            'risk' => QualityRules::required($data['risk'] ?? null, 'uraian risiko', 5, 1000),
            'cause' => QualityRules::required($data['cause'] ?? null, 'sebab', 5, 1000),
            'impact_text' => QualityRules::required($data['impact_text'] ?? null, 'dampak', 5, 1000),
            'existing_controls' => HrRules::text($data['existing_controls'] ?? null, 1000),
            'likelihood' => $likelihood,
            'impact' => $impact,
            'score' => $likelihood * $impact,
            'level' => RiskLevel::fromScore($likelihood * $impact),
            'owner_employee_id' => $owner->id,
            'residual_note' => HrRules::text($data['residual_note'] ?? null, 1000),
        ];

        $hasResidualL = ! HrRules::isBlank($data['residual_likelihood'] ?? null);
        $hasResidualI = ! HrRules::isBlank($data['residual_impact'] ?? null);
        if ($hasResidualL !== $hasResidualI) {
            throw new BusinessRuleException('Isi kemungkinan dan dampak residual bersamaan (atau kosongkan keduanya).');
        }

        if ($hasResidualL) {
            $rl = QualityRules::score($data['residual_likelihood'], 'kemungkinan residual', 1, 5);
            $ri = QualityRules::score($data['residual_impact'], 'dampak residual', 1, 5);
            $fields += [
                'residual_likelihood' => $rl,
                'residual_impact' => $ri,
                'residual_score' => $rl * $ri,
                'residual_level' => RiskLevel::fromScore($rl * $ri),
                'residual_status' => $risk !== null && self::mitigationDone($risk) ? ResidualStatus::Assessed : ResidualStatus::Estimated,
            ];
        } else {
            $fields += ['residual_likelihood' => null, 'residual_impact' => null, 'residual_score' => null, 'residual_level' => null, 'residual_status' => null];
        }

        if ($risk === null) {
            $risk = SimRisk::query()->create($fields + [
                'risk_number' => $this->sim->numbers->qualityNumber($this->sim->workspace(), 'RSK'),
                'created_by' => auth()->id(),
                'creator_sim_role' => $this->sim->current->role()?->value,
            ]);
            $this->sim->activity->log('risk_created', "Menambah risiko {$risk->risk_number} ({$risk->level->label()})", $risk);
        } else {
            $risk->update($fields);
            $residual = $risk->residual_level ? ", residual {$risk->residual_level->label()} ({$risk->residual_status->label()})" : '';
            $this->sim->activity->log('risk_updated', "Menilai risiko {$risk->risk_number}: {$risk->level->label()}{$residual}", $risk);
        }

        return $risk;
    }

    /** Risiko punya tindakan mitigasi dan semuanya sudah ditutup efektif. */
    public static function mitigationDone(SimRisk $risk): bool
    {
        $statuses = SimQualityAction::query()->fromSource(QualityActionSource::Risk, $risk->id)->pluck('status');

        return $statuses->isNotEmpty() && $statuses->every(fn (QualityActionStatus $status) => $status === QualityActionStatus::Closed);
    }
}
