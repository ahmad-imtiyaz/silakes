<?php

namespace App\Models\Simulation;

use App\Enums\VisitStatus;
use App\Enums\VisitType;
use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Satu kunjungan; selalu bernomor baru. Penghubung semua modul.
 */
#[Fillable(['sim_workspace_id', 'visit_number', 'sim_patient_id', 'sim_facility_id', 'sim_service_unit_id', 'doctor_id', 'sim_doctor_schedule_id', 'sim_payer_id', 'visit_type', 'status', 'registered_at', 'called_at', 'started_at', 'finished_at', 'cancelled_at', 'cancel_reason'])]
class SimVisit extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'visit_type' => VisitType::class,
            'status' => VisitStatus::class,
            'registered_at' => 'datetime',
            'called_at' => 'datetime',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<SimPatient, $this>
     */
    public function patient(): BelongsTo
    {
        return $this->belongsTo(SimPatient::class, 'sim_patient_id');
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
     * @return BelongsTo<SimEmployee, $this>
     */
    public function doctor(): BelongsTo
    {
        return $this->belongsTo(SimEmployee::class, 'doctor_id');
    }

    /**
     * Jadwal praktik yang dipilih saat pendaftaran rawat jalan (null untuk IGD/poli tanpa jadwal).
     *
     * @return BelongsTo<SimDoctorSchedule, $this>
     */
    public function doctorSchedule(): BelongsTo
    {
        return $this->belongsTo(SimDoctorSchedule::class, 'sim_doctor_schedule_id');
    }

    /**
     * @return BelongsTo<SimPayer, $this>
     */
    public function payer(): BelongsTo
    {
        return $this->belongsTo(SimPayer::class, 'sim_payer_id');
    }

    /**
     * @return HasMany<SimQueueTicket, $this>
     */
    public function queueTickets(): HasMany
    {
        return $this->hasMany(SimQueueTicket::class);
    }

    /**
     * @return HasMany<SimVisitTransfer, $this>
     */
    public function transfers(): HasMany
    {
        return $this->hasMany(SimVisitTransfer::class);
    }

    /**
     * @return HasMany<SimReferral, $this>
     */
    public function referrals(): HasMany
    {
        return $this->hasMany(SimReferral::class);
    }

    /**
     * @return HasMany<SimAncillaryOrder, $this>
     */
    public function ancillaryOrders(): HasMany
    {
        return $this->hasMany(SimAncillaryOrder::class);
    }

    /**
     * @return HasMany<SimVisitService, $this>
     */
    public function services(): HasMany
    {
        return $this->hasMany(SimVisitService::class);
    }

    /**
     * @return HasOne<SimAdmission, $this>
     */
    public function admission(): HasOne
    {
        return $this->hasOne(SimAdmission::class);
    }

    /**
     * @return HasOne<SimMedicalRecord, $this>
     */
    public function medicalRecord(): HasOne
    {
        return $this->hasOne(SimMedicalRecord::class);
    }

    /**
     * Percobaan kirim data kunjungan ini ke penerima tiruan (U-03 demo pertukaran data).
     *
     * @return HasMany<SimExchangeLog, $this>
     */
    public function exchangeLogs(): HasMany
    {
        return $this->hasMany(SimExchangeLog::class);
    }

    /**
     * @return HasOne<SimBill, $this>
     */
    public function bill(): HasOne
    {
        return $this->hasOne(SimBill::class);
    }
}
