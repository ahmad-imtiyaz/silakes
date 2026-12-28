<?php

namespace App\Simulation\Puskesmas;

use App\Models\Simulation\SimActivityParticipant;
use App\Models\Simulation\SimProgramTarget;
use App\Models\Simulation\SimReferral;
use App\Models\Simulation\SimVisit;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

/**
 * Register kunjungan & rujukan Puskesmas (keluaran U-06 "Register kunjungan dan rujukan"): kunjungan dari
 * pendaftaran U-01 disaring per periode, poli, petugas, dan status, ditambah tanda pasien yang juga sasaran
 * program dan kunjungan yang sudah dicatat ke program. Dipakai halaman Pendaftaran & Pelayanan Dasar dan
 * cetaknya.
 */
final class VisitRegister
{
    /**
     * Rentang register: bawaan awal bulan lalu sampai hari ini; paling panjang 366 hari.
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    public static function period(string $from, string $to): array
    {
        $parse = fn (string $value) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1 ? (CarbonImmutable::createFromFormat('Y-m-d', $value) ?: null)?->startOfDay() : null;
        $end = $parse($to) ?? CarbonImmutable::today();
        $start = $parse($from) ?? $end->subMonthNoOverflow()->startOfMonth();

        if ($start->gt($end)) {
            [$start, $end] = [$end, $start];
        }

        if ($start->diffInDays($end) > 366) {
            $start = $end->subDays(366);
        }

        return [$start, $end];
    }

    /**
     * @return Builder<SimVisit>
     */
    public static function visits(CarbonImmutable $from, CarbonImmutable $to, string $unit = '', string $examiner = '', string $status = ''): Builder
    {
        return SimVisit::query()
            ->with(['patient', 'serviceUnit', 'doctor', 'payer', 'referrals'])
            ->whereDate('registered_at', '>=', $from->toDateString())
            ->whereDate('registered_at', '<=', $to->toDateString())
            ->when(ctype_digit($unit), fn (Builder $q) => $q->where('sim_service_unit_id', (int) $unit))
            ->when(ctype_digit($examiner), fn (Builder $q) => $q->where('doctor_id', (int) $examiner))
            ->when($status === 'referred', fn (Builder $q) => $q->whereHas('referrals'))
            ->when($status !== '' && $status !== 'referred', fn (Builder $q) => $q->where('status', $status))
            ->orderByDesc('registered_at')
            ->orderByDesc('id');
    }

    /**
     * @return Builder<SimReferral>
     */
    public static function referrals(CarbonImmutable $from, CarbonImmutable $to, string $unit = '', string $examiner = ''): Builder
    {
        return SimReferral::query()
            ->with(['visit.patient', 'visit.serviceUnit', 'visit.doctor'])
            ->whereDate('referred_at', '>=', $from->toDateString())
            ->whereDate('referred_at', '<=', $to->toDateString())
            ->whereHas('visit', fn (Builder $q) => $q
                ->when(ctype_digit($unit), fn (Builder $w) => $w->where('sim_service_unit_id', (int) $unit))
                ->when(ctype_digit($examiner), fn (Builder $w) => $w->where('doctor_id', (int) $examiner)))
            ->orderByDesc('referred_at');
    }

    /**
     * Sasaran program aktif per pasien (untuk tanda "sasaran program").
     *
     * @param  Collection<int, SimVisit>  $visits
     * @return Collection<int, EloquentCollection<int, SimProgramTarget>>
     */
    public static function targetsByPatient(Collection $visits): Collection
    {
        return SimProgramTarget::query()->active()->with('region')
            ->whereIn('sim_patient_id', $visits->pluck('sim_patient_id')->unique()->values())
            ->orderBy('target_number')->get()
            ->groupBy(fn (SimProgramTarget $target) => (int) $target->sim_patient_id)
            ->toBase();
    }

    /**
     * Catatan program per kunjungan (kunjungan yang sudah dicatat ke program).
     *
     * @param  Collection<int, SimVisit>  $visits
     * @return Collection<int, EloquentCollection<int, SimActivityParticipant>>
     */
    public static function recordedByVisit(Collection $visits): Collection
    {
        return SimActivityParticipant::query()->with('activity.program')
            ->whereIn('sim_visit_id', $visits->pluck('id'))
            ->get()
            ->groupBy(fn (SimActivityParticipant $participant) => (int) $participant->sim_visit_id)
            ->toBase();
    }
}
