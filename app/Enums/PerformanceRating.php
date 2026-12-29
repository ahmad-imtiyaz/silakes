<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Predikat penilaian kinerja (rancangan 19 E, buatan sendiri): ≥ 90 Sangat baik, ≥ 76 Baik, ≥ 61 Cukup,
 * di bawahnya Kurang. Ambang bisa diubah lewat paket data (`hr_development.performance.ratings`).
 */
enum PerformanceRating: string
{
    use HasOptions;

    case VeryGood = 'very_good';
    case Good = 'good';
    case Fair = 'fair';
    case Poor = 'poor';

    public const DEFAULT_THRESHOLDS = ['very_good' => 90.0, 'good' => 76.0, 'fair' => 61.0];

    /**
     * @param  array<string, float>  $thresholds  nilai minimal per predikat (very_good, good, fair)
     */
    public static function fromScore(float $score, array $thresholds = self::DEFAULT_THRESHOLDS): self
    {
        $thresholds += self::DEFAULT_THRESHOLDS;

        return match (true) {
            $score >= $thresholds['very_good'] => self::VeryGood,
            $score >= $thresholds['good'] => self::Good,
            $score >= $thresholds['fair'] => self::Fair,
            default => self::Poor,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::VeryGood => 'Sangat baik',
            self::Good => 'Baik',
            self::Fair => 'Cukup',
            self::Poor => 'Kurang',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::VeryGood => 'success',
            self::Good => 'teal',
            self::Fair => 'warning',
            self::Poor => 'danger',
        };
    }
}
