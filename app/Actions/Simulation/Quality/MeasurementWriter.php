<?php

namespace App\Actions\Simulation\Quality;

use App\Enums\MeasurementSource;
use App\Enums\MeasurementStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimQualityIndicator;
use App\Models\Simulation\SimQualityMeasurement;
use App\Models\Simulation\SimQualityUnit;
use App\Simulation\Quality\Achievement;
use App\Simulation\Quality\QualityPeriod;
use App\Simulation\SimContext;

/**
 * Menyimpan draf pengukuran (manual atau dari data aplikasi): target & faktor disalin dari master,
 * capaian dan status capaian dihitung langsung. Pengukuran tervalidasi tidak bisa ditimpa.
 */
final class MeasurementWriter
{
    public function __construct(private SimContext $sim) {}

    /**
     * @param  array{numerator?: list<string>, denominator?: list<string>, label?: string}|null  $refs
     */
    public function save(SimQualityIndicator $indicator, SimQualityUnit $unit, QualityPeriod $period, ?float $numerator, ?float $denominator, bool $dataComplete, MeasurementSource $source, ?array $refs, ?string $note): SimQualityMeasurement
    {
        if ($period->isFuture()) {
            throw new BusinessRuleException('Periode '.$period->label().' belum dimulai.');
        }

        if (($numerator === null) !== ($denominator === null)) {
            throw new BusinessRuleException('Isi pembilang dan penyebut, atau kosongkan keduanya bila data belum ada.');
        }

        if ($numerator !== null && $denominator !== null) {
            if ($denominator > 0 && $numerator / $denominator * $indicator->factor > 100.0001) {
                throw new BusinessRuleException($indicator->factor === 100
                    ? 'Pembilang (A) tidak boleh lebih besar dari penyebut (B).'
                    : 'Capaian indeks tidak boleh lebih dari 100. Periksa komponen A dan B.');
            }

            if ($denominator <= 0 && $numerator > 0) {
                throw new BusinessRuleException('Penyebut (B) nol, jadi pembilang (A) juga harus nol.');
            }
        }

        $measurement = SimQualityMeasurement::query()
            ->where('sim_quality_indicator_id', $indicator->id)
            ->where('sim_quality_unit_id', $unit->id)
            ->whereDate('period_start', $period->start->toDateString())
            ->lockForUpdate()
            ->first();

        if ($measurement?->isValidated()) {
            throw new BusinessRuleException('Pengukuran '.$indicator->code.' '.$period->label().' sudah divalidasi. Buka validasinya dulu (Tim Mutu) bila perlu dikoreksi.');
        }

        $achievement = Achievement::compute($numerator, $denominator, $dataComplete, $indicator->target_operator, (float) $indicator->target_value, $indicator->factor);

        $measurement ??= new SimQualityMeasurement([
            'sim_quality_indicator_id' => $indicator->id,
            'sim_quality_unit_id' => $unit->id,
            'period_start' => $period->start->toDateString(),
        ]);

        $measurement->fill([
            'period_end' => $period->end->toDateString(),
            'numerator' => $numerator,
            'denominator' => $denominator,
            'data_complete' => $dataComplete,
            'source' => $source,
            'source_refs' => $refs,
            'target_operator' => $indicator->target_operator,
            'target_value' => $indicator->target_value,
            'factor' => $indicator->factor,
            'result' => $achievement->result,
            'outcome' => $achievement->outcome,
            'status' => MeasurementStatus::Draft,
            'note' => $note,
            'is_history' => false,
            'entered_by' => auth()->id(),
            'entered_sim_role' => $this->sim->current->role()?->value,
            'entered_at' => now(),
        ])->save();

        return $measurement;
    }
}
