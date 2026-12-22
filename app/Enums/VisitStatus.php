<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Status kunjungan.
 */
enum VisitStatus: string
{
    use HasOptions;

    case Registered = 'registered';
    case Waiting = 'waiting';
    case InService = 'in_service';
    case Done = 'done';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Registered => 'Terdaftar',
            self::Waiting => 'Menunggu',
            self::InService => 'Dilayani',
            self::Done => 'Selesai',
            self::Cancelled => 'Batal',
        };
    }

    /**
     * Warna chip: info | success | warning | danger | gray.
     */
    public function color(): string
    {
        return match ($this) {
            self::Registered => 'gray',
            self::Waiting => 'warning',
            self::InService => 'info',
            self::Done => 'success',
            self::Cancelled => 'danger',
        };
    }

    /**
     * Kunjungan yang masih berjalan (belum selesai dan tidak batal).
     *
     * @return list<string>
     */
    public static function activeValues(): array
    {
        return [self::Registered->value, self::Waiting->value, self::InService->value];
    }

    public function isActive(): bool
    {
        return in_array($this->value, self::activeValues(), true);
    }
}
