<?php

namespace App\Simulation\Payroll;

use App\Enums\SimAbility;
use App\Simulation\SimGate;

/**
 * Siapa yang boleh membuka menu Penggajian (rancangan 20 bagian E): Bagian Keuangan, Pemberi Persetujuan, dan
 * dosen pengampu (baca).
 */
final class PayrollAccess
{
    public static function canOpen(): bool
    {
        return app(SimGate::class)->canView(SimAbility::ViewPayroll);
    }

    public static function allows(SimAbility $ability): bool
    {
        return app(SimGate::class)->allows($ability);
    }
}
