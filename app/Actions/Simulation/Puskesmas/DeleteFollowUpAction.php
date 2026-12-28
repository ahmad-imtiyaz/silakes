<?php

namespace App\Actions\Simulation\Puskesmas;

use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimFollowUpAction;
use App\Simulation\SimContext;

/**
 * Menghapus RTL dari lembar evaluasi yang masih draf.
 */
class DeleteFollowUpAction
{
    public function __construct(private SimContext $sim) {}

    public function handle(SimFollowUpAction $action): void
    {
        $this->sim->authorize(SimAbility::ManageProgramEvaluations);
        PuskesmasRules::facility();
        $this->sim->assertInWorkspace($action);
        $evaluation = $action->evaluation;

        if ($evaluation->isFinal()) {
            throw new BusinessRuleException("{$evaluation->evaluation_number} sudah final; RTL tidak dihapus.");
        }

        $number = $action->action_number;
        $action->delete();
        $this->sim->activity->log('follow_up_deleted', "Menghapus {$number} dari {$evaluation->evaluation_number}", $evaluation);
    }
}
