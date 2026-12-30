<?php

namespace App\Actions\Simulation\Quality;

use App\Actions\Simulation\Hr\HrRules;
use App\Enums\FmeaStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimFmeaMode;
use App\Models\Simulation\SimFmeaSheet;
use App\Simulation\Quality\FmeaPriority;
use App\Simulation\SimContext;

/**
 * Menambah/mengubah mode kegagalan ("catat kemungkinan kegagalan proses, dampak, sebab, dan kendali. Skor
 * dampak, kemungkinan, dan kemampuan deteksi dengan skala latihan"): S/O/D 1–10, RPN = S × O × D.
 */
class SaveFmeaMode
{
    public function __construct(private SimContext $sim) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(SimFmeaSheet $sheet, ?SimFmeaMode $mode, array $data): SimFmeaMode
    {
        $this->sim->authorize(SimAbility::ManageFmea);
        QualityRules::facility();
        $this->sim->assertInWorkspace($sheet);

        if ($sheet->status !== FmeaStatus::Draft) {
            throw new BusinessRuleException("Lembar {$sheet->fmea_number} sudah final.");
        }
        if ($mode !== null && $mode->sim_fmea_sheet_id !== $sheet->id) {
            throw new BusinessRuleException('Mode kegagalan tidak ditemukan di lembar ini.');
        }

        $step = (string) ($data['process_step'] ?? '');
        if (! in_array($step, $sheet->steps ?? [], true)) {
            throw new BusinessRuleException('Pilih langkah proses dari lembar ini.');
        }

        $severity = QualityRules::score($data['severity'] ?? null, 'skor keparahan (S)', 1, 10);
        $occurrence = QualityRules::score($data['occurrence'] ?? null, 'skor kemungkinan (O)', 1, 10);
        $detection = QualityRules::score($data['detection'] ?? null, 'skor deteksi (D)', 1, 10);

        $fields = [
            'process_step' => $step,
            'failure_mode' => QualityRules::required($data['failure_mode'] ?? null, 'mode kegagalan', 5, 1000),
            'effect' => QualityRules::required($data['effect'] ?? null, 'dampak', 5, 1000),
            'cause' => QualityRules::required($data['cause'] ?? null, 'sebab', 5, 1000),
            'controls' => HrRules::text($data['controls'] ?? null, 1000),
            'severity' => $severity,
            'occurrence' => $occurrence,
            'detection' => $detection,
            'rpn' => FmeaPriority::rpn($severity, $occurrence, $detection),
        ];

        if ($mode === null) {
            $mode = SimFmeaMode::query()->create($fields + [
                'sim_fmea_sheet_id' => $sheet->id,
                'position' => (int) $sheet->modes()->max('position') + 1,
            ]);
        } else {
            $mode->update($fields);
        }

        $this->sim->activity->log('fmea_mode_saved', "Menilai mode kegagalan {$sheet->fmea_number} #{$mode->position}: RPN {$mode->rpn}", $mode);

        return $mode;
    }
}
