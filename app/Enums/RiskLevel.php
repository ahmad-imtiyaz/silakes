<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Tingkat risiko register risiko: kemungkinan 1–5 × dampak 1–5 (rancangan 21 tafsiran 9).
 * Skor 1–4 Rendah, 5–9 Sedang, 10–14 Tinggi, 15–25 Sangat tinggi.
 */
enum RiskLevel: string
{
    use HasOptions;

    case Low = 'low';
    case Medium = 'medium';
    case High = 'high';
    case VeryHigh = 'very_high';

    public const LIKELIHOODS = [1 => 'Hampir tidak mungkin', 2 => 'Jarang', 3 => 'Mungkin', 4 => 'Sering', 5 => 'Hampir pasti'];

    public const IMPACTS = [1 => 'Sangat ringan', 2 => 'Ringan', 3 => 'Sedang', 4 => 'Berat', 5 => 'Sangat berat'];

    public static function fromScore(int $score): self
    {
        return match (true) {
            $score >= 15 => self::VeryHigh,
            $score >= 10 => self::High,
            $score >= 5 => self::Medium,
            default => self::Low,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Low => 'Rendah',
            self::Medium => 'Sedang',
            self::High => 'Tinggi',
            self::VeryHigh => 'Sangat tinggi',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Low => 'success',
            self::Medium => 'sky',
            self::High => 'warning',
            self::VeryHigh => 'danger',
        };
    }

    public function cellClass(): string
    {
        return match ($this) {
            self::Low => 'bg-success-bg text-success-text',
            self::Medium => 'bg-sky-bg text-sky',
            self::High => 'bg-warning-bg text-warning-text',
            self::VeryHigh => 'bg-danger-bg text-danger-text',
        };
    }
}
