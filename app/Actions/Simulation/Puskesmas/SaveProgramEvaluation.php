<?php

namespace App\Actions\Simulation\Puskesmas;

use App\Actions\Simulation\Hr\HrRules;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimProgramEvaluation;
use App\Simulation\SimContext;

/**
 * Mengisi lembar evaluasi draf: tanggal & hasil lokakarya mini dan kendala per desa.
 */
class SaveProgramEvaluation
{
    public function __construct(private SimContext $sim) {}

    /**
     * @param  array<string, mixed>  $data  meeting_on, meeting_notes, constraints [region_id => teks]
     */
    public function handle(SimProgramEvaluation $evaluation, array $data): SimProgramEvaluation
    {
        $this->sim->authorize(SimAbility::ManageProgramEvaluations);
        PuskesmasRules::facility();
        $this->sim->assertInWorkspace($evaluation);

        if ($evaluation->isFinal()) {
            throw new BusinessRuleException("{$evaluation->evaluation_number} sudah final. Status RTL tetap bisa diperbarui.");
        }

        $meetingOn = HrRules::isBlank($data['meeting_on'] ?? null) ? null : HrRules::date($data['meeting_on'], 'tanggal lokakarya mini');
        if ($meetingOn !== null && $meetingOn->isAfter(now()->startOfDay())) {
            throw new BusinessRuleException('Tanggal lokakarya mini tidak boleh di masa depan.');
        }

        if ($meetingOn !== null && $meetingOn->lt($evaluation->period_start)) {
            throw new BusinessRuleException('Lokakarya mini diadakan pada atau setelah bulan yang dievaluasi.');
        }

        $evaluation->update([
            'meeting_on' => $meetingOn?->toDateString(),
            'meeting_notes' => HrRules::text($data['meeting_notes'] ?? null, 3000),
        ]);

        $constraints = (array) ($data['constraints'] ?? []);
        foreach ($evaluation->lines()->get() as $line) {
            if (array_key_exists($line->sim_region_id, $constraints)) {
                $line->update(['constraints' => HrRules::text($constraints[$line->sim_region_id], 2000)]);
            }
        }

        $this->sim->activity->log('program_evaluation_updated', "Mengisi lembar evaluasi {$evaluation->evaluation_number}", $evaluation);

        return $evaluation;
    }
}
