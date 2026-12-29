<?php

namespace App\Models\Simulation;

use App\Enums\ShiftStatus;
use App\Models\Concerns\BelongsToWorkspace;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Satu penugasan jadwal dinas: pegawai bertugas di unit pada tanggal dan jenis shift tertentu.
 * Pengganti dicatat sebagai penugasan baru yang menunjuk penugasan yang digantikan.
 */
#[Fillable(['sim_workspace_id', 'sim_service_unit_id', 'sim_employee_id', 'sim_shift_type_id', 'shift_date', 'status', 'replaces_shift_id', 'sim_leave_request_id', 'sim_employee_transfer_id', 'sim_employment_ending_id', 'notes', 'created_by', 'creator_sim_role'])]
class SimShift extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'shift_date' => 'date',
            'status' => ShiftStatus::class,
        ];
    }

    public function isAssigned(): bool
    {
        return $this->status === ShiftStatus::Assigned;
    }

    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    public function window(): array
    {
        return $this->shiftType->window($this->shift_date);
    }

    /**
     * @return BelongsTo<SimServiceUnit, $this>
     */
    public function serviceUnit(): BelongsTo
    {
        return $this->belongsTo(SimServiceUnit::class, 'sim_service_unit_id');
    }

    /**
     * @return BelongsTo<SimEmployee, $this>
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(SimEmployee::class, 'sim_employee_id')->withTrashed();
    }

    /**
     * @return BelongsTo<SimShiftType, $this>
     */
    public function shiftType(): BelongsTo
    {
        return $this->belongsTo(SimShiftType::class, 'sim_shift_type_id');
    }

    /**
     * @return BelongsTo<SimShift, $this>
     */
    public function replaces(): BelongsTo
    {
        return $this->belongsTo(SimShift::class, 'replaces_shift_id');
    }

    /**
     * Penugasan pengganti untuk penugasan ini.
     *
     * @return HasOne<SimShift, $this>
     */
    public function replacement(): HasOne
    {
        return $this->hasOne(SimShift::class, 'replaces_shift_id');
    }

    /**
     * @return BelongsTo<SimLeaveRequest, $this>
     */
    public function leaveRequest(): BelongsTo
    {
        return $this->belongsTo(SimLeaveRequest::class, 'sim_leave_request_id');
    }

    /**
     * Mutasi yang membuat penugasan ini perlu pengganti.
     *
     * @return BelongsTo<SimEmployeeTransfer, $this>
     */
    public function employeeTransfer(): BelongsTo
    {
        return $this->belongsTo(SimEmployeeTransfer::class, 'sim_employee_transfer_id');
    }

    /**
     * Akhir masa kerja yang membuat penugasan ini perlu pengganti.
     *
     * @return BelongsTo<SimEmploymentEnding, $this>
     */
    public function employmentEnding(): BelongsTo
    {
        return $this->belongsTo(SimEmploymentEnding::class, 'sim_employment_ending_id');
    }

    /**
     * @return HasOne<SimEmployeeAttendance, $this>
     */
    public function attendance(): HasOne
    {
        return $this->hasOne(SimEmployeeAttendance::class, 'sim_shift_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
