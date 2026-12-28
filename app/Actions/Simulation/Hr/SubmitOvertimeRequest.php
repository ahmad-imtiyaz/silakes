<?php

namespace App\Actions\Simulation\Hr;

use App\Enums\HrRequestStatus;
use App\Enums\ShiftStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimLeaveRequest;
use App\Models\Simulation\SimOvertimeRequest;
use App\Models\Simulation\SimShift;
use App\Simulation\SimContext;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Pegawai mengajukan lembur atas nama pegawai fiktif yang dipilih di formulir: tanggal, jam mulai–selesai,
 * alasan. Durasi dalam jam, kelipatan 0,5 jam (boleh lewat tengah malam). Aturan operasional tambahan
 * (tafsiran): lembur di luar jam dinas pegawai itu, tidak pada hari cutinya, dan tidak bertumpuk dengan
 * pengajuan lemburnya yang lain.
 */
class SubmitOvertimeRequest
{
    public const MAX_HOURS = 12;

    /** Lembur paling lama diajukan sekian hari setelah dikerjakan. */
    public const MAX_DAYS_BACK = 60;

    public const MAX_DAYS_AHEAD = 31;

    public function __construct(private SimContext $sim) {}

    /**
     * @param  array<string, mixed>  $data  employee, work_date, start_time (HH:MM), end_time (HH:MM), reason
     */
    public function handle(array $data): SimOvertimeRequest
    {
        $this->sim->authorize(SimAbility::RequestLeave);

        $employee = SimEmployee::query()->find((int) ($data['employee'] ?? 0)) ?? throw new BusinessRuleException('Pilih pegawai yang lembur.');
        $date = HrRules::date($data['work_date'] ?? null, 'tanggal lembur');
        $startMinute = HrRules::time($data['start_time'] ?? null, 'jam mulai lembur');
        $endMinute = HrRules::time($data['end_time'] ?? null, 'jam selesai lembur');
        $reason = HrRules::reason($data['reason'] ?? null, 'lembur');

        if (! $employee->is_active) {
            throw new BusinessRuleException("{$employee->name} berstatus tidak aktif.");
        }

        if ($date->lt(CarbonImmutable::today()->subDays(self::MAX_DAYS_BACK)) || $date->gt(CarbonImmutable::today()->addDays(self::MAX_DAYS_AHEAD))) {
            throw new BusinessRuleException('Tanggal lembur paling cepat '.self::MAX_DAYS_BACK.' hari lalu dan paling lambat '.self::MAX_DAYS_AHEAD.' hari ke depan.');
        }

        $minutes = $endMinute > $startMinute ? $endMinute - $startMinute : $endMinute + 1440 - $startMinute;
        if ($minutes % 30 !== 0 || $minutes < 30 || $minutes > self::MAX_HOURS * 60) {
            throw new BusinessRuleException('Lama lembur harus kelipatan 30 menit, antara 0,5 dan '.self::MAX_HOURS.' jam.');
        }

        $start = $date->addMinutes($startMinute);
        $end = $start->addMinutes($minutes);

        return DB::transaction(function () use ($employee, $date, $start, $end, $startMinute, $endMinute, $minutes, $reason): SimOvertimeRequest {
            $employee = SimEmployee::query()->lockForUpdate()->findOrFail($employee->id);

            $shift = SimShift::query()->with(['shiftType', 'serviceUnit'])
                ->where('sim_employee_id', $employee->id)
                ->where('status', ShiftStatus::Assigned->value)
                ->whereDate('shift_date', '>=', $date->subDay()->toDateString())->whereDate('shift_date', '<=', $end->toDateString())
                ->get()
                ->first(function (SimShift $shift) use ($start, $end): bool {
                    [$shiftStart, $shiftEnd] = $shift->window();

                    return $start->lt($shiftEnd) && $shiftStart->lt($end);
                });

            if ($shift !== null) {
                throw new BusinessRuleException("Jam lembur bertumpuk dengan shift {$shift->shiftType->name} {$employee->name} di {$shift->serviceUnit->name} "
                    .$shift->shift_date->translatedFormat('d M Y').' ('.$shift->shiftType->timeRange().'). Lembur dihitung di luar jam dinas.');
            }

            $leave = SimLeaveRequest::query()
                ->where('sim_employee_id', $employee->id)
                ->where('status', HrRequestStatus::Approved->value)
                ->whereDate('start_date', '<=', $date->toDateString())
                ->whereDate('end_date', '>=', $date->toDateString())
                ->first();

            if ($leave !== null) {
                throw new BusinessRuleException("{$employee->name} sedang cuti ({$leave->leave_number}) pada tanggal itu.");
            }

            $other = SimOvertimeRequest::query()
                ->where('sim_employee_id', $employee->id)
                ->whereIn('status', [HrRequestStatus::Submitted->value, HrRequestStatus::Approved->value])
                ->whereDate('work_date', '>=', $date->subDay()->toDateString())->whereDate('work_date', '<=', $date->addDay()->toDateString())
                ->get()
                ->first(function (SimOvertimeRequest $other) use ($start, $end): bool {
                    [$otherStart, $otherEnd] = self::window($other);

                    return $start->lt($otherEnd) && $otherStart->lt($end);
                });

            if ($other !== null) {
                throw new BusinessRuleException("Jam lembur bertumpuk dengan pengajuan lembur {$other->overtime_number} ({$other->timeRange()}).");
            }

            $request = SimOvertimeRequest::query()->create([
                'overtime_number' => $this->sim->numbers->hrNumber($this->sim->workspace(), 'LB'),
                'sim_employee_id' => $employee->id,
                'work_date' => $date->toDateString(),
                'start_time' => HrRules::timeString($startMinute),
                'end_time' => HrRules::timeString($endMinute),
                'hours' => round($minutes / 60, 2),
                'reason' => $reason,
                'status' => HrRequestStatus::Submitted,
                'requested_by' => auth()->id(),
                'requester_sim_role' => $this->sim->current->role()?->value,
                'requested_at' => now(),
            ]);

            $this->sim->activity->log('overtime_requested',
                "Mengajukan lembur {$request->overtime_number} untuk {$employee->employee_number} {$employee->name} "
                .$date->translatedFormat('d M Y')." {$request->timeRange()} (".angka($minutes / 60).' jam)',
                $request, ['hours' => round($minutes / 60, 2)]);

            return $request;
        });
    }

    /**
     * Jam mulai dan selesai lembur (selesai lebih kecil dari mulai = keesokan harinya).
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    public static function window(SimOvertimeRequest $request): array
    {
        $date = CarbonImmutable::parse($request->work_date->format('Y-m-d'));
        $start = $date->addMinutes(HrRules::time($request->start_time, 'jam mulai'));
        $end = $date->addMinutes(HrRules::time($request->end_time, 'jam selesai'));

        return [$start, $end->lte($start) ? $end->addDay() : $end];
    }
}
