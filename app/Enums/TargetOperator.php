<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Operator target indikator mutu: minimal (≥) atau maksimal/batas atas (≤).
 */
enum TargetOperator: string
{
    use HasOptions;

    case AtLeast = 'gte';
    case AtMost = 'lte';

    public function label(): string
    {
        return match ($this) {
            self::AtLeast => '≥ (minimal)',
            self::AtMost => '≤ (maksimal)',
        };
    }

    public function symbol(): string
    {
        return match ($this) {
            self::AtLeast => '≥',
            self::AtMost => '≤',
        };
    }

    public static function fromSymbol(string $text): ?self
    {
        return match (trim($text)) {
            '≥', '>=', '=>' => self::AtLeast,
            '≤', '<=', '=<' => self::AtMost,
            default => null,
        };
    }

    public function meets(float $result, float $target): bool
    {
        return match ($this) {
            self::AtLeast => $result >= $target,
            self::AtMost => $result <= $target,
        };
    }
}
