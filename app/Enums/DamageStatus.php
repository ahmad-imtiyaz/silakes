<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Status laporan kerusakan: dilaporkan → sedang ditangani → selesai (atau tidak ditindaklanjuti).
 */
enum DamageStatus: string
{
    use HasOptions;

    case Reported = 'reported';
    case InProgress = 'in_progress';
    case Resolved = 'resolved';
    case Dismissed = 'dismissed';

    public function label(): string
    {
        return match ($this) {
            self::Reported => 'Dilaporkan',
            self::InProgress => 'Sedang ditangani',
            self::Resolved => 'Selesai',
            self::Dismissed => 'Tidak ditindaklanjuti',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Reported => 'warning',
            self::InProgress => 'info',
            self::Resolved => 'success',
            self::Dismissed => 'gray',
        };
    }

    /**
     * Laporan yang masih perlu ditangani.
     *
     * @return list<self>
     */
    public static function open(): array
    {
        return [self::Reported, self::InProgress];
    }

    public function isOpen(): bool
    {
        return in_array($this, self::open(), true);
    }
}
