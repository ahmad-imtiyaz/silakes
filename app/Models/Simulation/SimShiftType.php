<?php

namespace App\Models\Simulation;

use App\Models\Concerns\BelongsToWorkspace;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Jenis shift dari paket data (mis. Pagi 07.00–14.00, Siang 14.00–21.00, Malam 21.00–07.00).
 * Jam selesai yang lebih kecil dari jam mulai berarti shift berakhir keesokan harinya.
 */
#[Fillable(['sim_workspace_id', 'code', 'name', 'starts_at', 'ends_at', 'position'])]
class SimShiftType extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['position' => 'integer'];
    }

    public function crossesMidnight(): bool
    {
        return $this->time($this->ends_at) <= $this->time($this->starts_at);
    }

    /**
     * Jam mulai dan selesai shift ini pada tanggal penugasan.
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    public function window(CarbonInterface $date): array
    {
        $day = CarbonImmutable::parse($date->format('Y-m-d'));
        $start = $day->addMinutes($this->time($this->starts_at));
        $end = $day->addMinutes($this->time($this->ends_at));

        return [$start, $this->crossesMidnight() ? $end->addDay() : $end];
    }

    /** Lama shift dalam jam. */
    public function hours(): float
    {
        [$start, $end] = $this->window(CarbonImmutable::today());

        return round($start->diffInMinutes($end) / 60, 2);
    }

    /** "07.00–14.00" */
    public function timeRange(): string
    {
        return str_replace(':', '.', substr($this->starts_at, 0, 5)).'–'.str_replace(':', '.', substr($this->ends_at, 0, 5));
    }

    private function time(string $value): int
    {
        [$hour, $minute] = array_map(intval(...), explode(':', $value) + [0, 0]);

        return $hour * 60 + $minute;
    }
}
