<?php

namespace App\Enums\Concerns;

/**
 * Bantuan untuk enum string: daftar pilihan (untuk <select>) dan daftar nilai (untuk validasi).
 */
trait HasOptions
{
    /**
     * @return array<string, string> nilai => label
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(fn (self $case) => $case->value, self::cases());
    }
}
