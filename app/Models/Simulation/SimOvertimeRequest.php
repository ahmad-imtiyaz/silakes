<?php

namespace App\Models\Simulation;

use App\Enums\HrRequestStatus;
use App\Models\Concerns\BelongsToWorkspace;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pengajuan lembur pegawai fiktif (LB-): diajukan Pegawai, diputuskan Kepala Unit. Biaya = jam ×
 * tarif lembur per jam pegawai (fiktif, dibekukan saat disetujui). Yang sudah direkap tidak berubah.
 */
#[Fillable(['sim_workspace_id', 'overtime_number', 'sim_employee_id', 'work_date', 'start_time', 'end_time', 'hours', 'reason', 'hourly_rate', 'amount', 'status', 'requested_by', 'requester_sim_role', 'requested_at', 'decided_by', 'decider_sim_role', 'decided_at', 'decision_note', 'sim_overtime_recap_id'])]
class SimOvertimeRequest extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'work_date' => 'date',
            'hours' => 'decimal:2',
            'hourly_rate' => 'decimal:2',
            'amount' => 'decimal:2',
            'status' => HrRequestStatus::class,
            'requested_at' => 'datetime',
            'decided_at' => 'datetime',
        ];
    }

    /** "16.00–19.00" */
    public function timeRange(): string
    {
        return str_replace(':', '.', substr($this->start_time, 0, 5)).'–'.str_replace(':', '.', substr($this->end_time, 0, 5));
    }

    /**
     * @return BelongsTo<SimEmployee, $this>
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(SimEmployee::class, 'sim_employee_id')->withTrashed();
    }

    /**
     * @return BelongsTo<SimOvertimeRecap, $this>
     */
    public function recap(): BelongsTo
    {
        return $this->belongsTo(SimOvertimeRecap::class, 'sim_overtime_recap_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }
}
