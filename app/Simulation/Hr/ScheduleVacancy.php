<?php

namespace App\Simulation\Hr;

use App\Models\Simulation\SimShift;
use App\Models\Simulation\SimShiftRequirement;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Satu baris daftar kekosongan: slot (tanggal, unit, shift, profesi) yang penugasan sahnya kurang dari
 * kebutuhan, beserta penugasan yang "perlu pengganti" dan yang berbenturan di slot itu.
 */
final readonly class ScheduleVacancy
{
    /**
     * @param  Collection<int, SimShift>  $needsReplacement
     * @param  Collection<int, SimShift>  $conflicted
     */
    public function __construct(
        public CarbonImmutable $date,
        public SimShiftRequirement $requirement,
        public int $filled,
        public Collection $needsReplacement,
        public Collection $conflicted,
    ) {}

    public function missing(): int
    {
        return max(0, $this->requirement->required_count - $this->filled);
    }
}
