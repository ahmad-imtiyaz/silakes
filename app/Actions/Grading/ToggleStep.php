<?php

namespace App\Actions\Grading;

use App\Exceptions\BusinessRuleException;
use App\Models\ScenarioStep;
use App\Models\SimWorkspace;
use App\Models\StepProgress;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Mencentang / membatalkan centang satu langkah praktik (checklist kelompok).
 */
class ToggleStep
{
    public function handle(SimWorkspace $workspace, ScenarioStep $step, User $by, bool $done): ?StepProgress
    {
        $submission = $workspace->submission ?? throw new BusinessRuleException('Lembar pengumpulan belum dibuat. Hubungi dosen.');
        Gate::forUser($by)->authorize('work', $submission);

        if ($step->scenario_id !== $workspace->session->scenario_id) {
            throw new BusinessRuleException('Langkah ini bukan bagian dari skenario sesi.');
        }

        if (! $done) {
            $workspace->stepProgress()->where('scenario_step_id', $step->id)->delete();

            return null;
        }

        return $workspace->stepProgress()->firstOrCreate(
            ['scenario_step_id' => $step->id],
            ['done_at' => now(), 'done_by' => $by->id],
        );
    }
}
