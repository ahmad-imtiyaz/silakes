<?php

namespace App\Simulation\Hr;

use App\Enums\EmployeeDocumentType;
use App\Enums\EmploymentType;
use App\Enums\VerificationStatus;
use App\Models\Simulation\SimApplicant;
use App\Models\Simulation\SimCostCenter;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimEmployeeDocument;
use App\Models\Simulation\SimStaffRequest;
use App\Models\SimWorkspace;
use App\Simulation\Payroll\PayrollSettings;
use Carbon\CarbonImmutable;

/**
 * Pelamar yang diterima menjadi pegawai baru saat hasil seleksi disetujui Pimpinan (rancangan 19, A):
 * nomor pegawai berikutnya, unit/profesi/jabatan dari permintaan tenaga, pusat biaya unit, hubungan kerja
 * Kontrak, tarif lembur profesi; ijazah & STR dari berkas lamaran belum diverifikasi, kontrak kerja baru
 * terverifikasi (berlaku sesuai lama kontrak latihan); program orientasi dibuat dari templat.
 */
class NewHireRegistrar
{
    public function __construct(private OrientationStarter $orientations) {}

    public function register(SimWorkspace $workspace, SimStaffRequest $request, SimApplicant $applicant, HrDevelopmentSettings $settings): SimEmployee
    {
        $startsOn = CarbonImmutable::instance($request->start_work_on)->startOfDay();
        $unit = $request->serviceUnit;

        $employee = SimEmployee::query()->create([
            'employee_number' => $this->nextNumber(),
            'name' => $applicant->name,
            'profession' => $request->profession,
            'position' => $request->position,
            'sim_facility_id' => $unit->sim_facility_id,
            'sim_service_unit_id' => $unit->id,
            'sim_cost_center_id' => SimCostCenter::query()->where('sim_service_unit_id', $unit->id)->where('is_active', true)->value('id'),
            'employment_type' => EmploymentType::Contract,
            'started_on' => $startsOn->toDateString(),
            'is_active' => true,
            'overtime_rate' => $settings->overtimeRate($request->profession),
            // Gaji fiktif dari tabel paket per profesi/jabatan (Tahap 3, rancangan 20 bagian E).
            ...PayrollSettings::for($workspace)->fieldsFor($request->profession, $request->position, EmploymentType::Contract),
        ]);

        $today = CarbonImmutable::today();
        $fromApplication = "Dicatat dari berkas lamaran {$applicant->applicant_code} ({$request->request_number}); perlu diverifikasi Bagian SDM.";

        SimEmployeeDocument::query()->create([
            'sim_employee_id' => $employee->id,
            'type' => EmployeeDocumentType::Diploma,
            'name' => 'Ijazah '.$applicant->educationLabel(),
            'number' => 'IJZ-FIKTIF/'.$applicant->applicant_code,
            'issued_on' => $applicant->applied_on->toDateString(),
            'verification_status' => VerificationStatus::Pending,
            'notes' => $fromApplication,
            'recorded_by' => auth()->id(),
        ]);

        if ($applicant->str_profession !== null) {
            SimEmployeeDocument::query()->create([
                'sim_employee_id' => $employee->id,
                'type' => EmployeeDocumentType::Str,
                'name' => 'STR',
                'number' => $applicant->str_number ?? 'STR-FIKTIF/'.$applicant->applicant_code,
                'issued_on' => $applicant->applied_on->toDateString(),
                'verification_status' => VerificationStatus::Pending,
                'notes' => $fromApplication,
                'recorded_by' => auth()->id(),
            ]);
        }

        SimEmployeeDocument::query()->create([
            'sim_employee_id' => $employee->id,
            'type' => EmployeeDocumentType::Contract,
            'name' => 'Kontrak kerja',
            'number' => "PKS-{$request->request_number}/".substr($employee->employee_number, -3),
            'issued_on' => $today->min($startsOn)->toDateString(),
            'expires_on' => $startsOn->addYears($settings->contractYears)->subDay()->toDateString(),
            'verification_status' => VerificationStatus::Verified,
            'recorded_by' => auth()->id(),
            'verified_by' => auth()->id(),
            'verified_at' => now(),
            'verification_note' => "Kontrak kerja pegawai baru hasil seleksi {$request->request_number} (simulasi).",
        ]);

        $this->orientations->start($workspace, $employee, $startsOn, $settings);
        $applicant->update(['sim_employee_id' => $employee->id]);

        return $employee;
    }

    /** Nomor pegawai berikutnya dengan pola paket (PGW-030, …), termasuk pegawai yang dihapus. */
    private function nextNumber(): string
    {
        $max = SimEmployee::withTrashed()
            ->where('employee_number', 'like', 'PGW-%')
            ->pluck('employee_number')
            ->map(fn (string $number) => preg_match('/^PGW-(\d+)$/', $number, $match) === 1 ? (int) $match[1] : 0)
            ->max() ?? 0;

        return 'PGW-'.str_pad((string) ($max + 1), 3, '0', STR_PAD_LEFT);
    }
}
