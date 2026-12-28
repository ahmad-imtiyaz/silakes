<?php

namespace App\Simulation\Imports;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Bahan pemeriksaan satu impor: periode laporan dan daftar kode yang berlaku di workspace.
 */
final readonly class ImportCheckContext
{
    public CarbonImmutable $periodStart;

    public CarbonImmutable $periodEnd;

    /**
     * @param  array<string, array<string, string>>  $lookups  nama daftar => [KODE HURUF BESAR => nama]
     */
    public function __construct(CarbonInterface $periodStart, CarbonInterface $periodEnd, public array $lookups)
    {
        $this->periodStart = CarbonImmutable::instance($periodStart)->startOfDay();
        $this->periodEnd = CarbonImmutable::instance($periodEnd)->endOfDay();
    }

    public function has(string $lookup, string $code): bool
    {
        return isset($this->lookups[$lookup][mb_strtoupper(trim($code))]);
    }

    public function inPeriod(CarbonInterface $moment): bool
    {
        return $moment->betweenIncluded($this->periodStart, $this->periodEnd);
    }

    public function periodLabel(): string
    {
        return self::labelFor($this->periodStart, $this->periodEnd);
    }

    /**
     * "Januari 2027" untuk satu bulan penuh, selain itu "01 Jan 2027 – 15 Jan 2027".
     */
    public static function labelFor(CarbonInterface $start, CarbonInterface $end): string
    {
        $start = CarbonImmutable::instance($start)->startOfDay();
        $end = CarbonImmutable::instance($end)->startOfDay();

        if ($start->isSameDay($start->startOfMonth()) && $end->isSameDay($start->endOfMonth())) {
            return $start->translatedFormat('F Y');
        }

        return $start->translatedFormat('d M Y').' – '.$end->translatedFormat('d M Y');
    }
}
