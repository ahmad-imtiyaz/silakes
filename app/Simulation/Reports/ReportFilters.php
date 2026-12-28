<?php

namespace App\Simulation\Reports;

use App\Enums\ImportStatus;
use App\Models\Simulation\SimImport;
use App\Models\Simulation\SimPayer;
use App\Models\Simulation\SimProgramIndicator;
use App\Models\Simulation\SimRegion;
use App\Models\Simulation\SimServiceUnit;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Saringan yang sama untuk dasbor, rekap, laporan, dan ekspor U-03.
 *
 * Periode dihitung per tanggal (inklusif, zona waktu aplikasi). Unit dan penjamin opsional.
 * Sumber data: kosong = transaksi aplikasi (U-01, U-02, U-05B); berisi = impor U-03 yang sudah final
 * (docs/erd/09-u03-impor-validasi.md, pilihan A).
 *
 * Laporan cakupan program U-06 (ruang Puskesmas) memakai indikator dan desa (opsional), periode satu bulan
 * (docs/erd/14-u06-puskesmas.md, aliran U-06 → U-03: kode fasilitas, program, wilayah, periode).
 */
final readonly class ReportFilters
{
    public CarbonImmutable $from;

    public CarbonImmutable $to;

    public const SOURCE_APP = 'Transaksi aplikasi (pendaftaran, rekam medis, kasir)';

    public function __construct(CarbonInterface $from, CarbonInterface $to, public ?int $unitId = null, public ?int $payerId = null, public ?int $importId = null, public ?int $indicatorId = null, public ?int $regionId = null)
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
            isset($data['source']) && $data['source'] !== '' ? (int) $data['source'] : null,
            isset($data['indicator']) && $data['indicator'] !== '' ? (int) $data['indicator'] : null,
            isset($data['region']) && $data['region'] !== '' ? (int) $data['region'] : null,
        );
    }

    /**
     * @return array{from: string, to: string, unit: ?int, payer: ?int, source: ?int, indicator: ?int, region: ?int}
     */
    public function toArray(): array
    {
        return [
            'from' => $this->from->toDateString(),
            'to' => $this->to->toDateString(),
            'unit' => $this->unitId,
            'payer' => $this->payerId,
            'source' => $this->importId,
            'indicator' => $this->indicatorId,
            'region' => $this->regionId,
        ];
    }

    /**
     * Saringan cakupan program U-06 untuk satu bulan (tanggal 1 sampai akhir bulan).
     */
    public static function programMonth(CarbonInterface $month, int $indicatorId, ?int $regionId = null): self
    {
        $start = CarbonImmutable::instance($month)->startOfMonth();

        return new self($start, $start->endOfMonth(), null, null, null, $indicatorId, $regionId);
    }

    /** Apakah angka dihitung dari data impor (bukan transaksi aplikasi). */
    public function fromImport(): bool
    {
        return $this->importId !== null;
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
     * @return array{period: string, unit: string, payer: string, source: string, program: string, region: string}
     */
    public function labels(): array
    {
        return [
            'period' => $this->periodLabel(),
            'unit' => $this->unitId !== null ? (string) (SimServiceUnit::query()->whereKey($this->unitId)->value('name') ?? 'Unit tidak ditemukan') : 'Semua unit',
            'payer' => $this->payerId !== null ? (string) (SimPayer::query()->whereKey($this->payerId)->value('name') ?? 'Penjamin tidak ditemukan') : 'Semua penjamin',
            'source' => $this->sourceLabel(),
            'program' => $this->indicatorId !== null ? $this->indicatorLabel() : '–',
            'region' => $this->regionId !== null ? (string) (SimRegion::query()->whereKey($this->regionId)->value('name') ?? 'Desa tidak ditemukan') : 'Semua desa wilayah program',
        ];
    }

    /** Keterangan program & indikator, mis. "PRG-01 Pemantauan Pertumbuhan Balita · IND-01 Cakupan balita ditimbang (D/S)". */
    private function indicatorLabel(): string
    {
        $indicator = SimProgramIndicator::query()->with('program')->find($this->indicatorId);

        return $indicator === null
            ? 'Indikator tidak ditemukan'
            : "{$indicator->program->code} {$indicator->program->name} · {$indicator->code} {$indicator->name}";
    }

    /** Keterangan sumber data, mis. "Impor IMP-0001 · register.xlsx · November 2026 (baris Diterima & Dikoreksi)". */
    public function sourceLabel(): string
    {
        if ($this->importId === null) {
            return self::SOURCE_APP;
        }

        $import = SimImport::query()->where('status', ImportStatus::Final->value)->find($this->importId);

        return $import === null
            ? 'Impor tidak ditemukan atau belum final'
            : "Impor {$import->import_number} · {$import->original_filename} · {$import->periodLabel()} (baris Diterima & Dikoreksi)";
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
