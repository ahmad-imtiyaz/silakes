<?php

namespace App\Actions\Scenarios;

use App\Actions\Scenarios\Concerns\GuardsScenarioEdits;
use App\Enums\ScenarioStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Scenario;
use App\Models\User;
use App\Scenarios\ScenarioReadiness;
use Illuminate\Support\Facades\Gate;

class PublishScenario
{
    use GuardsScenarioEdits;

    public function handle(Scenario $scenario, User $by): void
    {
        Gate::forUser($by)->authorize('update', $scenario);

        if ($scenario->status === ScenarioStatus::Published) {
            return;
        }

        $issues = ScenarioReadiness::for($scenario)->publishIssues();
        if ($issues !== []) {
            throw new BusinessRuleException('Skenario belum bisa diterbitkan. '.implode(' ', $issues));
        }

        $scenario->update(['status' => ScenarioStatus::Published]);
        $this->logScenario($scenario, $by, 'scenario_published', "Skenario \"{$scenario->title}\" diterbitkan");
    }
}
