<?php

namespace App\Lab\Quality;

use App\Models\AcademicTerm;
use App\Models\LabIndicator;
use App\Models\LabIndicatorSnapshot;
use Illuminate\Support\Collection;

/**
 * Satu sumber angka indikator mutu lab per semester: angka beku bila semester sudah ditetapkan, selain itu dihitung
 * langsung. Dipakai halaman Indikator Mutu Lab, cetakan, beranda Kepala Lab, dan laporan semester bagian F.
 */
final class LabIndicatorBoard
{
    /**
     * @return array{rows: Collection<int, array{indicator: LabIndicator, result: LabIndicatorResult}>, snapshot: LabIndicatorSnapshot|null}
     */
    public static function for(AcademicTerm $term): array
    {
        $indicators = LabIndicator::query()->orderBy('position')->get();
        $snapshots = LabIndicatorSnapshot::query()->with('setter:id,name')->where('academic_term_id', $term->id)->get()->keyBy('lab_indicator_id');
        $live = $snapshots->isEmpty() ? (new LabIndicatorCalculator($term))->all($indicators) : [];

        return [
            'rows' => $indicators->map(function (LabIndicator $indicator) use ($snapshots, $live) {
                $snap = $snapshots->get($indicator->id);
                $result = $snap !== null
                    ? new LabIndicatorResult($snap->numerator, $snap->denominator, $snap->result === null ? null : (float) $snap->result, (float) $snap->target_value, $snap->outcome,
                        (string) ($snap->details['note'] ?? ''), $snap->details['rows'] ?? [], $snap->details['warnings'] ?? [])
                    : $live[$indicator->id];

                return ['indicator' => $indicator, 'result' => $result];
            }),
            'snapshot' => $snapshots->first(),
        ];
    }

    /** Tampilan capaian: persen atau kali per semester. */
    public static function format(LabIndicator $indicator, LabIndicatorResult $result): string
    {
        if ($result->result === null) {
            return '–';
        }

        return $indicator->isCount() ? angka($result->result, 0).'×' : angka($result->result, 2).'%';
    }
}
