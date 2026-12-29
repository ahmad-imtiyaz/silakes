<?php

namespace App\Simulation\Logistics;

use App\Enums\TemperatureExcursionStatus;
use App\Enums\TemperatureSource;
use App\Models\Simulation\SimItem;
use App\Models\Simulation\SimStockBatch;
use App\Models\Simulation\SimTemperatureExcursion;
use App\Models\Simulation\SimTemperaturePoint;
use App\Models\Simulation\SimTemperatureReading;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Angka halaman Pemantauan Suhu U-05C (Tahap 3, rancangan 18 bagian D): ringkasan per titik pantau, bacaan dalam
 * rentang waktu (untuk grafik & tabel), kartu suhu bulanan, dan bets terdampak dengan keadaan sekarang.
 * Hanya membaca; perubahan lewat action.
 */
final class TemperatureMonitor
{
    /** Mis. "11,2 °C". */
    public static function format(float|string|null $temperature): string
    {
        return $temperature === null ? '–' : number_format((float) $temperature, 1, ',', '.').' °C';
    }

    /** Mis. "3 jam 30 menit"; null = belum diketahui (penyimpangan masih berlangsung atau tanpa bacaan sesudahnya). */
    public static function duration(?int $minutes): string
    {
        if ($minutes === null) {
            return 'belum diketahui';
        }

        $hours = intdiv($minutes, 60);
        $rest = $minutes % 60;

        return trim(($hours > 0 ? "{$hours} jam " : '').($rest > 0 || $hours === 0 ? "{$rest} menit" : ''));
    }

    /**
     * Ringkasan semua titik pantau: bacaan terakhir, apakah di luar batas, dan jumlah penyimpangan yang belum selesai.
     *
     * @return Collection<int, array{point: SimTemperaturePoint, last: ?SimTemperatureReading, out_of_range: bool, open: int, waiting: int}>
     */
    public function points(): Collection
    {
        $points = SimTemperaturePoint::query()->with(['location', 'asset'])->orderBy('code')->get();
        $excursions = SimTemperatureExcursion::query()->whereIn('status', [TemperatureExcursionStatus::Open->value, TemperatureExcursionStatus::Handled->value])
            ->get(['sim_temperature_point_id', 'status'])->groupBy('sim_temperature_point_id');

        return $points->map(function (SimTemperaturePoint $point) use ($excursions): array {
            $last = SimTemperatureReading::query()->where('sim_temperature_point_id', $point->id)->orderByDesc('read_at')->orderByDesc('id')->first();
            $rows = $excursions->get($point->id, collect());

            return [
                'point' => $point,
                'last' => $last,
                'out_of_range' => $last !== null && $point->isOutOfRange((float) $last->temperature),
                'open' => $rows->where('status', TemperatureExcursionStatus::Open)->count(),
                'waiting' => $rows->where('status', TemperatureExcursionStatus::Handled)->count(),
            ];
        });
    }

    /**
     * Bacaan titik pada rentang waktu, urut waktu.
     *
     * @return Collection<int, SimTemperatureReading>
     */
    public function readings(SimTemperaturePoint $point, CarbonInterface $from, CarbonInterface $to): Collection
    {
        return SimTemperatureReading::query()->with('recorder:id,name')
            ->where('sim_temperature_point_id', $point->id)
            ->whereBetween('read_at', [$from, $to])
            ->orderBy('read_at')
            ->orderBy('id')
            ->get();
    }

    /**
     * Data grafik: satu baris per bacaan.
     *
     * @param  Collection<int, SimTemperatureReading>  $readings
     * @return list<array{at: CarbonImmutable, value: float, manual: bool, note: ?string}>
     */
    public static function chartPoints(Collection $readings): array
    {
        return $readings->map(fn (SimTemperatureReading $r) => [
            'at' => CarbonImmutable::instance($r->read_at),
            'value' => (float) $r->temperature,
            'manual' => $r->source === TemperatureSource::Manual,
            'note' => $r->note,
        ])->values()->all();
    }

