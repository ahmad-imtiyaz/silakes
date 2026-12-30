<?php

namespace App\Simulation\Claims;

use App\Enums\SimAbility;
use App\Simulation\SimGate;

/**
 * Siapa yang boleh membuka menu Klaim Penjamin (rancangan 20 bagian F): Bagian Keuangan, Pemberi Persetujuan,
 * Pimpinan, dan dosen pengampu (baca).
 */
final class ClaimAccess
{
    public static function canOpen(): bool
    {
        return app(SimGate::class)->canView(SimAbility::ViewClaims);
    }

    public static function allows(SimAbility $ability): bool
    {
        return app(SimGate::class)->allows($ability);
    }
}
