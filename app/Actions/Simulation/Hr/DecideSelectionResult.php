<?php

namespace App\Actions\Simulation\Hr;

use App\Enums\ApplicantDecision;
use App\Enums\SimAbility;
use App\Enums\StaffRequestStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimApplicant;
use App\Models\Simulation\SimStaffRequest;
use App\Simulation\Hr\HrDevelopmentSettings;
use App\Simulation\Hr\NewHireRegistrar;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Pimpinan menyetujui atau mengembalikan hasil seleksi (rancangan 19 A). Disetujui: setiap pelamar
 * diterima menjadi pegawai baru (kontrak, dokumen lamaran, program orientasi) dan permintaan selesai.
 * Dikembalikan (beralasan): lowongan dibuka lagi, nilai akhir dan peringkat yang dibekukan dikosongkan.
 */
class DecideSelectionResult
{
    public function __construct(private SimContext $sim, private NewHireRegistrar $registrar) {}

    public function approve(SimStaffRequest $request, ?string $note = null): SimStaffRequest
    {
        return $this->decide($request, true, HrRules::text($note));
    }

    public function reject(SimStaffRequest $request, ?string $reason): SimStaffRequest
    {
        return $this->decide($request, false, HrRules::reason($reason, 'pengembalian hasil seleksi'));
    }

    private function decide(SimStaffRequest $request, bool $approved, ?string $note): SimStaffRequest
    {
        $this->sim->authorize(SimAbility::ApproveHrDecisions);
        $this->sim->assertInWorkspace($request);

        return DB::transaction(function () use ($request, $approved, $note): SimStaffRequest {
            $request = SimStaffRequest::query()->with('serviceUnit')->lockForUpdate()->findOrFail($request->id);

            if ($request->status !== StaffRequestStatus::ResultSubmitted) {
                throw new BusinessRuleException("Hasil seleksi {$request->request_number} tidak sedang menunggu persetujuan ({$request->status->label()}).");
            }

            $applicants = SimApplicant::query()->where('sim_staff_request_id', $request->id)->orderBy('rank')->orderBy('applicant_code')->lockForUpdate()->get();
            $decision = [
                'result_decided_by' => auth()->id(),
                'result_decider_sim_role' => $this->sim->current->role()?->value,
                'result_decided_at' => now(),
                'result_note' => $note,
            ];

            if (! $approved) {
                foreach ($applicants as $applicant) {
                    $applicant->update(['final_score' => null, 'rank' => null, 'decision' => null]);
                }

                $request->update([...$decision, 'status' => StaffRequestStatus::Open, 'start_work_on' => null, 'result_submitted_by' => null, 'result_submitted_at' => null]);
                $this->sim->activity->log('selection_result_returned', "Mengembalikan hasil seleksi {$request->request_number}; lowongan dibuka lagi", $request, [], $note);

                return $request;
            }

            $settings = HrDevelopmentSettings::for($this->sim->workspace());
            $hired = [];

            foreach ($applicants->where('decision', ApplicantDecision::Accepted) as $applicant) {
                $employee = $this->registrar->register($this->sim->workspace(), $request, $applicant, $settings);
                $hired[$applicant->applicant_code] = $employee->employee_number;
                $this->sim->activity->log('new_hire_registered', "Pegawai baru {$employee->employee_number} {$employee->name} dari lamaran {$applicant->applicant_code} ({$request->request_number})", $employee, [
                    'applicant' => $applicant->applicant_code,
                    'staff_request' => $request->request_number,
                ]);
            }

            $request->update([...$decision, 'status' => StaffRequestStatus::Completed]);

            $this->sim->activity->log('selection_result_approved', "Menyetujui hasil seleksi {$request->request_number}: pegawai baru "
                .collect($hired)->map(fn (string $number, string $code) => "{$number} ({$code})")->implode(', '), $request, ['hired' => $hired], $note);

            return $request;
        });
    }
}
