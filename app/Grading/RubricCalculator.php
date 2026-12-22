<?php

namespace App\Grading;

use App\Models\RubricCriterion;

/**
 * Nilai akhir rubrik (Panduan Bab 6.4): Σ (skor ÷ skor maksimal × bobot).
 * Contoh: 3/4×30 + 2/4×30 + 4/4×20 + 4/4×20 = 77,5.
 */
final class RubricCalculator
{
    /** Skor maksimal bila kriteria belum punya deskriptor level. */
    public const DEFAULT_MAX = 4;

    /**
     * @param  iterable<RubricCriterion>  $criteria
     * @param  array<int, int|null>  $scores  id kriteria => skor
     */
    public static function final(iterable $criteria, array $scores): float
    {
        $total = 0.0;

        foreach ($criteria as $criterion) {
            $score = $scores[$criterion->id] ?? null;

            if ($score !== null) {
                $total += self::contribution($criterion, $score);
            }
        }

        return round($total, 2);
    }

    /** Sumbangan satu kriteria ke nilai akhir. */
    public static function contribution(RubricCriterion $criterion, int $score): float
    {
        return $score / self::maxScore($criterion) * (float) $criterion->weight;
    }

    public static function maxScore(RubricCriterion $criterion): int
    {
        $max = $criterion->relationLoaded('levels') ? $criterion->levels->max('score') : $criterion->levels()->max('score');

        return max(1, (int) ($max ?: self::DEFAULT_MAX));
    }

    /**
     * Skor yang boleh dipilih untuk satu kriteria (1 sampai skor maksimal).
     *
     * @return list<int>
     */
    public static function scale(RubricCriterion $criterion): array
    {
        return range(1, self::maxScore($criterion));
    }
}
