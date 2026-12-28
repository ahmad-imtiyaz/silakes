<?php

namespace App\Models\Simulation;

use App\Enums\AttendanceSource;
use App\Models\Concerns\BelongsToWorkspace;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Presensi pegawai fiktif (mesin presensi tiruan atau catatan manual). Koreksi menyimpan nilai
 * sebelum koreksi pertama di kolom `original`; setiap koreksi tercatat di jejak aktivitas.
 */
#[Fillable(['sim_workspace_id', 'sim_employee_id', 'sim_shift_id', 'work_date', 'clock_in', 'clock_out', 'source', 'original', 'correction_reason', 'corrected_by', 'corrected_at'])]
class SimEmployeeAttendance extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'work_date' => 'date',
            'clock_in' => 'datetime',
            'clock_out' => 'datetime',
            'source' => AttendanceSource::class,
            'original' => 'array',
            'corrected_at' => 'datetime',
        ];
    }

    public function isCorrected(): bool
    {
        return $this->corrected_at !== null;
    }

    /**
     * @return BelongsTo<SimEmployee, $this>
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(SimEmployee::class, 'sim_employee_id')->withTrashed();
    }

    /**
     * @return BelongsTo<SimShift, $this>
     */
    public function shift(): BelongsTo
    {
        return $this->belongsTo(SimShift::class, 'sim_shift_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function corrector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'corrected_by');
    }
}
