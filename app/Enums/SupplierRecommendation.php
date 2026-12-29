<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Rekomendasi hasil evaluasi pemasok. Rekomendasi yang berbeda dari saran kategori wajib beralasan.
 */
enum SupplierRecommendation: string
{
    use HasOptions;

    case Continue = 'continue';
    case Coach = 'coach';
    case Replace = 'replace';

    public function label(): string
    {
        return match ($this) {
            self::Continue => 'Lanjutkan kerja sama',
            self::Coach => 'Pembinaan pemasok',
            self::Replace => 'Pertimbangkan pemasok lain',
        };
    }
}
