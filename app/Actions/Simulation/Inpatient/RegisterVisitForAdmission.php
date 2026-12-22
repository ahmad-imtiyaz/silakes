<?php

namespace App\Actions\Simulation\Inpatient;

use App\Enums\VisitStatus;
use App\Enums\VisitType;
use App\Models\Simulation\SimPatient;
use App\Models\Simulation\SimPayer;
use App\Models\Simulation\SimServiceUnit;
use App\Models\Simulation\SimVisit;
use App\Simulation\ServiceCodes;
use App\Simulation\SimContext;
use App\Simulation\VisitServiceRecorder;

/**
 * Kunjungan untuk admisi langsung (tanpa lewat poli/IGD). Bagian dari AdmitPatient::direct().
 */
class RegisterVisitForAdmission
{
    public function __construct(private SimContext $sim, private VisitServiceRecorder $services) {}

    public function handle(SimPatient $patient, SimServiceUnit $admissionUnit, SimPayer $payer): SimVisit
    {
        $now = now();

        $visit = SimVisit::query()->create([
            'visit_number' => $this->sim->numbers->visitNumber($this->sim->workspace(), $now),
            'sim_patient_id' => $patient->id,
            'sim_facility_id' => $admissionUnit->sim_facility_id,
            'sim_service_unit_id' => $admissionUnit->id,
            'sim_payer_id' => $payer->id,
            'visit_type' => VisitType::Inpatient,
            'status' => VisitStatus::Registered,
            'registered_at' => $now,
        ]);

        $this->services->recordByCode($visit, ServiceCodes::REGISTRATION);

        return $visit;
    }
}
