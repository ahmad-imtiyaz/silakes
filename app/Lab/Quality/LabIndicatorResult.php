<?php

namespace App\Lab\Quality;

use App\Enums\MeasurementOutcome;

/**
 * Hasil hitung satu indikator mutu lab untuk satu semester. `rows` = data sumber untuk panel Telusuri,
 * `warnings` = catatan yang perlu diperhatikan (mis. sesi tanpa checklist kesiapan).
 */
final class LabIndicatorResult
{
    /**
     * @param  list<array<string, mixed>>  $rows
     * @param  list<string>  $warnings
     */
    public function __construct(
        public readonly ?int $numerator,
        public readonly ?int $denominator,
        public readonly ?float $result,
        public readonly float $target,
        public readonly MeasurementOutcome $outcome,
        public readonly string $note,
        public readonly array $rows = [],
        public readonly array $warnings = [],
    ) {}

    /**
     * @param  list<array<string, mixed>>  $rows
     * @param  list<string>  $warnings
     */
    public static function ratio(int $numerator, int $denominator, float $target, string $note, array $rows = [], array $warnings = [], MeasurementOutcome $empty = MeasurementOutcome::NoData): self
    {
        if ($denominator === 0) {
            return new self($numerator, 0, null, $target, $empty, $note, $rows, $warnings);
        }
        $result = round($numerator / $denominator * 100, 2);

        return new self($numerator, $denominator, $result, $target, $result >= $target ? MeasurementOutcome::Achieved : MeasurementOutcome::NotAchieved, $note, $rows, $warnings);
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @param  list<string>  $warnings
     */
    public static function count(int $count, float $target, string $note, array $rows = [], array $warnings = []): self
    {
        return new self($count, null, (float) $count, $target, $count >= $target ? MeasurementOutcome::Achieved : MeasurementOutcome::NotAchieved, $note, $rows, $warnings);
    }

    /**
     * Bentuk ringkas untuk disimpan di snapshot.
     *
     * @return array{note: string, rows: list<array<string, mixed>>, warnings: list<string>}
     */
    public function details(): array
    {
        return ['note' => $this->note, 'rows' => $this->rows, 'warnings' => $this->warnings];
    }
}
