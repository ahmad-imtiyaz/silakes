<?php

namespace App\Actions\Scenarios;

use App\Actions\Scenarios\Concerns\GuardsScenarioEdits;
use App\Models\ScenarioAttachment;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

class RemoveScenarioAttachment
{
    use GuardsScenarioEdits;

    public function handle(ScenarioAttachment $attachment, User $by): void
    {
        $scenario = $attachment->scenario;
        $this->ensureEditable($scenario, $by);

        Storage::disk('local')->delete($attachment->file_path);
        $attachment->delete();

        $this->logScenario($scenario, $by, 'scenario_attachment_removed', "Lampiran \"{$attachment->original_name}\" dihapus", ['section' => 'briefing']);
    }
}
