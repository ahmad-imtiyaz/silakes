<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Jenis laporan U-03.
 */
enum ReportType: string
{
    use HasOptions;

    case Visits = 'visits';
    case WaitTime = 'wait_time';
    case BedIndicators = 'bed_indicators';
    case TopDiagnoses = 'top_diagnoses';
    case Revenue = 'revenue';
    case RecordCompleteness = 'record_completeness';

    public function label(): string
    {
        return match ($this) {
            self::Visits => 'Kunjungan',
            self::WaitTime => 'Waktu tunggu',
            self::BedIndicators => 'Indikator tempat tidur (BOR/LOS/BTO/TOI)',
            self::TopDiagnoses => '10 besar diagnosis',
            self::Revenue => 'Pendapatan',
            self::RecordCompleteness => 'Kelengkapan RME',
        };
    }
}
