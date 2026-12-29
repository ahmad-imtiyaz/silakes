<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Kategori nilai evaluasi pemasok. Batas bawaan (tafsiran rancangan 18): Baik ≥ 85, Cukup ≥ 70,
 * Kurang di bawahnya. Batas bisa diganti lewat paket data (`supplier_evaluation.thresholds`).
 */
enum SupplierRating: string
{
    use HasOptions;

    case Good = 'good';
    case Fair = 'fair';
    case Poor = 'poor';

    public static function fromScore(float $score, float $good = 85, float $fair = 70): self
    {
        return match (true) {
            $score >= $good => self::Good,
            $score >= $fair => self::Fair,
            default => self::Poor,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Good => 'Baik',
            self::Fair => 'Cukup',
            self::Poor => 'Kurang',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Good => 'success',
            self::Fair => 'warning',
            self::Poor => 'danger',
        };
    }

    /** Rekomendasi yang disarankan untuk kategori ini. */
    public function suggestedRecommendation(): SupplierRecommendation
    {
        return match ($this) {
            self::Good => SupplierRecommendation::Continue,
            self::Fair => SupplierRecommendation::Coach,
            self::Poor => SupplierRecommendation::Replace,
        };
    }
}
