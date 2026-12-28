<?php

namespace App\Simulation\Puskesmas;

use App\Models\Simulation\SimActivityParticipant;
use App\Models\Simulation\SimProgramActivity;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Register kegiatan per bulan (keluaran U-06 "Register kegiatan dan sasaran"): setiap kegiatan menampilkan
 * **kunjungan** (kehadiran yang dilayani) dan **orang** (pengenal sasaran berbeda) berdampingan, sesuai teks
 * "Gunakan pengenal sasaran untuk membedakan jumlah orang yang dilayani dari jumlah kunjungan".
 */
final class ActivityRegister
{
    /** Bulan register (Y-m); bawaan bulan berjalan, atau bulan lalu bila bulan ini belum ada kegiatan. */
    public static function month(string $value): CarbonImmutable
    {
        if (preg_match('/^\d{4}-\d{2}$/', $value) === 1) {
            $month = CarbonImmutable::createFromFormat('!Y-m', $value);
            if ($month instanceof CarbonImmutable) {
                return $month->startOfMonth();
            }
        }

        $current = CarbonImmutable::today()->startOfMonth();
        $hasCurrent = SimProgramActivity::query()->whereDate('held_on', '>=', $current->toDateString())->whereDate('held_on', '<=', $current->endOfMonth()->toDateString())->exists();

        return $hasCurrent ? $current : $current->subMonthNoOverflow();
    }

    /**
     * @return Collection<int, SimProgramActivity>
     */
    public static function activities(CarbonImmutable $month, string $program = ''): Collection
    {
        return SimProgramActivity::query()
            ->with(['program', 'region', 'networkUnit', 'serviceUnit', 'executor', 'planLine.plan', 'participants'])
            ->whereDate('held_on', '>=', $month->startOfMonth()->toDateString())
            ->whereDate('held_on', '<=', $month->endOfMonth()->toDateString())
            ->when(ctype_digit($program), fn ($q) => $q->where('sim_program_id', (int) $program))
            ->orderBy('held_on')->orderBy('activity_number')
            ->get();
    }

    /**
     * Kunjungan, orang, dan peserta tanpa pengenal untuk satu kegiatan atau sekumpulan kegiatan.
     *
     * @param  Collection<int, SimProgramActivity>|SimProgramActivity  $activities
     * @return array{participants: int, visits: int, people: int, unidentified: int, referred: int}
     */
    public static function counts(Collection|SimProgramActivity $activities): array
    {
        $participants = ($activities instanceof SimProgramActivity ? collect([$activities]) : $activities)
            ->flatMap(fn (SimProgramActivity $activity) => $activity->participants);
        $served = $participants->filter(fn (SimActivityParticipant $participant) => $participant->served);

        return [
            'participants' => $participants->count(),
            'visits' => $served->count(),
            'people' => $served->pluck('sim_program_target_id')->filter()->unique()->count(),
            'unidentified' => $served->whereNull('sim_program_target_id')->count(),
            'referred' => $participants->filter(fn (SimActivityParticipant $participant) => $participant->referred)->count(),
        ];
    }
}
