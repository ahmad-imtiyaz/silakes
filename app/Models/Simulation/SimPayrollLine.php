<?php

namespace App\Models\Simulation;

use App\Enums\PayrollGroup;
use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Baris daftar gaji per pegawai (sumber slip gaji): data pegawai dibekukan, hari dibayar (prorata), gaji &
 * tunjangan, lembur dari rekap RLB- yang diteruskan, potongan latihan, dan pembagian beban per pusat biaya.
 */
#[Fillable(['sim_workspace_id', 'sim_payroll_id', 'sim_employee_id', 'employee_number', 'employee_name', 'profession', 'position', 'payroll_group',
    'sim_cost_center_id', 'cost_split', 'days_in_month', 'days_paid', 'base_salary', 'allowance', 'salary_amount', 'overtime', 'overtime_numbers',
    'gross', 'contribution', 'tax', 'net'])]
class SimPayrollLine extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'payroll_group' => PayrollGroup::class,
            'cost_split' => 'array',
            'overtime_numbers' => 'array',
            'days_in_month' => 'integer',
            'days_paid' => 'integer',
            'base_salary' => 'decimal:2',
            'allowance' => 'decimal:2',
            'salary_amount' => 'decimal:2',
            'overtime' => 'decimal:2',
            'gross' => 'decimal:2',
            'contribution' => 'decimal:2',
            'tax' => 'decimal:2',
            'net' => 'decimal:2',
        ];
    }

    /**
     * Nomor rekap lembur RLB- yang dibayar di baris ini.
     *
     * @return list<string>
     */
    public function overtimeRecaps(): array
    {
        return array_values(array_map('strval', (array) ($this->overtime_numbers['recaps'] ?? [])));
    }

    /**
     * Nomor pengajuan lembur LB- yang dibayar di baris ini.
     *
     * @return list<string>
     */
    public function overtimeRequests(): array
    {
        return array_values(array_map('strval', (array) ($this->overtime_numbers['requests'] ?? [])));
    }

    public function isProrated(): bool
    {
        return $this->days_paid < $this->days_in_month;
    }

    /**
     * @return BelongsTo<SimPayroll, $this>
     */
    public function payroll(): BelongsTo
    {
        return $this->belongsTo(SimPayroll::class, 'sim_payroll_id');
    }

    /**
     * @return BelongsTo<SimEmployee, $this>
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(SimEmployee::class, 'sim_employee_id')->withTrashed();
    }

    /**
     * @return BelongsTo<SimCostCenter, $this>
     */
    public function costCenter(): BelongsTo
    {
        return $this->belongsTo(SimCostCenter::class, 'sim_cost_center_id')->withTrashed();
    }
}
