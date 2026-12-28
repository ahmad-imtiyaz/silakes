<?php

namespace App\Simulation\Puskesmas;

use App\Models\Simulation\SimFollowUpAction;
use App\Models\Simulation\SimProgramEvaluation;
use App\Models\Simulation\SimProgramEvaluationLine;

/**
 * Isi lembar evaluasi: target vs realisasi per desa + gabungan. Lembar draf dihitung langsung dari data
 * peserta (aturan cakupan yang sama dengan laporan bulanan); lembar final memakai angka yang dibekukan.
 */
final class EvaluationSheet
{
    /**
     * @return array{rows: list<array{line: SimProgramEvaluationLine, coverage: CoverageRow, actions: list<SimFollowUpAction>}>, total: CoverageRow, unidentified: int}
     */
    public static function for(SimProgramEvaluation $evaluation): array
    {
        $evaluation->loadMissing(['indicator.program', 'lines.region', 'followUps.pic', 'followUps.region']);
        $lines = $evaluation->lines;
        $actionsByRegion = $evaluation->followUps->groupBy(fn (SimFollowUpAction $action) => (int) $action->sim_region_id);

        if ($evaluation->isFinal()) {
            $rows = $lines->map(fn (SimProgramEvaluationLine $line) => new CoverageRow($line->region, (int) $line->numerator, $line->denominator, (int) $line->visits, (float) $line->target_percent))->values()->all();
            $unidentified = 0;
        } else {
            $result = app(CoverageCalculator::class)->calculate($evaluation->indicator, $evaluation->period_start, array_values($lines->pluck('sim_region_id')->map(fn ($id) => (int) $id)->all()));
            $byRegion = collect($result->rows)->keyBy(fn (CoverageRow $row) => (int) $row->region?->id);
            $rows = $lines->map(fn (SimProgramEvaluationLine $line) => $byRegion->get($line->sim_region_id) ?? new CoverageRow($line->region, 0, null, 0, (float) $line->target_percent))->values()->all();
            $unidentified = $result->unidentifiedVisits;
        }

        $target = (float) $evaluation->indicator->target_percent;
        $complete = $rows !== [] && array_filter($rows, fn (CoverageRow $row) => $row->denominator === null) === [];
        $total = new CoverageRow(
            null,
            array_sum(array_map(fn (CoverageRow $row) => $row->numerator, $rows)),
            $complete ? array_sum(array_map(fn (CoverageRow $row) => (int) $row->denominator, $rows)) : null,
            array_sum(array_map(fn (CoverageRow $row) => $row->visits, $rows)),
            $target,
        );

        $out = [];
        foreach ($lines->values() as $i => $line) {
            $out[] = [
                'line' => $line,
                'coverage' => $rows[$i],
                'actions' => array_values($actionsByRegion->get($line->sim_region_id)?->all() ?? []),
            ];
        }

        return ['rows' => $out, 'total' => $total, 'unidentified' => $unidentified];
    }
}
