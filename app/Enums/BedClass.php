<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Kelas rawat inap.
 */
enum BedClass: string
{
    use HasOptions;

    case Vip = 'vip';
    case Class1 = 'class_1';
    case Class2 = 'class_2';
    case Class3 = 'class_3';

    public function label(): string
    {
        return match ($this) {
            self::Vip => 'VIP',
            self::Class1 => 'Kelas 1',
            self::Class2 => 'Kelas 2',
            self::Class3 => 'Kelas 3',
        };
    }
}
