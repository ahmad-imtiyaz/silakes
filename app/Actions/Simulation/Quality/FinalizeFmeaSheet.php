<?php

namespace App\Actions\Simulation\Quality;

use App\Enums\FmeaStatus;
use App\Enums\QualityActionSource;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimFmeaMode;
use App\Models\Simulation\SimFmeaSheet;
use App\Models\Simulation\SimQualityAction;
use App\Simulation\SimContext;

/**
 * Memfinalkan lembar FMEA ("lembar FMEA dan prioritas mitigasi"): paling sedikit satu mode kegagalan,
 * tanggal perubahan mulai berlaku terisi, dan setiap mode prioritas (RPN ≥ 100 atau S ≥ 9) sudah punya
 * tindakan mitigasi.
 */
class FinalizeFmeaSheet
{
    public function __construct(private SimContext $sim) {}

    public function handle(SimFmeaSheet $sheet): SimFmeaSheet
    {
        $this->sim->authorize(SimAbility::ManageFmea);
        QualityRules::facility();
        $this->sim->assertInWorkspace($sheet);

        if ($sheet->status !== FmeaStatus::Draft) {
            throw new BusinessRuleException("Lembar {$sheet->fmea_number} sudah final.");
        }

        $modes = $sheet->modes()->get();
        if ($modes->isEmpty()) {
            throw new BusinessRuleException('Tambahkan paling sedikit satu mode kegagalan.');
        }
        if ($sheet->change_effective_on === null) {
            throw new BusinessRuleException('Isi tanggal rencana perubahan alur mulai berlaku.');
        }

        $withAction = SimQualityAction::query()->fromSource(QualityActionSource::FmeaMode, $modes->modelKeys())->pluck('source_id')->all();
        $missing = $modes->filter(fn (SimFmeaMode $mode) => $mode->requiresAction() && ! in_array($mode->id, $withAction))->map(fn (SimFmeaMode $mode) => "#{$mode->position} (RPN {$mode->rpn})");

        if ($missing->isNotEmpty()) {
            throw new BusinessRuleException('Mode prioritas belum punya tindakan mitigasi: '.$missing->implode(', ').'.');
        }

        $sheet->update(['status' => FmeaStatus::Final, 'finalized_by' => auth()->id(), 'finalized_at' => now()]);
        $this->sim->activity->log('fmea_finalized', "Memfinalkan lembar {$sheet->fmea_number}", $sheet);

        return $sheet;
    }
}
