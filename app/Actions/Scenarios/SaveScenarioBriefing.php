<?php

namespace App\Actions\Scenarios;

use App\Actions\Scenarios\Concerns\GuardsScenarioEdits;
use App\Models\Scenario;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/**
 * Langkah 2 wizard: briefing kasus (Markdown sederhana).
 */
class SaveScenarioBriefing
{
    use GuardsScenarioEdits;

    public const MAX_LENGTH = 10000;

    public function handle(Scenario $scenario, ?string $briefing, User $by): void
    {
        $this->ensureEditable($scenario, $by);

        Validator::make(['briefing' => $briefing], ['briefing' => ['nullable', 'string', 'max:'.self::MAX_LENGTH]], [], ['briefing' => 'briefing'])->validate();

        DB::transaction(function () use ($scenario, $briefing, $by) {
            $scenario->update(['briefing' => filled($briefing) ? trim($briefing) : null]);

            $this->ensureStillPublishable($scenario, 'briefing');
            $this->logScenario($scenario, $by, 'scenario_updated', "Briefing skenario \"{$scenario->title}\" diubah", ['section' => 'briefing']);
        });
    }
}
