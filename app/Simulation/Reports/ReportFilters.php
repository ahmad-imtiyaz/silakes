<?php

namespace App\Simulation\Reports;

use App\Models\Simulation\SimPayer;
use App\Models\Simulation\SimServiceUnit;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Saringan yang sama untuk dasbor, rekap, laporan, dan ekspor U-03.
 *
 * Periode dihitung per tanggal (inklusif, zona waktu aplikasi). Unit dan penjamin opsional.
 */
final readonly class ReportFilters
{
    public CarbonImmutable $from;

    public CarbonImmutable $to;

    public function __construct(CarbonInterface $from, CarbonInterface $to, public ?int $unitId = null, public ?int $payerId = null)
    {
        $from = CarbonImmutable::instance($from)->startOfDay();
        $to = CarbonImmutable::instance($to)->startOfDay();

        // Tanggal terbalik ditukar, bukan ditolak, agar saringan selalu bisa dihitung.
        [$this->from, $this->to] = $from->greaterThan($to) ? [$to, $from] : [$from, $to];
    }

    /** N hari terakhir sampai hari ini. */
    public static function lastDays(int $days, ?int $unitId = null, ?int $payerId = null): self
    {
        $today = CarbonImmutable::today();

        return new self($today->subDays(max(1, $days) - 1), $today, $unitId, $payerId);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            CarbonImmutable::parse((string) ($data['from'] ?? 'today')),
            CarbonImmutable::parse((string) ($data['to'] ?? 'today')),
            isset($data['unit']) && $data['unit'] !== '' ? (int) $data['unit'] : null,
            isset($data['payer']) && $data['payer'] !== '' ? (int) $data['payer'] : null,
        );
    }

    /**
     * @return array{from: string, to: string, unit: ?int, payer: ?int}
     */
    public function toArray(): array
    {
        return [
            'from' => $this->from->toDateString(),
            'to' => $this->to->toDateString(),
            'unit' => $this->unitId,
            'payer' => $this->payerId,
        ];
    }

    public function start(): CarbonImmutable
    {
        return $this->from->startOfDay();
    }

    public function end(): CarbonImmutable
    {
        return $this->to->endOfDay();
    }

    /** Jumlah hari dalam periode (inklusif). */
    public function days(): int
    {
        return (int) $this->from->diffInDays($this->to) + 1;
    }

    public function periodLabel(): string
    {
        return $this->from->translatedFormat('d M Y').' – '.$this->to->translatedFormat('d M Y');
    }

    /**
     * Keterangan saringan untuk judul, cetak, dan ekspor (dibaca di dalam workspace aktif).
     *
     * @return array{period: string, unit: string, payer: string}
     */
    public function labels(): array
    {
        return [
            'period' => $this->periodLabel(),
            'unit' => $this->unitId !== null ? (string) (SimServiceUnit::query()->whereKey($this->unitId)->value('name') ?? 'Unit tidak ditemukan') : 'Semua unit',
            'payer' => $this->payerId !== null ? (string) (SimPayer::query()->whereKey($this->payerId)->value('name') ?? 'Penjamin tidak ditemukan') : 'Semua penjamin',
        ];
    }

    /**
     * Tanggal-tanggal dalam periode, untuk grafik tren (hari tanpa data tetap muncul bernilai 0).
     *
     * @return list<string>
     */
    public function dates(): array
    {
        $dates = [];
        for ($day = $this->from; $day->lessThanOrEqualTo($this->to); $day = $day->addDay()) {
            $dates[] = $day->toDateString();
        }

        return $dates;
    }
}
