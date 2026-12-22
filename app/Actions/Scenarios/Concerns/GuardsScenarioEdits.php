<?php

namespace App\Actions\Scenarios\Concerns;

use App\Enums\ScenarioStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Scenario;
use App\Models\User;
use App\Scenarios\ScenarioReadiness;
use Illuminate\Support\Facades\Gate;

trait GuardsScenarioEdits
{
    private function ensureEditable(Scenario $scenario, User $by): void
    {
        Gate::forUser($by)->authorize('update', $scenario);

        if ($scenario->isLocked()) {
            throw new BusinessRuleException('Skenario ini sudah dipakai sesi yang disiapkan atau berjalan, jadi isinya tidak bisa diubah lagi. Buat salinan untuk menyusun versi baru.');
        }
    }

    /**
     * Skenario yang sudah terbit harus tetap lengkap. Dipanggil di dalam transaksi agar perubahan dibatalkan.
     */
    private function ensureStillPublishable(Scenario $scenario, string $step): void
    {
        if ($scenario->status !== ScenarioStatus::Published) {
            return;
        }

        $issues = ScenarioReadiness::for($scenario)->issuesFor($step);

        if ($issues !== []) {
            throw new BusinessRuleException('Skenario sudah terbit, jadi bagian ini harus tetap lengkap. '.implode(' ', $issues));
        }
    }

    /**
     * @param  array<string, mixed>  $properties
     */
    private function logScenario(Scenario $scenario, User $by, string $event, string $description, array $properties = []): void
    {
        activity('app')->event($event)->causedBy($by)->performedOn($scenario)
            ->withProperties($properties)
            ->log($description);
    }
}
