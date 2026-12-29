<?php

namespace App\Simulation\Logistics;

use App\Enums\SupplierRating;

/**
 * Hasil hitung evaluasi pemasok (lihat SupplierEvaluator).
 */
final readonly class SupplierEvaluationResult
{
    /**
     * @param  list<array<string, mixed>>  $criteria
     */
    public function __construct(
        public array $criteria,
        public ?float $score,
        public ?SupplierRating $rating,
    ) {}
}
