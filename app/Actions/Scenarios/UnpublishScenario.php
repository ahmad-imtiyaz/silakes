<?php

namespace App\Actions\Scenarios;

use App\Actions\Scenarios\Concerns\GuardsScenarioEdits;
use App\Enums\ScenarioStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Scenario;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Mengembalikan skenario terbit ke draf, selama belum pernah dijadwalkan.
 */
class UnpublishScenario
{
    use GuardsScenarioEdits;

    public function handle(Scenario $scenario, User $by): void
    {
        Gate::forUser($by)->authorize('update', $scenario);

        if ($scenario->sessions()->exists()) {
            throw new BusinessRuleException('Skenario sudah dijadwalkan untuk sesi praktikum, jadi tidak bisa dikembalikan ke draf.');
        }

        $scenario->update(['status' => ScenarioStatus::Draft]);
        $this->logScenario($scenario, $by, 'scenario_unpublished', "Skenario \"{$scenario->title}\" dikembalikan ke draf");
    }
}
