<?php

namespace App\Actions\Scenarios;

use App\Actions\Scenarios\Concerns\GuardsScenarioEdits;
use App\Exceptions\BusinessRuleException;
use App\Models\Scenario;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

class DeleteScenario
{
    use GuardsScenarioEdits;

    public function handle(Scenario $scenario, User $by): void
    {
        Gate::forUser($by)->authorize('delete', $scenario);

        $sessions = $scenario->sessions()->count();
        if ($sessions > 0) {
            throw new BusinessRuleException("Skenario ini dipakai {$sessions} sesi praktikum, jadi tidak bisa dihapus. Batalkan sesi yang masih direncanakan dulu.");
        }

        $this->logScenario($scenario, $by, 'scenario_deleted', "Skenario \"{$scenario->title}\" dihapus");
        $scenario->delete();
    }
}
