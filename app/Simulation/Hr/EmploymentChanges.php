<?php

namespace App\Simulation\Hr;

use App\Enums\EmploymentEndingStatus;
use App\Enums\HrRequestStatus;
use App\Enums\ShiftStatus;
use App\Enums\TransferStatus;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimEmployeeTransfer;
use App\Models\Simulation\SimEmploymentEnding;
use App\Models\Simulation\SimLeaveRequest;
use App\Models\Simulation\SimShift;
use App\Simulation\SimActivity;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Perubahan data pegawai karena mutasi dan akhir masa kerja (rancangan 19 F–G, ✅ Keputusan 4, tafsiran 5):
 * - saat ditetapkan, penugasan yang terdampak langsung menjadi "perlu pengganti" (pola cuti disetujui);
 * - perubahan data pegawai diterapkan pada tanggal efektif: langsung bila tanggalnya sudah tiba, atau saat
 *   "perubahan jatuh tempo" diperiksa (halaman SDM/jadwal dibuka pada atau sesudah tanggal itu).
 */
class EmploymentChanges
{
    public function __construct(private SimActivity $activity) {}

    /**
     * Lepas penugasan "bertugas" pegawai sejak tanggal itu (tidak pernah sebelum hari ini), opsional hanya di
     * satu unit, dan catat penyebabnya.
     *
     * @param  array<string, int>  $cause  kolom penyebab => id (sim_employee_transfer_id / sim_employment_ending_id)
     */
    public function releaseShifts(int $employeeId, CarbonInterface $from, ?int $unitId, array $cause, ?CarbonInterface $today = null): int
    {
        $today = CarbonImmutable::instance($today ?? now())->startOfDay();
        $from = CarbonImmutable::parse($from->format('Y-m-d'))->max($today);

        $shifts = SimShift::query()
            ->where('sim_employee_id', $employeeId)
            ->where('status', ShiftStatus::Assigned->value)
            ->whereDate('shift_date', '>=', $from->toDateString())
            ->when($unitId !== null, fn ($query) => $query->where('sim_service_unit_id', $unitId))
            ->lockForUpdate()
            ->get();

        foreach ($shifts as $shift) {
            $shift->update(['status' => ShiftStatus::NeedsReplacement] + $cause);
        }

        return $shifts->count();
    }

    /**
     * Batalkan cuti pegawai yang belum dimulai sesudah hari kerja terakhir; penugasan yang dikosongkan cuti itu
     * dipindah penyebabnya ke akhir masa kerja.
     */
    public function cancelLeavesAfter(SimEmploymentEnding $ending): int
    {
        $leaves = SimLeaveRequest::query()
            ->where('sim_employee_id', $ending->sim_employee_id)
            ->whereIn('status', [HrRequestStatus::Submitted->value, HrRequestStatus::Approved->value])
            ->whereDate('start_date', '>', $ending->last_working_day->toDateString())
            ->lockForUpdate()
            ->get();

        foreach ($leaves as $leave) {
            $leave->update(['status' => HrRequestStatus::Cancelled, 'cancel_note' => "Dibatalkan otomatis: akhir masa kerja {$ending->ending_number} (hari kerja terakhir ".$ending->last_working_day->translatedFormat('d M Y').').']);

            SimShift::query()->where('sim_leave_request_id', $leave->id)->where('status', ShiftStatus::NeedsReplacement->value)
                ->update(['sim_leave_request_id' => null, 'sim_employment_ending_id' => $ending->id]);
        }

        return $leaves->count();
    }

    /**
     * Terapkan semua perubahan yang sudah jatuh tempo pada hari itu.
     *
     * @return array{transfers: int, endings: int}
     */
    public function applyDue(?CarbonInterface $today = null): array
    {
        $today = CarbonImmutable::instance($today ?? now())->startOfDay();

        return DB::transaction(function () use ($today): array {
            $transfers = SimEmployeeTransfer::query()
                ->where('status', TransferStatus::Established->value)
                ->whereDate('effective_on', '<=', $today->toDateString())
                ->orderBy('effective_on')->orderBy('id')
                ->lockForUpdate()
                ->get();

            foreach ($transfers as $transfer) {
                $this->applyTransfer($transfer);
            }

            $endings = SimEmploymentEnding::query()
                ->whereIn('status', [EmploymentEndingStatus::Established->value, EmploymentEndingStatus::Completed->value])
                ->whereNull('applied_at')
                ->whereDate('last_working_day', '<', $today->toDateString())
                ->lockForUpdate()
                ->get();

            foreach ($endings as $ending) {
                $this->applyEnding($ending);
            }

            return ['transfers' => $transfers->count(), 'endings' => $endings->count()];
        });
    }

    /** Unit, jabatan, dan pusat biaya pegawai berubah; mutasi berstatus berlaku. */
    public function applyTransfer(SimEmployeeTransfer $transfer): void
    {
        $employee = SimEmployee::withTrashed()->lockForUpdate()->findOrFail($transfer->sim_employee_id);

        $employee->update([
            'sim_service_unit_id' => $transfer->to_unit_id ?? $employee->sim_service_unit_id,
            'position' => $transfer->to_position,
            'sim_cost_center_id' => $transfer->to_cost_center_id ?? $employee->sim_cost_center_id,
        ]);
        $transfer->update(['status' => TransferStatus::Applied, 'applied_at' => now()]);

        $this->activity->log('employee_transfer_applied', "Mutasi {$transfer->transfer_number} {$employee->employee_number} {$employee->name} berlaku (tanggal efektif "
            .$transfer->effective_on->translatedFormat('d M Y').')', $transfer, [
                'unit' => $transfer->toUnit?->code, 'position' => $transfer->to_position,
            ]);
    }

    /** Pegawai dinonaktifkan sesudah hari kerja terakhir, dengan tanggal dan alasan keluar. */
    public function applyEnding(SimEmploymentEnding $ending): void
    {
        $employee = SimEmployee::withTrashed()->lockForUpdate()->findOrFail($ending->sim_employee_id);

        $employee->update([
            'is_active' => false,
            'ended_on' => $ending->last_working_day->toDateString(),
            'end_reason' => mb_substr("{$ending->kind->label()} ({$ending->ending_number})", 0, 100),
        ]);
        $ending->update(['applied_at' => now()]);

        $this->activity->log('employment_ending_applied', "{$employee->employee_number} {$employee->name} nonaktif sesudah hari kerja terakhir "
            .$ending->last_working_day->translatedFormat('d M Y')." ({$ending->ending_number})", $ending, ['kind' => $ending->kind->value]);
    }
}
