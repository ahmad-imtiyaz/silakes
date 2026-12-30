<?php

namespace App\Actions\Simulation\Quality;

use App\Enums\SimAbility;
use App\Models\Simulation\SimQualityIndicator;
use App\Simulation\SimContext;

/**
 * Tim Mutu mengaktifkan/menonaktifkan indikator (master: "Aktifkan bila RS memiliki layanan …").
 * Hanya indikator aktif yang diukur dan tampil di Dashboard Mutu; pengukuran lama tetap tersimpan.
 */
class SetQualityIndicatorActive
{
    public function __construct(private SimContext $sim) {}

    public function handle(SimQualityIndicator $indicator, bool $active): SimQualityIndicator
    {
        $this->sim->authorize(SimAbility::ManageQualityIndicators);
        QualityRules::facility();
        $this->sim->assertInWorkspace($indicator);

        if ($indicator->is_active !== $active) {
            $indicator->forceFill(['is_active' => $active])->save();
            $this->sim->activity->log($active ? 'quality_indicator_activated' : 'quality_indicator_deactivated', ($active ? 'Mengaktifkan' : 'Menonaktifkan')." indikator mutu {$indicator->code} {$indicator->name}", $indicator);
        }

        return $indicator;
    }
}
