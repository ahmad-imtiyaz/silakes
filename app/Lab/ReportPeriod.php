<?php

namespace App\Lab;

use App\Models\AcademicTerm;
use Carbon\CarbonImmutable;

/**
 * Periode laporan kegiatan dari parameter URL: bulan (Y-m) atau semester aktif.
 */
final class ReportPeriod
{
    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable, 2: string} awal, akhir, mode
     */
    public static function resolve(string $mode, string $month): array
    {
        if ($mode === 'semester' && ($term = AcademicTerm::query()->active()->first())) {
            return [CarbonImmutable::parse($term->starts_on), CarbonImmutable::parse($term->ends_on), 'semester'];
        }

        $start = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month) === 1
            ? CarbonImmutable::createFromFormat('Y-m-d', $month.'-01')->startOfMonth()
            : CarbonImmutable::now()->startOfMonth();

        return [$start, $start->endOfMonth(), 'bulan'];
    }
}
