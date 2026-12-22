<?php

namespace App\Grading;

use App\Models\Rubric;
use App\Models\User;

/**
 * Skenario selalu memakai SALINAN rubrik, sehingga mengubah templat tidak mengubah nilai lama.
 */
final class RubricCopier
{
    /** Skala skor rubrik standar (Panduan Bab 6.4). */
    public const SCALE = 4;

    public static function copy(Rubric $source, User $owner, string $name, bool $asTemplate = false): Rubric
    {
        $source->loadMissing('criteria.levels');

        $copy = Rubric::query()->create(['owner_id' => $owner->id, 'name' => $name, 'is_template' => $asTemplate]);

        foreach ($source->criteria as $criterion) {
            $newCriterion = $copy->criteria()->create($criterion->only(['name', 'weight', 'position']));

            foreach ($criterion->levels as $level) {
                $newCriterion->levels()->create($level->only(['score', 'descriptor']));
            }
        }

        return $copy;
    }

    /**
     * Mengganti seluruh kriteria rubrik dengan isian form.
     *
     * @param  array<int, array{name: string, weight: int|string, levels: array<int|string, string>}>  $criteria
     */
    public static function fill(Rubric $rubric, array $criteria): void
    {
        $rubric->criteria()->delete();

        foreach (array_values($criteria) as $position => $criterion) {
            $newCriterion = $rubric->criteria()->create([
                'name' => trim($criterion['name']),
                'weight' => (int) $criterion['weight'],
                'position' => $position + 1,
            ]);

            foreach (range(1, self::SCALE) as $score) {
                $newCriterion->levels()->create(['score' => $score, 'descriptor' => trim((string) ($criterion['levels'][$score] ?? ''))]);
            }
        }
    }
}
