<?php

namespace App\Actions\Simulation\Hr;

use App\Enums\HrRequestStatus;
use App\Enums\LeaveType;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimLeaveRequest;
use App\Simulation\Hr\HrSettings;
use App\Simulation\Hr\LeaveBalance;
use App\Simulation\SimContext;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Pegawai mengajukan cuti atas nama pegawai fiktif yang dipilih di formulir (✅ Keputusan 2).
 * Jumlah hari = hari kalender (penyederhanaan latihan). Cuti tahunan melebihi sisa jatah ditolak.
 */
class SubmitLeaveRequest
{
    /** Paling lama satu pengajuan (hari). */
    public const MAX_DAYS = 30;

    /** Cuti yang sudah lewat (mis. sakit) masih boleh diajukan sampai sekian hari ke belakang. */
    public const MAX_DAYS_BACK = 30;

    public function __construct(private SimContext $sim, private LeaveBalance $balance) {}

    /**
     * @param  array<string, mixed>  $data  employee, leave_type, start_date, end_date, reason
     */
    public function handle(array $data): SimLeaveRequest
    {
        $this->sim->authorize(SimAbility::RequestLeave);

        $employee = SimEmployee::query()->find((int) ($data['employee'] ?? 0)) ?? throw new BusinessRuleException('Pilih pegawai yang mengajukan cuti.');
        $type = LeaveType::tryFrom((string) ($data['leave_type'] ?? '')) ?? throw new BusinessRuleException('Pilih jenis cuti.');
        $start = HrRules::date($data['start_date'] ?? null, 'tanggal mulai cuti');
        $end = HrRules::date($data['end_date'] ?? null, 'tanggal selesai cuti');
        $reason = HrRules::reason($data['reason'] ?? null, 'cuti');

        if (! $employee->is_active) {
            throw new BusinessRuleException("{$employee->name} berstatus tidak aktif.");
        }

        if ($end->lt($start)) {
            throw new BusinessRuleException('Tanggal selesai cuti tidak boleh sebelum tanggal mulai.');
        }

        if ($start->year !== $end->year) {
            throw new BusinessRuleException('Cuti lintas tahun diajukan terpisah per tahun.');
        }

        $days = (int) $start->diffInDays($end) + 1;
        if ($days > self::MAX_DAYS) {
            throw new BusinessRuleException('Satu pengajuan cuti paling lama '.self::MAX_DAYS.' hari.');
        }

        if ($start->lt(CarbonImmutable::today()->subDays(self::MAX_DAYS_BACK)) || $start->gt(CarbonImmutable::today()->addYear())) {
            throw new BusinessRuleException('Tanggal mulai cuti paling cepat '.self::MAX_DAYS_BACK.' hari lalu dan paling lambat setahun ke depan.');
        }

        return DB::transaction(function () use ($employee, $type, $start, $end, $days, $reason): SimLeaveRequest {
            $employee = SimEmployee::query()->lockForUpdate()->findOrFail($employee->id);

            $overlap = SimLeaveRequest::query()
                ->where('sim_employee_id', $employee->id)
                ->whereIn('status', [HrRequestStatus::Submitted->value, HrRequestStatus::Approved->value])
                ->whereDate('start_date', '<=', $end->toDateString())
                ->whereDate('end_date', '>=', $start->toDateString())
                ->first();

            if ($overlap !== null) {
                throw new BusinessRuleException("{$employee->name} sudah punya pengajuan cuti {$overlap->leave_number} ({$overlap->status->label()}) pada tanggal yang bertumpuk.");
            }

            if ($type->usesQuota()) {
                self::assertQuota($this->balance->remaining($employee, $start->year, HrSettings::for($this->sim->workspace())), $days, $employee, $start->year);
            }

            $leave = SimLeaveRequest::query()->create([
                'leave_number' => $this->sim->numbers->hrNumber($this->sim->workspace(), 'CT'),
                'sim_employee_id' => $employee->id,
                'leave_type' => $type,
                'start_date' => $start->toDateString(),
                'end_date' => $end->toDateString(),
                'days' => $days,
                'reason' => $reason,
                'status' => HrRequestStatus::Submitted,
                'requested_by' => auth()->id(),
                'requester_sim_role' => $this->sim->current->role()?->value,
                'requested_at' => now(),
            ]);

            $this->sim->activity->log('leave_requested',
                "Mengajukan {$type->label()} {$leave->leave_number} untuk {$employee->employee_number} {$employee->name} ({$days} hari, "
                .$start->translatedFormat('d M').' – '.$end->translatedFormat('d M Y').')',
                $leave, ['days' => $days, 'leave_type' => $type->value]);

            return $leave;
        });
    }

    public static function assertQuota(int $remaining, int $days, SimEmployee $employee, int $year): void
    {
        if ($days > $remaining) {
            throw new BusinessRuleException("Sisa cuti tahunan {$employee->name} tahun {$year} tinggal {$remaining} hari, sedangkan pengajuan {$days} hari.");
        }
    }
}
