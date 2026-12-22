<?php

namespace App\Actions\Simulation\Inpatient;

use App\Enums\AdmissionEntrySource;
use App\Enums\BedClass;
use App\Enums\BedStatus;
use App\Enums\ServiceUnitType;
use App\Enums\SimAbility;
use App\Enums\VisitStatus;
use App\Enums\VisitType;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimAdmission;
use App\Models\Simulation\SimBed;
use App\Models\Simulation\SimBedOccupancy;
use App\Models\Simulation\SimPatient;
use App\Models\Simulation\SimPayer;
use App\Models\Simulation\SimServiceUnit;
use App\Models\Simulation\SimVisit;
use App\Simulation\ServiceCodes;
use App\Simulation\SimContext;
use App\Simulation\VisitServiceRecorder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Admisi rawat inap dan penempatan tempat tidur.
 *
 * Dari poli/IGD, rawat inap MENYAMBUNG kunjungan yang sama (No. kunjungan & tagihan tetap satu).
 * Admisi langsung tetap membuat kunjungan dulu. Satu tempat tidur tidak boleh dipakai dua episode aktif.
 */
class AdmitPatient
{
    public function __construct(
        private SimContext $sim,
        private VisitServiceRecorder $services,
        private RegisterVisitForAdmission $directVisit,
    ) {}

    public function fromVisit(SimVisit $visit, SimBed $bed, ?BedClass $entitlement = null): SimAdmission
    {
        $this->sim->authorize(SimAbility::ManageAdmission);
        $this->sim->assertInWorkspace($visit, $bed);

        if (! $visit->status->isActive()) {
            throw new BusinessRuleException("Kunjungan {$visit->visit_number} sudah selesai atau batal.");
        }

        if ($visit->admission()->exists()) {
            throw new BusinessRuleException("Kunjungan {$visit->visit_number} sudah memiliki admisi rawat inap.");
        }

        return $this->admit($visit, $bed, $entitlement, AdmissionEntrySource::FromVisit);
    }

    public function direct(SimPatient $patient, SimPayer $payer, SimBed $bed, ?BedClass $entitlement = null): SimAdmission
    {
        $this->sim->authorize(SimAbility::ManageAdmission);
        $this->sim->assertInWorkspace($patient, $payer, $bed);

        return DB::transaction(function () use ($patient, $payer, $bed, $entitlement) {
            $unit = SimServiceUnit::query()->where('type', ServiceUnitType::Admission->value)->first()
                ?? throw new BusinessRuleException('Paket data belum memiliki unit admisi.');

            $visit = $this->directVisit->handle($patient, $unit, $payer);

            return $this->admit($visit, $bed, $entitlement, AdmissionEntrySource::Direct);
        });
    }

    private function admit(SimVisit $visit, SimBed $bed, ?BedClass $entitlement, AdmissionEntrySource $source): SimAdmission
    {
        $this->ensureNoActiveAdmission($visit->patient);
        self::ensureBedAvailableFor($bed);

        try {
            return DB::transaction(function () use ($visit, $bed, $entitlement, $source) {
                $now = now();

                $admission = SimAdmission::query()->create([
                    'sim_visit_id' => $visit->id,
                    'entry_source' => $source,
                    'bed_class_entitlement' => $entitlement ?? $bed->bed_class,
                    'admitted_at' => $now,
                ]);

                SimBedOccupancy::query()->create([
                    'sim_admission_id' => $admission->id,
                    'sim_bed_id' => $bed->id,
                    'from_at' => $now,
                ]);

                $bed->update(['status' => BedStatus::Occupied]);

                $visit->update([
                    'visit_type' => VisitType::Inpatient,
                    'status' => VisitStatus::InService,
                    'called_at' => $visit->called_at ?? $now,
                    'started_at' => $visit->started_at ?? $now,
                ]);

                $this->services->recordByCode($visit, ServiceCodes::INPATIENT_ADMINISTRATION);

                $this->sim->activity->log('patient_admitted', "Pasien {$visit->patient->rm_number} masuk rawat inap di {$bed->code}", $admission);

                return $admission;
            });
        } catch (UniqueConstraintViolationException) {
            throw new BusinessRuleException("Tempat tidur {$bed->code} baru saja terisi pasien lain. Pilih tempat tidur lain.");
        }
    }

    private function ensureNoActiveAdmission(SimPatient $patient): void
    {
        $active = SimAdmission::query()
            ->whereNull('discharged_at')
            ->whereHas('visit', fn ($q) => $q->where('sim_patient_id', $patient->id))
            ->exists();

        if ($active) {
            throw new BusinessRuleException("Pasien {$patient->rm_number} masih dirawat inap.");
        }
    }

    /**
     * Tempat tidur siap dipakai: berstatus tersedia dan tidak sedang ditempati.
     */
    public static function ensureBedAvailableFor(SimBed $bed): void
    {
        if ($bed->activeOccupancy()->exists()) {
            throw new BusinessRuleException("Tempat tidur {$bed->code} sedang ditempati pasien lain.");
        }

        if ($bed->status !== BedStatus::Available) {
            throw new BusinessRuleException("Tempat tidur {$bed->code} belum bisa dipakai (status: {$bed->status->label()}).");
        }
    }
}
