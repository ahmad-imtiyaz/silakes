<?php

namespace App\Actions\Simulation\Logistics;

use App\Enums\SimAbility;
use App\Enums\TemperatureSource;
use App\Models\Simulation\SimTemperatureExcursion;
use App\Models\Simulation\SimTemperaturePoint;
use App\Models\Simulation\SimTemperatureReading;
use App\Simulation\Logistics\ExcursionDetector;
use App\Simulation\Logistics\TemperatureSensor;
use App\Simulation\SimContext;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Petugas Gudang Farmasi menekan **Ambil data sensor** (rancangan 18 bagian D): bacaan sensor tiruan diisi dari
 * bacaan sensor terakhir sampai jam sekarang, paling jauh 7 hari ke belakang, tanpa menggandakan bacaan.
 * Sesudahnya penyimpangan dicari ulang.
 */
class FetchSensorReadings
{
    public const MAX_DAYS = 7;

    public function __construct(private SimContext $sim, private TemperatureSensor $sensor, private ExcursionDetector $detector) {}

    /**
     * @return array{readings: int, excursions: list<SimTemperatureExcursion>}
     */
    public function handle(?SimTemperaturePoint $point = null): array
    {
        $this->sim->authorize(SimAbility::MonitorTemperature);

        if ($point !== null) {
            $this->sim->assertInWorkspace($point);
        }

        $points = $point !== null
            ? collect([$point])
            : SimTemperaturePoint::query()->where('is_active', true)->orderBy('code')->get();

        return DB::transaction(function () use ($points): array {
            $now = CarbonImmutable::now();
            $count = 0;
            $excursions = [];

            foreach ($points as $point) {
                $point = SimTemperaturePoint::query()->lockForUpdate()->findOrFail($point->id);
                $last = SimTemperatureReading::query()
                    ->where('sim_temperature_point_id', $point->id)
                    ->where('source', TemperatureSource::Sensor->value)
                    ->max('read_at');
                $limit = $now->subDays(self::MAX_DAYS);
                $after = $last === null ? $limit : CarbonImmutable::parse($last)->max($limit);

                $rows = [];
                foreach ($this->sensor->readings($point, $after, $now) as $reading) {
                    $rows[] = [
                        'sim_workspace_id' => $point->sim_workspace_id,
                        'sim_temperature_point_id' => $point->id,
                        'read_at' => $reading['read_at']->format('Y-m-d H:i:s'),
                        'temperature' => $reading['temperature'],
                        'source' => TemperatureSource::Sensor->value,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                foreach (array_chunk($rows, 200) as $chunk) {
                    SimTemperatureReading::query()->insertOrIgnore($chunk);
                }

                $count += count($rows);
                array_push($excursions, ...$this->detector->detect($this->sim->workspace(), $point));
            }

            $this->sim->activity->log('temperature_sensor_fetched', 'Mengambil data sensor suhu ('.$points->pluck('code')->implode(', ').')', $points->count() === 1 ? $points->first() : null, [
                'readings' => $count,
                'excursions' => array_map(fn (SimTemperatureExcursion $e) => $e->excursion_number, $excursions),
            ]);

            return ['readings' => $count, 'excursions' => $excursions];
        });
    }
}
