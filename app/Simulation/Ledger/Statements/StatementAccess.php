<?php

namespace App\Simulation\Ledger\Statements;

use App\Enums\SimAbility;
use App\Simulation\SimGate;

/**
 * Siapa yang boleh membuka menu Laporan Keuangan (rancangan 20 bagian D): Bagian Keuangan, Pemberi Persetujuan,
 * Pimpinan, dan dosen pengampu (baca).
 */
final class StatementAccess
{
    public static function canOpen(): bool
    {
        return app(SimGate::class)->canView(SimAbility::ViewFinancialStatements);
    }

    public static function allows(SimAbility $ability): bool
    {
        return app(SimGate::class)->allows($ability);
    }
}
