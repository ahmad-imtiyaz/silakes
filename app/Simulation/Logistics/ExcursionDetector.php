<?php

namespace App\Simulation\Logistics;

use App\Enums\ExcursionDirection;
use App\Enums\TemperatureExcursionStatus;
use App\Models\Simulation\SimStockBatch;
use App\Models\Simulation\SimTemperatureExcursion;
use App\Models\Simulation\SimTemperaturePoint;
use App\Models\Simulation\SimTemperatureReading;
use App\Models\SimWorkspace;
use App\Simulation\SimNumberGenerator;
use Carbon\CarbonInterface;

/**
 * Mencari penyimpangan suhu di satu titik pantau (rancangan 18 bagian D): rangkaian bacaan berurutan
 * (sensor dan manual) di luar batas. Mulai = bacaan pertama di luar batas; selesai = bacaan pertama
 * yang kembali normal (bila belum ada: masih berlangsung, lama belum diketahui).
 *
 * Penyimpangan yang sudah tercatat tidak dibuat dua kali: rangkaian yang bertumpang-tindih dengannya
 * hanya memperbarui waktu selesai, suhu puncak, dan lama selama penyimpangan itu masih berlangsung.
 * Bets terdampak dibekukan saat penyimpangan pertama kali terdeteksi.
 */
class ExcursionDetector
{
    public function __construct(private SimNumberGenerator $numbers) {}

    /**
     * @return list<SimTemperatureExcursion> penyimpangan yang baru terdeteksi
     */
    public function detect(SimWorkspace $workspace, SimTemperaturePoint $point): array
    {
        $existing = SimTemperatureExcursion::query()->where('sim_temperature_point_id', $point->id)->get();
        $created = [];

        foreach ($this->runs($point) as $run) {
            $match = $existing->first(fn (SimTemperatureExcursion $excursion) => $excursion->started_at->lessThanOrEqualTo($run['end'] ?? $run['start']->addYears(10))
                && ($excursion->ended_at === null || $excursion->ended_at->greaterThanOrEqualTo($run['start'])));

            if ($match !== null) {
                if ($match->ended_at === null && $match->status === TemperatureExcursionStatus::Open) {
                    $match->update($this->figures($run));
                }

                continue;
            }

            $excursion = SimTemperatureExcursion::query()->create([
                ...$this->figures($run),
                'sim_facility_id' => $point->sim_facility_id,
                'excursion_number' => $this->numbers->logisticsNumber($workspace, 'PSU'),
                'sim_temperature_point_id' => $point->id,
                'direction' => $run['direction'],
                'started_at' => $run['start'],
                'affected_batches' => $this->affectedBatches($point),
                'detected_at' => now(),
                'status' => TemperatureExcursionStatus::Open,
            ]);
            $existing->push($excursion);
            $created[] = $excursion;
        }

        return $created;
    }

    /**
     * Bets terdampak: bets bersaldo di lokasi titik yang kondisi simpan barangnya sama dengan titik itu.
     *
     * @return list<array{batch_id: int, item_id: int, item_code: string, item_name: string, base_unit: string, batch_number: string, quantity: int, expires_on: ?string}>
     */
    public function affectedBatches(SimTemperaturePoint $point): array
    {
        return SimStockBatch::query()->with('item')
            ->where('sim_stock_location_id', $point->sim_stock_location_id)
            ->where('quantity', '>', 0)
            ->whereHas('item', fn ($q) => $q->where('storage_condition', $point->storage_condition->value))
            ->orderBy('sim_item_id')
            ->orderBy('id')
            ->get()
            ->map(fn (SimStockBatch $batch) => [
                'batch_id' => $batch->id,
                'item_id' => $batch->sim_item_id,
                'item_code' => $batch->item->code,
                'item_name' => $batch->item->name,
                'base_unit' => $batch->item->base_unit,
                'batch_number' => $batch->batch_number,
                'quantity' => $batch->quantity,
                'expires_on' => $batch->expires_on?->toDateString(),
            ])
            ->values()
            ->all();
    }

    /**
     * @return list<array{start: CarbonInterface, end: ?CarbonInterface, direction: ExcursionDirection, peak: float, count: int}>
     */
    private function runs(SimTemperaturePoint $point): array
    {
        $readings = SimTemperatureReading::query()
            ->where('sim_temperature_point_id', $point->id)
            ->orderBy('read_at')
            ->orderBy('id')
            ->get(['read_at', 'temperature']);

        $runs = [];
        $run = null;

        foreach ($readings as $reading) {
            $temperature = (float) $reading->temperature;

            if ($point->isOutOfRange($temperature)) {
                $direction = $temperature > (float) $point->max_temp ? ExcursionDirection::High : ExcursionDirection::Low;
                $run ??= ['start' => $reading->read_at, 'end' => null, 'direction' => $direction, 'peak' => $temperature, 'count' => 0];
                $run['count']++;
                $run['peak'] = $run['direction'] === ExcursionDirection::High ? max($run['peak'], $temperature) : min($run['peak'], $temperature);

                continue;
            }

            if ($run !== null) {
                $run['end'] = $reading->read_at;
                $runs[] = $run;
                $run = null;
            }
        }

        if ($run !== null) {
            $runs[] = $run;
        }

        return $runs;
    }

    /**
     * @param  array{start: CarbonInterface, end: ?CarbonInterface, direction: ExcursionDirection, peak: float, count: int}  $run
     * @return array<string, mixed>
     */
    private function figures(array $run): array
    {
        return [
            'ended_at' => $run['end'],
            'peak_temp' => $run['peak'],
            'reading_count' => $run['count'],
            'duration_minutes' => $run['end'] === null ? null : (int) round($run['start']->diffInMinutes($run['end'])),
        ];
    }
}
