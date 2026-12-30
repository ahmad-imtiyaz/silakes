<?php

namespace App\Actions\Simulation\Quality;

use App\Enums\FmeaStatus;
use App\Enums\QualityActionSource;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimFmeaMode;
use App\Models\Simulation\SimQualityAction;
use App\Simulation\SimContext;

/** Menghapus mode kegagalan dari lembar FMEA draf (selama belum punya tindakan). */
class DeleteFmeaMode
{
    public function __construct(private SimContext $sim) {}

    public function handle(SimFmeaMode $mode): void
    {
        $this->sim->authorize(SimAbility::ManageFmea);
        QualityRules::facility();
        $this->sim->assertInWorkspace($mode);

        if ($mode->sheet->status !== FmeaStatus::Draft) {
            throw new BusinessRuleException("Lembar {$mode->sheet->fmea_number} sudah final.");
        }
        if (SimQualityAction::query()->fromSource(QualityActionSource::FmeaMode, $mode->id)->exists()) {
            throw new BusinessRuleException('Mode kegagalan ini sudah punya tindakan; tidak bisa dihapus.');
        }

        $this->sim->activity->log('fmea_mode_deleted', "Menghapus mode kegagalan {$mode->sheet->fmea_number} #{$mode->position}", $mode->sheet);
        $mode->delete();
    }
}
