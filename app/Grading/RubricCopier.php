<?php

namespace App\Grading;

use App\Models\Rubric;
use App\Models\RubricCriterion;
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
     * Isi rubrik dalam bentuk isian form (dipakai editor rubrik di wizard dan halaman templat).
     *
     * @return list<array{name: string, weight: int, levels: array<int, string>}>
     */
    public static function toForm(Rubric $rubric): array
    {
        $rubric->loadMissing('criteria.levels');

        return array_values($rubric->criteria->sortBy('position')->map(fn (RubricCriterion $criterion) => [
            'name' => $criterion->name,
            'weight' => (int) $criterion->weight,
            'levels' => collect(range(1, self::SCALE))
                ->mapWithKeys(fn (int $score) => [$score => (string) $criterion->levels->firstWhere('score', $score)?->descriptor])
                ->all(),
        ])->all());
    }

    /**
     * Baris kriteria kosong untuk form.
     *
     * @return array{name: string, weight: int, levels: array<int, string>}
     */
    public static function blankCriterion(): array
    {
        return ['name' => '', 'weight' => 0, 'levels' => array_fill_keys(range(1, self::SCALE), '')];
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
