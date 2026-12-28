<?php

namespace App\Actions\Simulation\Puskesmas;

use App\Enums\ProgramEvaluationStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimProgramEvaluation;
use App\Models\Simulation\SimProgramEvaluationLine;
use App\Models\Simulation\SimProgramIndicator;
use App\Models\Simulation\SimRegion;
use App\Simulation\SimContext;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * PJ Program membuat lembar evaluasi (EVL-) satu indikator untuk satu bulan yang sudah berjalan (dokumen
 * Bu Arum U-06, Evaluasi dan tindak lanjut: "Bandingkan target dengan realisasi per wilayah"). Satu baris
 * per desa wilayah program; angkanya dihitung langsung dan baru dibekukan saat final.
 */
class CreateProgramEvaluation
{
    public function __construct(private SimContext $sim) {}

    public function handle(SimProgramIndicator $indicator, string $month): SimProgramEvaluation
    {
        $this->sim->authorize(SimAbility::ManageProgramEvaluations);
        PuskesmasRules::facility();
        $this->sim->assertInWorkspace($indicator);

        $start = preg_match('/^\d{4}-\d{2}$/', $month) === 1 ? CarbonImmutable::createFromFormat('!Y-m', $month) : null;
        if (! $start instanceof CarbonImmutable || $start->format('Y-m') !== $month) {
            throw new BusinessRuleException('Pilih bulan yang dievaluasi.');
        }

        if ($start->isAfter(now()->startOfMonth())) {
            throw new BusinessRuleException('Evaluasi hanya untuk bulan yang sudah berjalan.');
        }

        $existing = SimProgramEvaluation::query()->where('sim_program_indicator_id', $indicator->id)->whereDate('period_start', $start->toDateString())->value('evaluation_number');
        if ($existing !== null) {
            throw new BusinessRuleException("Lembar evaluasi {$indicator->code} bulan {$start->translatedFormat('F Y')} sudah ada ({$existing}).");
        }

        $program = $indicator->program;
        $regions = SimRegion::query()->when($program->regionIds() !== [], fn ($q) => $q->whereIn('id', $program->regionIds()))->orderBy('code')->get();
        if ($regions->isEmpty()) {
            throw new BusinessRuleException('Wilayah kerja belum punya desa/kelurahan.');
        }

        return DB::transaction(function () use ($indicator, $start, $regions): SimProgramEvaluation {
            $evaluation = SimProgramEvaluation::query()->create([
                'evaluation_number' => $this->sim->numbers->puskesmasNumber($this->sim->workspace(), 'EVL'),
                'sim_program_indicator_id' => $indicator->id,
                'period_start' => $start->toDateString(),
                'status' => ProgramEvaluationStatus::Draft,
                'prepared_by' => auth()->id(),
                'preparer_sim_role' => $this->sim->current->role()?->value,
            ]);

            foreach ($regions as $region) {
                SimProgramEvaluationLine::query()->create([
                    'sim_program_evaluation_id' => $evaluation->id,
                    'sim_region_id' => $region->id,
                    'target_percent' => $indicator->target_percent,
                ]);
            }

            $this->sim->activity->log('program_evaluation_created', "Menyusun lembar evaluasi {$evaluation->evaluation_number} {$indicator->code} {$start->translatedFormat('F Y')}", $evaluation);

            return $evaluation;
        });
    }
}
