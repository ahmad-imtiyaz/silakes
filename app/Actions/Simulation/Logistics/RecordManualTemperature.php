<?php

namespace App\Actions\Simulation\Logistics;

use App\Enums\SimAbility;
use App\Enums\TemperatureSource;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimTemperatureExcursion;
use App\Models\Simulation\SimTemperaturePoint;
use App\Models\Simulation\SimTemperatureReading;
use App\Simulation\Logistics\ExcursionDetector;
use App\Simulation\SimContext;
use Carbon\CarbonImmutable;
use Carbon\Exceptions\InvalidFormatException;
use Illuminate\Support\Facades\DB;

/**
 * Petugas Gudang Farmasi mencatat suhu secara manual (pemeriksaan pagi/sore atau saat sensor dianggap mati):
 * jam, suhu satu desimal, catatan. Bacaan di luar batas langsung memeriksa penyimpangan.
 */
class RecordManualTemperature
{
    public function __construct(private SimContext $sim, private ExcursionDetector $detector) {}

    /**
     * @return array{reading: SimTemperatureReading, excursions: list<SimTemperatureExcursion>}
     */
    public function handle(SimTemperaturePoint $point, string $readAt, float|int|string $temperature, ?string $note = null): array
    {
        $this->sim->authorize(SimAbility::MonitorTemperature);
        $this->sim->assertInWorkspace($point);

        try {
            $at = CarbonImmutable::parse($readAt)->second(0);
        } catch (InvalidFormatException) {
            throw new BusinessRuleException('Jam pembacaan tidak dikenali.');
        }

        if ($at->greaterThan(CarbonImmutable::now())) {
            throw new BusinessRuleException('Jam pembacaan tidak boleh di masa depan.');
        }

        if ($at->lessThan(CarbonImmutable::now()->subDays(FetchSensorReadings::MAX_DAYS))) {
            throw new BusinessRuleException('Catatan manual hanya untuk 7 hari terakhir.');
        }

        if (! is_numeric(str_replace(',', '.', (string) $temperature))) {
            throw new BusinessRuleException('Isi suhu dengan angka, mis. 4,5.');
        }

        $value = round((float) str_replace(',', '.', (string) $temperature), 1);

        if ($value < -30 || $value > 60) {
            throw new BusinessRuleException('Suhu harus antara −30 dan 60 °C.');
        }

        $note = LogisticsRules::text($note);

        if ($note !== null && mb_strlen($note) > 255) {
            throw new BusinessRuleException('Catatan paling panjang 255 karakter.');
        }

        return DB::transaction(function () use ($point, $at, $value, $note): array {
            $duplicate = SimTemperatureReading::query()
                ->where('sim_temperature_point_id', $point->id)
                ->where('source', TemperatureSource::Manual->value)
                ->where('read_at', $at->format('Y-m-d H:i:s'))
                ->exists();

            if ($duplicate) {
                throw new BusinessRuleException("Sudah ada catatan manual {$point->name} pada {$at->translatedFormat('d M Y H:i')}.");
            }

            $reading = SimTemperatureReading::query()->create([
                'sim_temperature_point_id' => $point->id,
                'read_at' => $at,
                'temperature' => $value,
                'source' => TemperatureSource::Manual,
                'recorded_by' => auth()->id(),
                'recorder_sim_role' => $this->sim->current->role()?->value,
                'note' => $note,
            ]);

            $excursions = $this->detector->detect($this->sim->workspace(), $point);

            $this->sim->activity->log('temperature_recorded', "Mencatat suhu manual {$point->name}: ".number_format($value, 1, ',', '.')." °C pukul {$at->format('H:i')}", $reading, [
                'point' => $point->code,
                'out_of_range' => $point->isOutOfRange($value),
                'excursions' => array_map(fn (SimTemperatureExcursion $e) => $e->excursion_number, $excursions),
            ], $note);

            return ['reading' => $reading, 'excursions' => $excursions];
        });
    }
}
