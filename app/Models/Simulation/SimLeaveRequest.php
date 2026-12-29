<?php

namespace App\Models\Simulation;

use App\Enums\HrRequestStatus;
use App\Enums\LeaveType;
use App\Models\Concerns\BelongsToWorkspace;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Pengajuan cuti pegawai fiktif (CT-): diajukan Pegawai, diputuskan Kepala Unit. Saat disetujui,
 * penugasan pegawai itu pada tanggal cuti otomatis berstatus "perlu pengganti".
 */
#[Fillable(['sim_workspace_id', 'leave_number', 'sim_employee_id', 'leave_type', 'start_date', 'end_date', 'days', 'reason', 'status', 'requested_by', 'requester_sim_role', 'requested_at', 'decided_by', 'decider_sim_role', 'decided_at', 'decision_note', 'cancel_note'])]
class SimLeaveRequest extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'leave_type' => LeaveType::class,
            'start_date' => 'date',
            'end_date' => 'date',
            'days' => 'integer',
            'status' => HrRequestStatus::class,
            'requested_at' => 'datetime',
            'decided_at' => 'datetime',
        ];
    }

    public function isApproved(): bool
    {
        return $this->status === HrRequestStatus::Approved;
    }

    public function covers(CarbonInterface $date): bool
    {
        $day = $date->format('Y-m-d');

        return $this->start_date->format('Y-m-d') <= $day && $day <= $this->end_date->format('Y-m-d');
    }

    /**
     * @return BelongsTo<SimEmployee, $this>
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(SimEmployee::class, 'sim_employee_id')->withTrashed();
    }

    /**
     * Penugasan yang menjadi "perlu pengganti" karena cuti ini.
     *
     * @return HasMany<SimShift, $this>
     */
    public function shifts(): HasMany
    {
        return $this->hasMany(SimShift::class, 'sim_leave_request_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }
}
