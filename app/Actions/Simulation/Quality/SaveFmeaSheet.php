<?php

namespace App\Actions\Simulation\Quality;

use App\Actions\Simulation\Hr\HrRules;
use App\Enums\FmeaStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimFmeaSheet;
use App\Simulation\SimContext;
use Carbon\CarbonImmutable;

/**
 * Menyusun lembar FMEA draf: proses, ruang lingkup, tim, langkah proses, dan tanggal rencana perubahan
 * alur mulai berlaku ("lakukan FMEA pada alur pelabelan sebelum perubahan diterapkan").
 */
class SaveFmeaSheet
{
    public function __construct(private SimContext $sim) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(?SimFmeaSheet $sheet, array $data): SimFmeaSheet
    {
        $this->sim->authorize(SimAbility::ManageFmea);
        QualityRules::facility();

        if ($sheet !== null) {
            $this->sim->assertInWorkspace($sheet);
            if ($sheet->status !== FmeaStatus::Draft) {
                throw new BusinessRuleException("Lembar {$sheet->fmea_number} sudah final.");
            }
        }

        $steps = HrRules::items($data['steps'] ?? null, 'langkah proses', 15);
        foreach ($steps as $step) {
            if (mb_strlen($step) > 200) {
                throw new BusinessRuleException('Satu langkah proses paling panjang 200 karakter.');
            }
        }

        $change = null;
        if (! HrRules::isBlank($data['change_effective_on'] ?? null)) {
            $change = HrRules::date($data['change_effective_on'], 'tanggal perubahan mulai berlaku');
            if ($change->lt(CarbonImmutable::today())) {
                throw new BusinessRuleException('FMEA dilakukan sebelum perubahan diterapkan: tanggal mulai berlaku tidak boleh sebelum hari ini.');
            }
        }

        if ($sheet !== null) {
            $orphan = $sheet->modes()->whereNotIn('process_step', $steps)->pluck('process_step')->unique();
            if ($orphan->isNotEmpty()) {
                throw new BusinessRuleException('Langkah masih dipakai mode kegagalan: '.$orphan->implode(', ').'.');
            }
        }

        $fields = [
            'process' => QualityRules::required($data['process'] ?? null, 'nama proses', 5, 200),
            'scope' => HrRules::text($data['scope'] ?? null, 2000),
            'team' => HrRules::text($data['team'] ?? null, 1000),
            'steps' => $steps,
            'change_effective_on' => $change?->toDateString(),
        ];

        if ($sheet === null) {
            $sheet = SimFmeaSheet::query()->create($fields + [
                'fmea_number' => $this->sim->numbers->qualityNumber($this->sim->workspace(), 'FMEA'),
                'case_key' => HrRules::text($data['case_key'] ?? null, 30),
                'status' => FmeaStatus::Draft,
                'created_by' => auth()->id(),
                'creator_sim_role' => $this->sim->current->role()?->value,
            ]);
            $this->sim->activity->log('fmea_created', "Menyusun lembar {$sheet->fmea_number}: {$sheet->process}", $sheet);
        } else {
            $sheet->update($fields);
            $this->sim->activity->log('fmea_updated', "Mengubah lembar {$sheet->fmea_number}", $sheet);
        }

        return $sheet;
    }
}
