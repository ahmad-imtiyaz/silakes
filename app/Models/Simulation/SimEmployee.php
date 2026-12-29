<?php

namespace App\Models\Simulation;

use App\Enums\EmploymentType;
use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Pegawai fiktif (dokter simulasi, petugas). Sejak U-05A ditautkan ke unit dan pusat biaya
 * (dokumen Bu Arum: "Tautkan ke unit serta pusat biaya"), dengan tarif lembur fiktif per jam.
 */
#[Fillable(['sim_workspace_id', 'sim_facility_id', 'sim_service_unit_id', 'sim_cost_center_id', 'employee_number', 'name', 'profession', 'position', 'employment_type', 'started_on', 'is_active', 'overtime_rate'])]
class SimEmployee extends Model
{
    use BelongsToWorkspace, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'employment_type' => EmploymentType::class,
            'started_on' => 'date',
            'is_active' => 'boolean',
            'overtime_rate' => 'decimal:2',
        ];
    }

    /**
     * Hanya dokter (profesi berawalan "Dokter"), untuk pilihan dokter di pendaftaran.
     *
     * @param  Builder<SimEmployee>  $query
     */
    public function scopeDoctors(Builder $query): void
    {
        $query->where('profession', 'like', 'Dokter%');
    }

    public function isDoctor(): bool
    {
        return str_starts_with(mb_strtolower($this->profession), 'dokter');
    }

    /**
     * @return BelongsTo<SimFacility, $this>
     */
    public function facility(): BelongsTo
    {
        return $this->belongsTo(SimFacility::class, 'sim_facility_id');
    }

    /**
     * @return BelongsTo<SimServiceUnit, $this>
     */
    public function serviceUnit(): BelongsTo
    {
        return $this->belongsTo(SimServiceUnit::class, 'sim_service_unit_id');
    }

    /**
     * @return BelongsTo<SimCostCenter, $this>
     */
    public function costCenter(): BelongsTo
    {
        return $this->belongsTo(SimCostCenter::class, 'sim_cost_center_id')->withTrashed();
    }

    /**
     * @return HasMany<SimEmployeeDocument, $this>
     */
    public function documents(): HasMany
    {
        return $this->hasMany(SimEmployeeDocument::class, 'sim_employee_id');
    }

    /**
     * @return HasMany<SimShift, $this>
     */
    public function shifts(): HasMany
    {
        return $this->hasMany(SimShift::class, 'sim_employee_id');
    }

    /**
     * @return HasMany<SimLeaveRequest, $this>
     */
    public function leaveRequests(): HasMany
    {
        return $this->hasMany(SimLeaveRequest::class, 'sim_employee_id');
    }

    /**
     * @return HasMany<SimOvertimeRequest, $this>
     */
    public function overtimeRequests(): HasMany
    {
        return $this->hasMany(SimOvertimeRequest::class, 'sim_employee_id');
    }

    /**
     * Lamaran asal pegawai ini (pegawai baru hasil rekrutmen U-05A pengembangan).
     *
     * @return HasOne<SimApplicant, $this>
     */
    public function applicant(): HasOne
    {
        return $this->hasOne(SimApplicant::class, 'sim_employee_id');
    }

    /**
     * @return HasMany<SimOrientation, $this>
     */
    public function orientations(): HasMany
    {
        return $this->hasMany(SimOrientation::class, 'sim_employee_id');
    }

    /**
     * @return HasMany<SimTrainingParticipant, $this>
     */
    public function trainingParticipations(): HasMany
    {
        return $this->hasMany(SimTrainingParticipant::class, 'sim_employee_id');
    }
}
