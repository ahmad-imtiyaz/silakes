<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Status tindak lanjut perbaikan: dikerjakan → menunggu verifikasi → ditutup efektif (tidak efektif kembali dikerjakan dengan tenggat baru).
 */
enum QualityActionStatus: string
{
    use HasOptions;

    case Open = 'open';
    case AwaitingVerification = 'awaiting_verification';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Dikerjakan',
            self::AwaitingVerification => 'Menunggu verifikasi',
            self::Closed => 'Ditutup efektif',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Open => 'info',
            self::AwaitingVerification => 'warning',
            self::Closed => 'success',
        };
    }
}
