<?php

namespace App\Actions\Simulation\Puskesmas;

use App\Actions\Simulation\Hr\HrRules;
use App\Enums\FollowUpStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimFollowUpAction;
use App\Models\Simulation\SimProgramEvaluation;
use App\Simulation\SimContext;

/**
 * Rencana tindak lanjut (RTL-) di lembar evaluasi draf (dokumen Bu Arum U-06: "Catat … tindakan perbaikan,
 * penanggung jawab, tenggat, dan status"). Desa boleh dikosongkan untuk tindakan yang berlaku umum.
 * Setelah lembar final, isi RTL tidak diubah lagi; hanya statusnya yang diperbarui (UpdateFollowUpStatus).
 */
class SaveFollowUpAction
{
    public function __construct(private SimContext $sim) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(SimProgramEvaluation $evaluation, array $data, ?SimFollowUpAction $action = null): SimFollowUpAction
    {
        $this->sim->authorize(SimAbility::ManageProgramEvaluations);
        PuskesmasRules::facility();
        $this->sim->assertInWorkspace($evaluation);

        if ($action !== null && $action->sim_program_evaluation_id !== $evaluation->id) {
            throw new BusinessRuleException('RTL ini bukan bagian dari lembar evaluasi yang dipilih.');
        }

        if ($evaluation->isFinal()) {
            throw new BusinessRuleException("{$evaluation->evaluation_number} sudah final. Perbarui status RTL saja.");
        }

        $regionId = (int) ($data['sim_region_id'] ?? 0);
        if ($regionId !== 0 && ! $evaluation->lines()->where('sim_region_id', $regionId)->exists()) {
            throw new BusinessRuleException('Pilih desa dari lembar evaluasi ini.');
        }

        $due = HrRules::date($data['due_on'] ?? null, 'tenggat');
        if ($due->lt($evaluation->period_start)) {
            throw new BusinessRuleException('Tenggat tidak boleh sebelum bulan yang dievaluasi.');
        }

        $attributes = [
            'sim_region_id' => $regionId !== 0 ? $regionId : null,
            'problem' => HrRules::text($data['problem'] ?? null, 2000) ?? throw new BusinessRuleException('Tulis masalah yang ditindaklanjuti.'),
            'action' => HrRules::text($data['action'] ?? null, 2000) ?? throw new BusinessRuleException('Tulis tindakan perbaikan.'),
            'pic_employee_id' => (PuskesmasRules::employee($data['pic_employee_id'] ?? null, 'penanggung jawab') ?? throw new BusinessRuleException('Pilih penanggung jawab RTL.'))->id,
            'due_on' => $due->toDateString(),
        ];

        if ($action === null) {
            $action = SimFollowUpAction::query()->create([
                ...$attributes,
                'action_number' => $this->sim->numbers->puskesmasNumber($this->sim->workspace(), 'RTL'),
                'sim_program_evaluation_id' => $evaluation->id,
                'status' => FollowUpStatus::Planned,
                'created_by' => auth()->id(),
                'creator_sim_role' => $this->sim->current->role()?->value,
            ]);
            $this->sim->activity->log('follow_up_created', "Menyusun {$action->action_number} di {$evaluation->evaluation_number}", $action, ['region' => $action->region?->code]);

            return $action;
        }

        $action->update($attributes);
        $this->sim->activity->log('follow_up_updated', "Mengubah {$action->action_number}", $action);

        return $action;
    }
}
