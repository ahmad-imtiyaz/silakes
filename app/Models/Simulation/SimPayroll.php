<?php

namespace App\Models\Simulation;

use App\Enums\PayrollStatus;
use App\Models\Concerns\BelongsToWorkspace;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Daftar gaji satu bulan (DG-tahun-bulan, rancangan 20 bagian E). Angka dihitung ulang selama draf atau
 * dikembalikan, dibekukan saat diajukan, lalu disetujui Pemberi Persetujuan dan dibayar Bagian Keuangan
 * (BKK- gaji neto, BKK- setoran potongan).
 */
#[Fillable(['sim_workspace_id', 'sim_facility_id', 'payroll_number', 'period', 'status', 'settings', 'checks', 'employee_count',
    'total_salary', 'total_overtime', 'total_gross', 'total_contribution', 'total_tax', 'total_net', 'notes',
    'prepared_by', 'preparer_sim_role', 'calculated_at', 'submitted_at', 'decided_by', 'decider_sim_role', 'decided_at', 'decision_note',
    'payment_number', 'paid_at', 'paid_by', 'remittance_number', 'remitted_at', 'remitted_by', 'cancelled_at'])]
class SimPayroll extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'period' => 'date',
            'status' => PayrollStatus::class,
            'settings' => 'array',
            'checks' => 'array',
            'employee_count' => 'integer',
            'total_salary' => 'decimal:2',
            'total_overtime' => 'decimal:2',
            'total_gross' => 'decimal:2',
            'total_contribution' => 'decimal:2',
            'total_tax' => 'decimal:2',
            'total_net' => 'decimal:2',
            'calculated_at' => 'datetime',
            'submitted_at' => 'datetime',
            'decided_at' => 'datetime',
            'paid_at' => 'datetime',
            'remitted_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    /** Draf atau dikembalikan: angka masih bisa dihitung ulang. */
    public function isEditable(): bool
    {
        return in_array($this->status, [PayrollStatus::Draft, PayrollStatus::Returned], true);
    }

    /** Sudah disetujui (termasuk yang sudah dibayar): beban gaji diakui. */
    public function isApproved(): bool
    {
        return in_array($this->status, [PayrollStatus::Approved, PayrollStatus::Paid], true);
    }

    /** Jumlah potongan (iuran + pajak latihan) yang disetor. */
    public function deductions(): float
    {
        return round((float) $this->total_contribution + (float) $this->total_tax, 2);
    }

    /**
     * @return HasMany<SimPayrollLine, $this>
     */
    public function lines(): HasMany
    {
        return $this->hasMany(SimPayrollLine::class, 'sim_payroll_id');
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
