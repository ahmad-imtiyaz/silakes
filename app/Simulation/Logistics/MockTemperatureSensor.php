<?php

namespace App\Simulation\Logistics;

use App\Models\Simulation\SimTemperaturePoint;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Sensor suhu tiruan: bacaan dihitung dari rumus tetap, jadi jam yang sama selalu memberi angka yang sama.
 *
 * - Pola harian: titik tengah batas ± 12% lebar batas (paling hangat pukul 12.00, paling dingin pukul 00.00).
 * - Variasi kecil −0,3…+0,3 °C dari nilai acak tetap (crc32 kode titik + jam).
 * - Kejadian dari paket data (`sensor_events`, mis. lemari pendingin naik semalam) menimpa rumus:
 *   `from` = waktu bacaan pertama, `values` = bacaan berurutan tiap interval.
 */
class MockTemperatureSensor implements TemperatureSensor
{
    public function readings(SimTemperaturePoint $point, CarbonInterface $after, CarbonInterface $until): array
    {
        $interval = $this->interval($point);
        $slot = $this->floor(CarbonImmutable::instance($after), $interval);
        if ($slot->lessThanOrEqualTo($after)) {
            $slot = $slot->addMinutes($interval);
        }
        $end = CarbonImmutable::instance($until);

        $readings = [];
        while ($slot->lessThanOrEqualTo($end)) {
            $readings[] = ['read_at' => $slot, 'temperature' => $this->valueAt($point, $slot)];
            $slot = $slot->addMinutes($interval);
        }

        return $readings;
    }

    public function valueAt(SimTemperaturePoint $point, CarbonInterface $at): float
    {
        $at = CarbonImmutable::instance($at)->second(0);
        $interval = $this->interval($point);

        foreach ((array) $point->sensor_events as $event) {
            $from = CarbonImmutable::parse((string) $event['from']);
            $minutes = (int) round($from->diffInMinutes($at));
            $values = array_values((array) ($event['values'] ?? []));

            if ($minutes >= 0 && $minutes % $interval === 0 && isset($values[intdiv($minutes, $interval)])) {
                return round((float) $values[intdiv($minutes, $interval)], 1);
            }
        }

        $min = (float) $point->min_temp;
        $max = (float) $point->max_temp;
        $center = ($min + $max) / 2;
        $amplitude = ($max - $min) * 0.12;
        $minuteOfDay = $at->hour * 60 + $at->minute;
        $daily = sin(2 * M_PI * ($minuteOfDay - 360) / 1440);
        $noise = ((crc32($point->code.'|'.$at->format('Y-m-d H:i')) % 7) - 3) / 10;

        return round($center + $amplitude * $daily + $noise, 1);
    }

    /** Waktu slot interval yang sama dengan atau sebelum $at (dihitung dari tengah malam). */
    public function floor(CarbonImmutable $at, int $interval): CarbonImmutable
    {
        $minutes = $at->hour * 60 + $at->minute;

        return $at->startOfDay()->addMinutes($minutes - ($minutes % $interval));
    }

    private function interval(SimTemperaturePoint $point): int
    {
        return max(5, (int) $point->interval_minutes);
    }
}
