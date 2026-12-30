<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Status audit mutu internal.
 */
enum AuditStatus: string
{
    use HasOptions;

    case Planned = 'planned';
    case InProgress = 'in_progress';
    case Reported = 'reported';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::Planned => 'Direncanakan',
            self::InProgress => 'Dilaksanakan',
            self::Reported => 'Dilaporkan',
            self::Closed => 'Ditutup',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Planned => 'gray',
            self::InProgress => 'info',
            self::Reported => 'warning',
            self::Closed => 'success',
        };
    }
}
