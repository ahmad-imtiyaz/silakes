<?php

namespace App\Actions\Simulation\Ledger;

use App\Enums\AccountingPeriodStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimAccountingPeriod;
use App\Simulation\Ledger\AccountingPeriods;
use Carbon\CarbonImmutable;

/**
 * Aturan penetapan laporan keuangan bulanan: bulan sejak saldo awal yang sudah berakhir, ditutup berurutan
 * (bulan sebelumnya harus sudah ditutup).
 */
final class StatementPeriod
{
    public static function assertCanClose(string $period): CarbonImmutable
    {
        if (preg_match('/^\d{4}-\d{2}$/', $period) !== 1) {
            throw new BusinessRuleException('Pilih bulan laporan.');
        }

        $periods = new AccountingPeriods;
        $opening = $periods->openingDate() ?? throw new BusinessRuleException('Paket data ruang ini belum memuat saldo awal jurnal.');
        $month = CarbonImmutable::createFromFormat('!Y-m', $period)->startOfMonth();

        if ($month->lt($opening->startOfMonth())) {
            throw new BusinessRuleException("Laporan keuangan dimulai dari bulan saldo awal ({$opening->translatedFormat('F Y')}).");
        }

        if ($month->gte(CarbonImmutable::now()->startOfMonth())) {
            throw new BusinessRuleException('Laporan bulan berjalan masih sementara; penetapan dilakukan setelah bulan berakhir.');
        }

        $closed = SimAccountingPeriod::query()->where('status', AccountingPeriodStatus::Closed->value)->pluck('period')->all();
        for ($previous = $opening->startOfMonth(); $previous->lt($month); $previous = $previous->addMonthNoOverflow()) {
            if (! in_array($previous->format('Y-m'), $closed, true)) {
                throw new BusinessRuleException("Tutup buku berurutan: laporan {$previous->translatedFormat('F Y')} harus ditetapkan lebih dulu.");
            }
        }

        return $month;
    }

    public static function number(CarbonImmutable $month): string
    {
        return 'LKB-'.$month->format('Y-m');
    }
}
