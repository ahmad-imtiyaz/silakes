<?php

namespace App\Simulation;

use App\Enums\VisitStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimDoctorSchedule;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimServiceUnit;
use App\Models\Simulation\SimVisit;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;

/**
 * Aturan jadwal praktik dokter saat pendaftaran rawat jalan (U-01).
 *
 * - Poli yang punya jadwal di paket data: kunjungan wajib memakai jadwal dokter yang praktik HARI INI di poli itu,
 *   dan kuota jadwal per hari tidak boleh terlampaui. Jam praktik tidak dikunci (praktikum bisa berlangsung kapan saja),
 *   hanya ditampilkan sebagai keterangan.
 * - Poli tanpa jadwal sama sekali (paket data lama): dokter cukup dipilih dari dokter unit, seperti sebelumnya.
 * - IGD tidak memakai jadwal (24 jam).
 */
class DoctorSchedules
{
    public function hasSchedules(SimServiceUnit $unit): bool
    {
        return SimDoctorSchedule::query()->where('sim_service_unit_id', $unit->id)->exists();
    }

    /**
     * Jadwal poli pada hari $day, urut jam mulai, dengan jumlah pasien terdaftar ($schedule->used).
     *
     * @return Collection<int, SimDoctorSchedule>
     */
    public function forDay(SimServiceUnit $unit, CarbonInterface $day): Collection
    {
        $schedules = SimDoctorSchedule::query()
            ->with('doctor')
            ->where('sim_service_unit_id', $unit->id)
            ->where('day_of_week', $day->dayOfWeekIso)
            ->orderBy('starts_at')
            ->get();

        $used = SimVisit::query()
            ->whereIn('sim_doctor_schedule_id', $schedules->modelKeys())
            ->whereDate('registered_at', $day->toDateString())
            ->where('status', '!=', VisitStatus::Cancelled->value)
            ->selectRaw('sim_doctor_schedule_id, count(*) as aggregate')
            ->groupBy('sim_doctor_schedule_id')
            ->pluck('aggregate', 'sim_doctor_schedule_id');

        return $schedules->each(fn (SimDoctorSchedule $s) => $s->setAttribute('used', (int) ($used[$s->id] ?? 0)));
    }

    public static function isFull(SimDoctorSchedule $schedule): bool
    {
        return $schedule->quota !== null && (int) $schedule->getAttribute('used') >= $schedule->quota;
    }

    /**
     * Jadwal yang paling wajar dipilih otomatis: yang sedang praktik, lalu yang akan mulai, lalu yang mana saja
     * selama kuotanya masih ada.
     *
     * @param  Collection<int, SimDoctorSchedule>  $schedules
     */
    public function suggest(Collection $schedules, CarbonInterface $now): ?SimDoctorSchedule
    {
        $open = $schedules->reject(fn (SimDoctorSchedule $s) => self::isFull($s));

        return $open->first(fn (SimDoctorSchedule $s) => $s->isOpenAt($now))
            ?? $open->first(fn (SimDoctorSchedule $s) => $now->lessThan($s->startsOn($now)))
            ?? $open->first();
    }

    /**
     * Menentukan jadwal untuk kunjungan rawat jalan baru, atau null bila poli tidak memakai jadwal.
     *
     * @throws BusinessRuleException
     */
    public function resolve(SimServiceUnit $unit, ?SimEmployee $doctor, ?SimDoctorSchedule $schedule, CarbonInterface $now): ?SimDoctorSchedule
    {
        if ($schedule === null && ! $this->hasSchedules($unit)) {
            return null;
        }

        $dayName = SimDoctorSchedule::DAYS[$now->dayOfWeekIso];
        $today = $this->forDay($unit, $now);

        if ($schedule !== null) {
            if ($schedule->sim_service_unit_id !== $unit->id) {
                throw new BusinessRuleException("Jadwal yang dipilih bukan jadwal {$unit->name}.");
            }

            $chosen = $today->firstWhere('id', $schedule->id);
            if ($chosen === null) {
                throw new BusinessRuleException("Jadwal {$schedule->doctor?->name} adalah hari {$schedule->dayLabel()}, bukan hari ini ({$dayName}). Pilih jadwal yang praktik hari ini.");
            }

            if ($doctor !== null && $chosen->sim_employee_id !== $doctor->id) {
                throw new BusinessRuleException("Jadwal yang dipilih milik {$chosen->doctor?->name}, bukan {$doctor->name}.");
            }
        } elseif ($doctor !== null) {
            $own = $today->where('sim_employee_id', $doctor->id)->values();
            if ($own->isEmpty()) {
                throw new BusinessRuleException("{$doctor->name} tidak praktik di {$unit->name} hari {$dayName}. Pilih dokter lain yang praktik hari ini.");
            }
            $chosen = $this->suggest($own, $now) ?? $own->first();
        } else {
            if ($today->isEmpty()) {
                throw new BusinessRuleException("{$unit->name} tidak membuka praktik hari {$dayName}. Arahkan pasien ke poli lain atau daftarkan pada hari praktik.");
            }
            $chosen = $this->suggest($today, $now) ?? $today->first();
        }

        if (self::isFull($chosen)) {
            throw new BusinessRuleException("Kuota {$chosen->doctor?->name} hari ini sudah penuh ({$chosen->getAttribute('used')}/{$chosen->quota} pasien). Pilih jadwal lain atau arahkan ke hari berikutnya.");
        }

        return $chosen;
    }
}
