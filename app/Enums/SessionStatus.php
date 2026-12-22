<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Status sesi praktikum (Bab 6.2).
 */
enum SessionStatus: string
{
    use HasOptions;

    case Planned = 'planned';
    case Ready = 'ready';
    case Running = 'running';
    case Closed = 'closed';
    case Evaluated = 'evaluated';

    public function label(): string
    {
        return match ($this) {
            self::Planned => 'Direncanakan',
            self::Ready => 'Siap',
            self::Running => 'Berjalan',
            self::Closed => 'Ditutup',
            self::Evaluated => 'Dinilai',
        };
    }

    /**
     * Warna chip: info | success | warning | danger | gray.
     */
    public function color(): string
    {
        return match ($this) {
            self::Planned => 'gray',
            self::Ready => 'info',
            self::Running => 'warning',
            self::Closed => 'success',
            self::Evaluated => 'success',
        };
    }
}
