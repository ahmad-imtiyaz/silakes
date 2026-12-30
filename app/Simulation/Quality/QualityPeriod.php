<?php

namespace App\Simulation\Quality;

use App\Enums\QualityPeriodType;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Periode pengukuran indikator mutu: satu bulan kalender (bulanan) atau setengah tahun (semesteran:
 * Januari–Juni, Juli–Desember). Periode dikenali dari tanggal awalnya.
 */
final readonly class QualityPeriod
{
    private const MONTHS = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

    public function __construct(
        public QualityPeriodType $type,
        public CarbonImmutable $start,
        public CarbonImmutable $end,
    ) {}

    /** Periode yang memuat tanggal itu. */
    public static function containing(QualityPeriodType $type, CarbonInterface $date): self
    {
        $date = CarbonImmutable::instance($date)->startOfDay();

        if ($type === QualityPeriodType::Semester) {
            $start = $date->setDate($date->year, $date->month <= 6 ? 1 : 7, 1);

            return new self($type, $start, $start->addMonthsNoOverflow(5)->endOfMonth()->startOfDay());
        }

        $start = $date->startOfMonth();

        return new self($type, $start, $start->endOfMonth()->startOfDay());
    }

    /** Periode dari tanggal awal yang dikirim formulir (dirapikan ke awal periode). */
    public static function fromStart(QualityPeriodType $type, CarbonInterface|string $start): self
    {
        return self::containing($type, CarbonImmutable::parse($start));
    }

    /** Periode sebelumnya (n = 1 berarti satu periode sebelum ini). */
    public function previous(int $n = 1): self
    {
        $months = $this->type === QualityPeriodType::Semester ? 6 * $n : $n;

        return self::containing($this->type, $this->start->subMonthsNoOverflow($months));
    }

    /**
     * Periode terakhir sebanyak n, dari yang terlama sampai periode ini.
     *
     * @return list<self>
     */
    public function trail(int $count): array
    {
        $periods = [];
        for ($i = $count - 1; $i >= 0; $i--) {
            $periods[] = $this->previous($i);
        }

        return $periods;
    }

    /** Periode sudah selesai (hari terakhirnya sebelum hari ini): syarat validasi. */
    public function isFinished(?CarbonInterface $today = null): bool
    {
        return $this->end->lt(CarbonImmutable::instance($today ?? now())->startOfDay());
    }

    public function isFuture(?CarbonInterface $today = null): bool
    {
        return $this->start->gt(CarbonImmutable::instance($today ?? now())->startOfDay());
    }

    public function label(): string
    {
        if ($this->type === QualityPeriodType::Semester) {
            return ($this->start->month === 1 ? 'Semester I' : 'Semester II').' '.$this->start->year;
        }

        return self::MONTHS[$this->start->month].' '.$this->start->year;
    }

    public function shortLabel(): string
    {
        if ($this->type === QualityPeriodType::Semester) {
            return ($this->start->month === 1 ? 'Smt I' : 'Smt II').' '.$this->start->format('y');
        }

        return mb_substr(self::MONTHS[$this->start->month], 0, 3).' '.$this->start->format('y');
    }

    public function key(): string
    {
        return $this->start->toDateString();
    }
}
