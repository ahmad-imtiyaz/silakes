<?php

namespace App\Actions\Simulation\Quality;

use App\Enums\QualityActionSource;
use App\Enums\QualityActionStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimFmeaMode;
use App\Models\Simulation\SimQualityAction;
use App\Simulation\Quality\FmeaPriority;
use App\Simulation\SimContext;

/** Skor ulang mode kegagalan setelah semua tindakannya ditutup efektif → RPN setelah perbaikan. */
class RescoreFmeaMode
{
    public function __construct(private SimContext $sim) {}

    public function handle(SimFmeaMode $mode, mixed $severity, mixed $occurrence, mixed $detection): SimFmeaMode
    {
        $this->sim->authorize(SimAbility::ManageFmea);
        QualityRules::facility();
        $this->sim->assertInWorkspace($mode);

        $statuses = SimQualityAction::query()->fromSource(QualityActionSource::FmeaMode, $mode->id)->pluck('status');
        if ($statuses->isEmpty() || $statuses->contains(fn (QualityActionStatus $status) => $status !== QualityActionStatus::Closed)) {
            throw new BusinessRuleException('Skor ulang dilakukan setelah semua tindakan mode ini ditutup efektif.');
        }

        $s = QualityRules::score($severity, 'skor keparahan (S)', 1, 10);
        $o = QualityRules::score($occurrence, 'skor kemungkinan (O)', 1, 10);
        $d = QualityRules::score($detection, 'skor deteksi (D)', 1, 10);

        $mode->update(['after_severity' => $s, 'after_occurrence' => $o, 'after_detection' => $d, 'after_rpn' => FmeaPriority::rpn($s, $o, $d)]);
        $this->sim->activity->log('fmea_mode_rescored', "Skor ulang {$mode->sheet->fmea_number} #{$mode->position}: RPN {$mode->rpn} → {$mode->after_rpn}", $mode);

        return $mode;
    }
}
