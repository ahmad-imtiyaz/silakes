<?php

namespace App\Simulation\Logistics;

use App\Models\Simulation\SimTemperaturePoint;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Sumber bacaan suhu titik pantau (Tahap 3, rancangan 18 bagian D). Di SILAKES hanya ada sensor tiruan
 * (`MockTemperatureSensor`): tidak ada perangkat atau layanan sungguhan (AGENT.md §2 butir 4).
 */
interface TemperatureSensor
{
    /**
     * Bacaan pada slot interval titik itu yang jatuh di (after, until], urut waktu.
     *
     * @return list<array{read_at: CarbonImmutable, temperature: float}>
     */
    public function readings(SimTemperaturePoint $point, CarbonInterface $after, CarbonInterface $until): array;

    /** Bacaan pada satu waktu slot. */
    public function valueAt(SimTemperaturePoint $point, CarbonInterface $at): float;
}