    /**
     * Terendah, tertinggi, rata-rata, dan jumlah bacaan di luar batas.
     *
     * @param  Collection<int, SimTemperatureReading>  $readings
     * @return array{count: int, min: ?float, max: ?float, avg: ?float, out: int}
     */
    public static function stats(SimTemperaturePoint $point, Collection $readings): array
    {
        $values = $readings->map(fn (SimTemperatureReading $r) => (float) $r->temperature);

        return [
            'count' => $values->count(),
            'min' => $values->isEmpty() ? null : $values->min(),
            'max' => $values->isEmpty() ? null : $values->max(),
            'avg' => $values->isEmpty() ? null : round($values->avg(), 1),
            'out' => $values->filter(fn (float $v) => $point->isOutOfRange($v))->count(),
        ];
    }

    /**
     * Kartu suhu bulanan per titik: satu baris per hari (terendah, tertinggi, rata-rata, bacaan di luar batas,
     * catatan manual) sampai hari ini.
     *
     * @return list<array{date: CarbonImmutable, count: int, min: ?float, max: ?float, avg: ?float, out: int, manual: Collection<int, SimTemperatureReading>}>
     */
    public function monthCard(SimTemperaturePoint $point, CarbonInterface $month): array
    {
        $start = CarbonImmutable::instance($month)->startOfMonth();
        $end = $start->endOfMonth()->min(CarbonImmutable::now());
        $readings = $this->readings($point, $start, $end)->groupBy(fn (SimTemperatureReading $r) => $r->read_at->format('Y-m-d'));
        $days = [];

        for ($day = $start; $day->lessThanOrEqualTo($end); $day = $day->addDay()) {
            $rows = $readings->get($day->format('Y-m-d'), collect());
            $days[] = ['date' => $day, ...self::stats($point, $rows), 'manual' => $rows->where('source', TemperatureSource::Manual)->values()];
        }

        return $days;
    }

    /**
     * Bulan yang punya bacaan untuk titik ini (terbaru dulu, paling banyak 12).
     *
     * @return list<CarbonImmutable>
     */
    public function months(SimTemperaturePoint $point): array
    {
        $first = SimTemperatureReading::query()->where('sim_temperature_point_id', $point->id)->min('read_at');
        $start = $first === null ? CarbonImmutable::now()->startOfMonth() : CarbonImmutable::parse((string) $first)->startOfMonth();
        $months = [];

        for ($month = CarbonImmutable::now()->startOfMonth(); $month->greaterThanOrEqualTo($start) && count($months) < 12; $month = $month->subMonth()) {
            $months[] = $month;
        }

        return $months;
    }

    /**
     * Bets terdampak yang dibekukan saat terdeteksi, dilengkapi catatan stabilitas barang, saldo bets sekarang
     * di lokasi titik, dan keputusan petugas (bila sudah).
     *
     * @return list<array{batch_id: int, item_code: string, item_name: string, base_unit: string, batch_number: string, quantity: int, expires_on: ?string, stability_note: ?string, current: int, decision: ?array<string, mixed>}>
     */
    public static function affectedBatches(SimTemperatureExcursion $excursion): array
    {
        $affected = collect((array) $excursion->affected_batches);
        $batches = SimStockBatch::query()->whereIn('id', $affected->pluck('batch_id'))->get(['id', 'quantity'])->keyBy('id');
        $items = SimItem::withTrashed()->whereIn('id', $affected->pluck('item_id'))->get(['id', 'stability_note'])->keyBy('id');
        $decisions = collect((array) $excursion->batch_decisions)->keyBy('batch_id');

        return $affected->map(fn (array $row) => [
            ...$row,
            'stability_note' => $items->get($row['item_id'])?->stability_note,
            'current' => (int) ($batches->get($row['batch_id'])->quantity ?? 0),
            'decision' => $decisions->get($row['batch_id']),
        ])->values()->all();
    }
}
