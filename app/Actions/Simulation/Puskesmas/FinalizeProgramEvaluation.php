<?php

namespace App\Actions\Simulation\Puskesmas;

use App\Enums\ProgramEvaluationStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimProgramEvaluation;
use App\Simulation\Puskesmas\EvaluationSheet;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * PJ Program memfinalkan lembar evaluasi (keputusan user 29 Des 2026). Syarat (rancangan 14):
 * - tanggal dan hasil lokakarya mini terisi;
 * - setiap desa punya penyebut (V-1);
 * - desa yang belum mencapai target punya kendala dan minimal satu RTL untuk desa itu (bukti praktik:
 *   "tetapkan tindak lanjut untuk Desa B").
 * Angka per desa dibekukan; status RTL tetap bisa diperbarui sesudahnya.
 */
class FinalizeProgramEvaluation
{
    public function __construct(private SimContext $sim) {}

    public function handle(SimProgramEvaluation $evaluation): SimProgramEvaluation
    {
        $this->sim->authorize(SimAbility::ManageProgramEvaluations);
        PuskesmasRules::facility();
        $this->sim->assertInWorkspace($evaluation);

        if ($evaluation->isFinal()) {
            throw new BusinessRuleException("{$evaluation->evaluation_number} sudah final.");
        }

        if ($evaluation->meeting_on === null || trim((string) $evaluation->meeting_notes) === '') {
            throw new BusinessRuleException('Isi tanggal dan hasil lokakarya mini sebelum lembar evaluasi difinalkan.');
        }

        $sheet = EvaluationSheet::for($evaluation);
        $problems = [];
        foreach ($sheet['rows'] as $row) {
            $name = $row['line']->region->name;
            $coverage = $row['coverage'];

            if ($coverage->missingDenominator()) {
                $problems[] = "{$name}: penyebut kosong atau nol";

                continue;
            }

            if ($coverage->reached() === false) {
                if (trim((string) $row['line']->constraints) === '') {
                    $problems[] = "{$name}: belum mencapai target, tulis kendalanya";
                }
                if ($row['actions'] === []) {
                    $problems[] = "{$name}: belum mencapai target, susun minimal satu RTL untuk desa ini";
                }
            }
        }

        if ($problems !== []) {
            throw new BusinessRuleException('Lembar evaluasi belum bisa difinalkan: '.implode('; ', $problems).'.');
        }

        DB::transaction(function () use ($evaluation, $sheet): void {
            foreach ($sheet['rows'] as $row) {
                $row['line']->update([
                    'numerator' => $row['coverage']->numerator,
                    'denominator' => $row['coverage']->denominator,
                    'visits' => $row['coverage']->visits,
                    'coverage' => $row['coverage']->coverage(),
                ]);
            }

            $evaluation->update([
                'status' => ProgramEvaluationStatus::Final,
                'finalized_by' => auth()->id(),
                'finalizer_sim_role' => $this->sim->current->role()?->value,
                'finalized_at' => now(),
            ]);
        });

        $this->sim->activity->log('program_evaluation_finalized', "Memfinalkan lembar evaluasi {$evaluation->evaluation_number}", $evaluation, [
            'total' => ['numerator' => $sheet['total']->numerator, 'denominator' => $sheet['total']->denominator, 'coverage' => $sheet['total']->coverage()],
        ]);

        return $evaluation->refresh();
    }
}
