<?php

namespace App\Actions\Simulation\Payroll;

use App\Enums\FacilityType;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimFacility;
use App\Models\Simulation\SimPayroll;
use App\Simulation\Ledger\AccountingPeriods;
use Carbon\CarbonImmutable;

/**
 * Aturan bersama penggajian: hanya di ruang rumah sakit, bulan gaji sejak saldo awal jurnal sampai bulan
 * berjalan, dan nomor DG-tahun-bulan (ditambah -2, -3 … bila daftar bulan itu pernah dibatalkan).
 */
final class PayrollPeriod
{
    public static function facilityId(): int
    {
        return (int) (SimFacility::query()->where('type', FacilityType::Hospital->value)->value('id')
            ?? throw new BusinessRuleException('Penggajian hanya tersedia di ruang praktik rumah sakit.'));
    }

    public static function parse(string $period): CarbonImmutable
    {
        if (preg_match('/^\d{4}-\d{2}$/', $period) !== 1) {
            throw new BusinessRuleException('Pilih bulan gaji.');
        }

        $month = CarbonImmutable::createFromFormat('!Y-m', $period)->startOfMonth();

        if ($month->gt(CarbonImmutable::now()->startOfMonth())) {
            throw new BusinessRuleException('Daftar gaji tidak bisa disusun untuk bulan yang belum berjalan.');
        }

        $opening = (new AccountingPeriods)->openingDate();
        if ($opening !== null && $month->lt($opening->startOfMonth())) {
            throw new BusinessRuleException("Daftar gaji hanya untuk bulan sejak saldo awal jurnal ({$opening->translatedFormat('F Y')}).");
        }

        return $month;
    }

    public static function number(CarbonImmutable $month): string
    {
        $base = 'DG-'.$month->format('Y-m');
        $number = $base;

        for ($i = 2; SimPayroll::query()->where('payroll_number', $number)->exists(); $i++) {
            $number = "{$base}-{$i}";
        }

        return $number;
    }

    /**
     * Tanggal beban gaji diakui: akhir bulan gaji, atau tanggal persetujuan bila disetujui sebelum bulan berakhir.
     */
    public static function expenseDate(SimPayroll $payroll): CarbonImmutable
    {
        $end = CarbonImmutable::instance($payroll->period)->endOfMonth()->startOfDay();
        $decided = $payroll->decided_at !== null ? CarbonImmutable::instance($payroll->decided_at)->startOfDay() : $end;

        return $decided->lt($end) ? $decided : $end;
    }
}
