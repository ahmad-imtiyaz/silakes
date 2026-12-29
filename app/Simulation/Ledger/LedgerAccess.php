<?php

namespace App\Simulation\Ledger;

use App\Enums\SimAbility;
use App\Simulation\SimGate;

/**
 * Siapa yang boleh membuka menu Jurnal & Buku Besar (rancangan 20): Bagian Keuangan, Pemberi Persetujuan,
 * dan dosen pengampu (baca).
 */
final class LedgerAccess
{
    public static function canOpen(): bool
    {
        return app(SimGate::class)->canView(SimAbility::ViewLedger);
    }

    public static function allows(SimAbility $ability): bool
    {
        return app(SimGate::class)->allows($ability);
    }
}
