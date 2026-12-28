<?php

namespace App\Actions\Simulation\Registration;

use App\Enums\QueueStatus;
use App\Enums\ServiceUnitType;
use App\Enums\SimAbility;
use App\Enums\VisitStatus;
use App\Enums\VisitType;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimDoctorSchedule;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimPatient;
use App\Models\Simulation\SimPayer;
use App\Models\Simulation\SimQueueTicket;
use App\Models\Simulation\SimServiceUnit;
use App\Models\Simulation\SimVisit;
use App\Simulation\DoctorSchedules;
use App\Simulation\Examiners;
use App\Simulation\ServiceCodes;
use App\Simulation\SimContext;
use App\Simulation\VisitServiceRecorder;
use Illuminate\Support\Facades\DB;

/**
 * Mendaftarkan kunjungan rawat jalan / IGD. Pasien lama tetap memakai No. RM lama,
 * kunjungannya selalu mendapat No. kunjungan baru. Poli mendapat nomor antrean.
 * Poli yang memiliki jadwal praktik memakai jadwal dokter hari ini (lihat DoctorSchedules).
 */
class RegisterVisit
{
    public function __construct(private SimContext $sim, private VisitServiceRecorder $services, private DoctorSchedules $schedules) {}

    public function handle(SimPatient $patient, SimServiceUnit $unit, SimPayer $payer, ?SimEmployee $doctor = null, ?SimDoctorSchedule $schedule = null): SimVisit
    {
        $this->sim->authorize(SimAbility::RegisterVisit);
        $this->sim->assertInWorkspace(...array_filter([$patient, $unit, $payer, $doctor, $schedule]));

        $visitType = match ($unit->type) {
            ServiceUnitType::OutpatientClinic => VisitType::Outpatient,
            ServiceUnitType::Emergency => VisitType::Emergency,
            default => throw new BusinessRuleException("{$unit->name} bukan tujuan pendaftaran. Pilih poli atau IGD."),
        };

        if (! $unit->is_active) {
            throw new BusinessRuleException("{$unit->name} sedang tidak melayani.");
        }

        // Sejak U-05A unit juga berisi perawat dan petugas lain: hanya dokter yang bisa dipilih, kecuali paket
        // menambah profesi petugas pemeriksa (Puskesmas: bidan, perawat; lihat Examiners).
        if ($doctor !== null && (! Examiners::allows($this->sim->workspace(), $doctor) || ! $doctor->is_active)) {
            $what = Examiners::includesNonDoctors($this->sim->workspace()) ? 'petugas pemeriksa' : 'dokter';

            throw new BusinessRuleException("{$doctor->name} bukan {$what} yang aktif, jadi tidak bisa dipilih sebagai {$what} kunjungan.");
        }

        if ($doctor !== null && $doctor->sim_service_unit_id !== $unit->id) {
            throw new BusinessRuleException("{$doctor->name} tidak bertugas di {$unit->name}.");
        }

        $active = $patient->visits()
            ->where('sim_service_unit_id', $unit->id)
            ->whereIn('status', VisitStatus::activeValues())
            ->first();

        if ($active !== null) {
            throw new BusinessRuleException("Pasien masih memiliki kunjungan aktif di {$unit->name} ({$active->visit_number}).");
        }

        return DB::transaction(function () use ($patient, $unit, $payer, $doctor, $schedule, $visitType) {
            if ($visitType === VisitType::Outpatient) {
                // Kunci jadwal poli ini selama transaksi agar dua petugas tidak melampaui kuota bersamaan.
                SimDoctorSchedule::query()->where('sim_service_unit_id', $unit->id)->lockForUpdate()->get(['id']);
                $schedule = $this->schedules->resolve($unit, $doctor, $schedule, now());
                $doctor = $schedule->doctor ?? $doctor;
            } else {
                $schedule = null;
            }

            $now = now();
            $workspace = $this->sim->workspace();

            $visit = SimVisit::query()->create([
                'visit_number' => $this->sim->numbers->visitNumber($workspace, $now),
                'sim_patient_id' => $patient->id,
                'sim_facility_id' => $unit->sim_facility_id,
                'sim_service_unit_id' => $unit->id,
                'doctor_id' => $doctor?->id,
                'sim_doctor_schedule_id' => $schedule?->id,
                'sim_payer_id' => $payer->id,
                'visit_type' => $visitType,
                'status' => VisitStatus::Waiting,
                'registered_at' => $now,
            ]);

            if ($visitType === VisitType::Outpatient) {
                SimQueueTicket::query()->create([
                    'sim_visit_id' => $visit->id,
                    'sim_service_unit_id' => $unit->id,
                    'queue_date' => $now->toDateString(),
                    'number' => $this->sim->numbers->queueNumber($workspace, $unit->code, $now),
                    'status' => QueueStatus::Waiting,
                ]);
            }

            $this->services->recordByCode($visit, ServiceCodes::REGISTRATION);
            $patient->recordFile?->update(['last_activity_at' => $now]);

            $this->sim->activity->log('visit_registered', "Kunjungan {$visit->visit_number} ({$patient->rm_number}) didaftarkan ke {$unit->name}", $visit);

            return $visit;
        });
    }
}
