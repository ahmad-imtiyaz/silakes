<?php

namespace App\Actions\Scenarios;

use App\Actions\Scenarios\Concerns\GuardsScenarioEdits;
use App\Models\Scenario;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Isian wizard "Umpan balik otomatis ke mahasiswa" (rancangan 17 bagian B). Ini pengaturan tampil, bukan isi
 * skenario, jadi tetap boleh diubah pemilik walau skenario sudah dipakai sesi: dosen bisa mematikannya
 * misalnya bila paket yang sama dipakai kelas lain di hari berbeda, lalu menyalakannya lagi.
 */
class SaveScenarioFeedbackSetting
{
    use GuardsScenarioEdits;

    public function handle(Scenario $scenario, bool $show, User $by): Scenario
    {
        Gate::forUser($by)->authorize('update', $scenario);

        if ($scenario->show_auto_feedback === $show) {
            return $scenario;
        }

        $scenario->update(['show_auto_feedback' => $show]);

        $this->logScenario($scenario, $by, 'scenario_updated',
            $show ? "Umpan balik otomatis skenario \"{$scenario->title}\" ditampilkan ke mahasiswa" : "Umpan balik otomatis skenario \"{$scenario->title}\" disembunyikan dari mahasiswa",
            ['section' => 'umpan_balik', 'show_auto_feedback' => $show]);

        return $scenario;
    }
}
