<?php

namespace App\Actions\Simulation\Hr;

use App\Enums\AttendanceSource;
use App\Enums\ShiftStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimEmployeeAttendance;
use App\Models\Simulation\SimShift;
use App\Simulation\SimContext;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Bagian SDM mengoreksi presensi (ubah jam masuk/pulang) atau mencatat kehadiran manual untuk
 * penugasan tanpa presensi (mis. lupa presensi). Alasan wajib; nilai sebelum koreksi pertama
 * disimpan di kolom `original`, dan setiap koreksi tercatat di jejak aktivitas (nilai lama → baru).
 */
class CorrectAttendance
{
    public function __construct(private SimContext $sim) {}

    public function correct(SimEmployeeAttendance $attendance, mixed $clockIn, mixed $clockOut, mixed $reason): SimEmployeeAttendance
    {
        $this->sim->authorize(SimAbility::ManageAttendance);
        $this->sim->assertInWorkspace($attendance);

        $reason = HrRules::reason($reason, 'koreksi');
        $in = HrRules::dateTime($clockIn, 'jam masuk');
        $out = HrRules::dateTime($clockOut, 'jam pulang', required: false);

        return DB::transaction(function () use ($attendance, $in, $out, $reason): SimEmployeeAttendance {
            $attendance = SimEmployeeAttendance::query()->with(['employee', 'shift.shiftType'])->lockForUpdate()->findOrFail($attendance->id);
            $this->assertTimes($in, $out, $attendance->shift, CarbonImmutable::parse($attendance->work_date->format('Y-m-d')));

            $old = self::values($attendance);
            $new = ['clock_in' => $in?->format('Y-m-d H:i'), 'clock_out' => $out?->format('Y-m-d H:i')];

            if ($old['clock_in'] === $new['clock_in'] && $old['clock_out'] === $new['clock_out']) {
                throw new BusinessRuleException('Tidak ada jam yang diubah.');
            }

            $attendance->update([
                'clock_in' => $in,
                'clock_out' => $out,
                'original' => $attendance->original ?? [...$old, 'source' => $attendance->source->value],
                'correction_reason' => $reason,
                'corrected_by' => auth()->id(),
                'corrected_at' => now(),
            ]);

            $this->sim->activity->log('attendance_corrected',
                "Mengoreksi presensi {$attendance->employee->employee_number} {$attendance->employee->name} ".$attendance->work_date->translatedFormat('d M Y'),
                $attendance, ['old' => $old, 'new' => $new], $reason);

            return $attendance;
        });
    }

    /** Catat kehadiran manual untuk penugasan yang belum punya presensi. */
    public function recordManual(SimShift $shift, mixed $clockIn, mixed $clockOut, mixed $reason): SimEmployeeAttendance
    {
        $this->sim->authorize(SimAbility::ManageAttendance);
        $this->sim->assertInWorkspace($shift);

        $reason = HrRules::reason($reason, 'pencatatan manual');
        $in = HrRules::dateTime($clockIn, 'jam masuk');
        $out = HrRules::dateTime($clockOut, 'jam pulang', required: false);

        return DB::transaction(function () use ($shift, $in, $out, $reason): SimEmployeeAttendance {
            $shift = SimShift::query()->with(['employee', 'shiftType'])->lockForUpdate()->findOrFail($shift->id);

            if ($shift->status !== ShiftStatus::Assigned) {
                throw new BusinessRuleException('Kehadiran hanya dicatat untuk penugasan yang masih bertugas.');
            }

            if ($shift->attendance()->exists()) {
                throw new BusinessRuleException('Penugasan ini sudah punya presensi; gunakan koreksi.');
            }

            $this->assertTimes($in, $out, $shift, CarbonImmutable::parse($shift->shift_date->format('Y-m-d')));

            $attendance = SimEmployeeAttendance::query()->create([
                'sim_employee_id' => $shift->sim_employee_id,
                'sim_shift_id' => $shift->id,
                'work_date' => $shift->shift_date->toDateString(),
                'clock_in' => $in,
                'clock_out' => $out,
                'source' => AttendanceSource::Manual,
                'original' => ['clock_in' => null, 'clock_out' => null, 'source' => null],
                'correction_reason' => $reason,
                'corrected_by' => auth()->id(),
                'corrected_at' => now(),
            ]);

            $this->sim->activity->log('attendance_recorded',
                "Mencatat kehadiran manual {$shift->employee->employee_number} {$shift->employee->name} shift {$shift->shiftType->name} ".$shift->shift_date->translatedFormat('d M Y'),
                $attendance, ['new' => ['clock_in' => $in?->format('Y-m-d H:i'), 'clock_out' => $out?->format('Y-m-d H:i')]], $reason);

            return $attendance;
        });
    }

    /**
     * Jam masuk wajib dan tidak di masa depan; jam pulang setelah jam masuk (paling lama 24 jam);
     * jam masuk dekat dengan shiftnya (± 12 jam dari jam mulai), atau pada tanggal kerjanya bila tanpa shift.
     */
    private function assertTimes(?CarbonImmutable $in, ?CarbonImmutable $out, ?SimShift $shift, CarbonImmutable $workDate): void
    {
        if ($in === null) {
            throw new BusinessRuleException('Isi jam masuk.');
        }

        $now = CarbonImmutable::now();
        if ($in->gt($now) || ($out !== null && $out->gt($now))) {
            throw new BusinessRuleException('Jam presensi tidak boleh di masa depan.');
        }

        if ($out !== null && ($out->lte($in) || $in->diffInMinutes($out) > 24 * 60)) {
            throw new BusinessRuleException('Jam pulang harus setelah jam masuk (paling lama 24 jam).');
        }

        if ($shift !== null) {
            [$start] = $shift->window();
            if (abs($in->getTimestamp() - $start->getTimestamp()) > 12 * 3600) {
                throw new BusinessRuleException('Jam masuk terlalu jauh dari jam mulai shift ('.$start->translatedFormat('d M Y H.i').').');
            }
        } elseif (! $in->isSameDay($workDate)) {
            throw new BusinessRuleException('Jam masuk harus pada tanggal kerja '.$workDate->translatedFormat('d M Y').'.');
        }
    }

    /**
     * @return array{clock_in: ?string, clock_out: ?string}
     */
    private static function values(SimEmployeeAttendance $attendance): array
    {
        return [
            'clock_in' => $attendance->clock_in?->format('Y-m-d H:i'),
            'clock_out' => $attendance->clock_out?->format('Y-m-d H:i'),
        ];
    }
}
