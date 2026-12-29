<?php

namespace App\Models\Simulation;

use App\Enums\EmploymentEndingKind;
use App\Enums\EmploymentEndingStatus;
use App\Models\Concerns\BelongsToWorkspace;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Akhir masa kerja (AMK-): pengunduran diri (diajukan Pegawai) atau jenis lain (Bagian SDM), ditetapkan
 * Pimpinan. Daftar periksa keluar (`checklist`) diselesaikan sebelum surat keterangan kerja (SKK-) terbit;
 * pegawai dinonaktifkan sesudah hari kerja terakhir.
 */
#[Fillable(['sim_workspace_id', 'ending_number', 'sim_employee_id', 'kind', 'notified_on', 'last_working_day', 'reason', 'status', 'checklist', 'handover_employee_id', 'leave_balance_days', 'certificate_number', 'released_shifts', 'cancelled_leaves', 'applied_at', 'prepared_by', 'preparer_sim_role', 'submitted_at', 'decided_by', 'decider_sim_role', 'decided_at', 'decision_note', 'completed_by', 'completed_at'])]
class SimEmploymentEnding extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => EmploymentEndingKind::class,
            'status' => EmploymentEndingStatus::class,
            'notified_on' => 'date',
            'last_working_day' => 'date',
            'checklist' => 'array',
            'leave_balance_days' => 'float',
            'released_shifts' => 'integer',
            'cancelled_leaves' => 'integer',
            'applied_at' => 'datetime',
            'submitted_at' => 'datetime',
            'decided_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    /** Sudah ditetapkan (berjalan atau selesai). */
    public function isEstablished(): bool
    {
        return in_array($this->status, [EmploymentEndingStatus::Established, EmploymentEndingStatus::Completed], true);
    }

    /** Lama pemberitahuan dalam hari (tanggal pemberitahuan sampai hari kerja terakhir). */
    public function noticeDays(): int
    {
        return (int) $this->notified_on->diffInDays($this->last_working_day);
    }

    /**
     * @return BelongsTo<SimEmployee, $this>
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(SimEmployee::class, 'sim_employee_id')->withTrashed();
    }

    /**
     * @return BelongsTo<SimEmployee, $this>
     */
    public function handoverEmployee(): BelongsTo
    {
        return $this->belongsTo(SimEmployee::class, 'handover_employee_id')->withTrashed();
    }

    /**
     * Penugasan yang dilepas karena akhir masa kerja ini.
     *
     * @return HasMany<SimShift, $this>
     */
    public function releasedShifts(): HasMany
    {
        return $this->hasMany(SimShift::class, 'sim_employment_ending_id')->orderBy('shift_date');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function preparer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'prepared_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function completer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by');
    }
}
