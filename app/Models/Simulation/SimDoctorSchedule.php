<?php

namespace App\Models\Simulation;

use App\Models\Concerns\BelongsToWorkspace;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Jadwal praktik dokter fiktif di satu poli pada satu hari dalam seminggu.
 *
 * @property int $day_of_week 1 = Senin … 7 = Minggu
 * @property string $starts_at HH:MM:SS
 * @property string $ends_at HH:MM:SS
 * @property ?int $quota
 */
#[Fillable(['sim_workspace_id', 'sim_employee_id', 'sim_service_unit_id', 'day_of_week', 'starts_at', 'ends_at', 'quota'])]
class SimDoctorSchedule extends Model
{
    use BelongsToWorkspace;

    public const DAYS = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'day_of_week' => 'integer',
            'quota' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<SimEmployee, $this>
     */
    public function doctor(): BelongsTo
    {
        return $this->belongsTo(SimEmployee::class, 'sim_employee_id');
    }

    /**
     * @return BelongsTo<SimServiceUnit, $this>
     */
    public function serviceUnit(): BelongsTo
    {
        return $this->belongsTo(SimServiceUnit::class, 'sim_service_unit_id');
    }

    /**
     * @return HasMany<SimVisit, $this>
     */
    public function visits(): HasMany
    {
        return $this->hasMany(SimVisit::class, 'sim_doctor_schedule_id');
    }

    public function dayLabel(): string
    {
        return self::DAYS[$this->day_of_week] ?? '–';
    }

    /** Contoh: "08:00–14:00". */
    public function timeRange(): string
    {
        return substr($this->starts_at, 0, 5).'–'.substr($this->ends_at, 0, 5);
    }

    public function startsOn(CarbonInterface $day): CarbonInterface
    {
        return $day->copy()->setTimeFromTimeString($this->starts_at);
    }

    public function endsOn(CarbonInterface $day): CarbonInterface
    {
        return $day->copy()->setTimeFromTimeString($this->ends_at);
    }

    public function isOpenAt(CarbonInterface $moment): bool
    {
        return $moment->dayOfWeekIso === $this->day_of_week
            && $moment->betweenIncluded($this->startsOn($moment), $this->endsOn($moment));
    }

    /**
     * Keadaan jadwal pada saat tertentu di hari yang sama: label + warna chip.
     *
     * @return array{label: string, tone: string}
     */
    public function statusAt(CarbonInterface $moment): array
    {
        return match (true) {
            $this->isOpenAt($moment) => ['label' => 'Sedang praktik', 'tone' => 'success'],
            $moment->lessThan($this->startsOn($moment)) => ['label' => 'Mulai '.substr($this->starts_at, 0, 5), 'tone' => 'info'],
            default => ['label' => 'Jam praktik sudah lewat', 'tone' => 'gray'],
        };
    }
}
