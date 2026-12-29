<?php

namespace App\Simulation\Logistics;

use App\Models\SimWorkspace;

/**
 * Aturan evaluasi pemasok dari paket data (payload `supplier_evaluation`): bobot kriteria E-1–E-4,
 * batas kategori, dan panjang periode bawaan. Paket tanpa data ini memakai nilai bawaan rancangan 18.
 */
final readonly class SupplierEvaluationSettings
{
    public const DEFAULT_WEIGHTS = ['E-1' => 30, 'E-2' => 25, 'E-3' => 30, 'E-4' => 15];

    /**
     * @param  array<string, int>  $weights  kode kriteria => bobot
     */
    public function __construct(
        public array $weights = self::DEFAULT_WEIGHTS,
        public float $goodThreshold = 85,
        public float $fairThreshold = 70,
        public int $defaultPeriodDays = 90,
    ) {}

    public static function for(SimWorkspace $workspace): self
    {
        $settings = (array) ($workspace->datasetPayload()['supplier_evaluation'] ?? []);
        $weights = self::DEFAULT_WEIGHTS;

        foreach ((array) ($settings['weights'] ?? []) as $key => $weight) {
            if (array_key_exists((string) $key, $weights) && (int) $weight >= 0) {
                $weights[(string) $key] = (int) $weight;
            }
        }

        $thresholds = (array) ($settings['thresholds'] ?? []);

        return new self(
            weights: $weights,
            goodThreshold: (float) ($thresholds['good'] ?? 85),
            fairThreshold: (float) ($thresholds['fair'] ?? 70),
            defaultPeriodDays: max(7, (int) ($settings['period_days'] ?? 90)),
        );
    }
}
