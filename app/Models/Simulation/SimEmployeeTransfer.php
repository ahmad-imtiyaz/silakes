<?php

namespace App\Models\Simulation;

use App\Enums\TransferKind;
use App\Enums\TransferStatus;
use App\Models\Concerns\BelongsToWorkspace;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Mutasi pegawai (MPG-): rotasi, promosi, atau penyesuaian jabatan. Data asal dibekukan; ditetapkan Pimpinan,
 * lalu unit, jabatan, dan pusat biaya pegawai berubah pada tanggal efektif. Penugasan di unit asal sejak tanggal
 * efektif menjadi "perlu pengganti" saat ditetapkan.
 */
#[Fillable(['sim_workspace_id', 'transfer_number', 'sim_employee_id', 'kind', 'from_unit_id', 'from_position', 'from_cost_center_id', 'to_unit_id', 'to_position', 'to_cost_center_id', 'effective_on', 'reason', 'status', 'released_shifts', 'prepared_by', 'preparer_sim_role', 'submitted_at', 'decided_by', 'decider_sim_role', 'decided_at', 'decision_note', 'applied_at'])]
class SimEmployeeTransfer extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => TransferKind::class,
            'status' => TransferStatus::class,
            'effective_on' => 'date',
            'released_shifts' => 'integer',
            'submitted_at' => 'datetime',
            'decided_at' => 'datetime',
            'applied_at' => 'datetime',
        ];
    }

    /** Mutasi yang belum berlaku (draf, diajukan, atau ditetapkan menunggu tanggal efektif). */
    public function isPending(): bool
    {
        return in_array($this->status, [TransferStatus::Draft, TransferStatus::Submitted, TransferStatus::Established], true);
    }

    public function changesUnit(): bool
    {
        return $this->from_unit_id !== $this->to_unit_id;
    }

    /**
     * @return BelongsTo<SimEmployee, $this>
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(SimEmployee::class, 'sim_employee_id')->withTrashed();
    }

    /**
     * @return BelongsTo<SimServiceUnit, $this>
     */
    public function fromUnit(): BelongsTo
    {
        return $this->belongsTo(SimServiceUnit::class, 'from_unit_id');
    }

    /**
     * @return BelongsTo<SimServiceUnit, $this>
     */
    public function toUnit(): BelongsTo
    {
        return $this->belongsTo(SimServiceUnit::class, 'to_unit_id');
    }

    /**
     * @return BelongsTo<SimCostCenter, $this>
     */
    public function fromCostCenter(): BelongsTo
    {
        return $this->belongsTo(SimCostCenter::class, 'from_cost_center_id')->withTrashed();
    }

    /**
     * @return BelongsTo<SimCostCenter, $this>
     */
    public function toCostCenter(): BelongsTo
    {
        return $this->belongsTo(SimCostCenter::class, 'to_cost_center_id')->withTrashed();
    }

    /**
     * Penugasan yang dilepas karena mutasi ini.
     *
     * @return HasMany<SimShift, $this>
     */
    public function releasedShifts(): HasMany
    {
        return $this->hasMany(SimShift::class, 'sim_employee_transfer_id')->orderBy('shift_date');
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
}
