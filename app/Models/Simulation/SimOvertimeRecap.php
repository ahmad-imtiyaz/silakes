<?php

namespace App\Models\Simulation;

use App\Models\Concerns\BelongsToWorkspace;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Rekap lembur disetujui satu bulan yang diteruskan Bagian SDM ke keuangan (RLB-). Rinciannya dibekukan
 * per pusat biaya dan pegawai (pengenal aliran U-05A → U-05B: ID pegawai, kode unit, periode), lalu
 * ditarik ke lembar biaya U-05B.
 *
 * Bentuk `breakdown`: list of {cost_center_id, cost_center_code, cost_center_name, hours, amount,
 * employees: list of {employee_id, employee_number, name, unit_code, hours, amount, numbers}}.
 */
#[Fillable(['sim_workspace_id', 'recap_number', 'period', 'total_hours', 'total_amount', 'breakdown', 'forwarded_by', 'forwarder_sim_role', 'forwarded_at'])]
class SimOvertimeRecap extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'period' => 'date',
            'total_hours' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'breakdown' => 'array',
            'forwarded_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<SimOvertimeRequest, $this>
     */
    public function requests(): HasMany
    {
        return $this->hasMany(SimOvertimeRequest::class, 'sim_overtime_recap_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function forwarder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'forwarded_by');
    }
}
