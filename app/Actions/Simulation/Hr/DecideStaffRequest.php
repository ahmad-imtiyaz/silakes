<?php

namespace App\Actions\Simulation\Hr;

use App\Enums\ApplicantAdminStatus;
use App\Enums\EducationLevel;
use App\Enums\SimAbility;
use App\Enums\StaffRequestStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimApplicant;
use App\Models\Simulation\SimStaffRequest;
use App\Simulation\Hr\HrDevelopmentSettings;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Pimpinan menyetujui atau menolak permintaan tenaga (✅ Keputusan 1). Saat disetujui, lowongan dibuka
 * dan lamaran fiktif paket untuk profesi itu otomatis tercatat beserta nilai tes tertulis tiruannya
 * (lamaran tidak diketik mahasiswa; satu lamaran paket hanya masuk ke satu permintaan per workspace).
 */
class DecideStaffRequest
{
    public function __construct(private SimContext $sim) {}

    public function approve(SimStaffRequest $request, ?string $note = null): SimStaffRequest
    {
        return $this->decide($request, true, HrRules::text($note));
    }

    public function reject(SimStaffRequest $request, ?string $reason): SimStaffRequest
    {
        return $this->decide($request, false, HrRules::reason($reason, 'penolakan'));
    }

    private function decide(SimStaffRequest $request, bool $approved, ?string $note): SimStaffRequest
    {
        $this->sim->authorize(SimAbility::ApproveHrDecisions);
        $this->sim->assertInWorkspace($request);

        return DB::transaction(function () use ($request, $approved, $note): SimStaffRequest {
            $request = SimStaffRequest::query()->with('serviceUnit')->lockForUpdate()->findOrFail($request->id);

            if ($request->status !== StaffRequestStatus::Submitted) {
                throw new BusinessRuleException("Permintaan tenaga {$request->request_number} sudah {$request->status->label()}; keputusan tidak diubah lagi.");
            }

            $request->update([
                'status' => $approved ? StaffRequestStatus::Open : StaffRequestStatus::Rejected,
                'decided_by' => auth()->id(),
                'decider_sim_role' => $this->sim->current->role()?->value,
                'decided_at' => now(),
                'decision_note' => $note,
                'opened_at' => $approved ? now() : null,
            ]);

            $codes = $approved ? $this->receiveApplications($request) : [];

            $this->sim->activity->log($approved ? 'staff_request_approved' : 'staff_request_rejected',
                ($approved ? 'Menyetujui' : 'Menolak')." permintaan tenaga {$request->request_number} ({$request->quantity} {$request->profession})"
                .($approved ? '; lowongan dibuka, '.count($codes).' lamaran masuk' : ''),
                $request, ['applicants' => $codes], $note);

            return $request;
        });
    }

    /**
     * @return list<string> kode lamaran yang masuk
     */
    private function receiveApplications(SimStaffRequest $request): array
    {
        $taken = SimApplicant::query()->pluck('applicant_code')->all();
        $codes = [];

        foreach (HrDevelopmentSettings::for($this->sim->workspace())->applicantsFor($request->profession) as $row) {
            $code = (string) ($row['code'] ?? '');
            $level = EducationLevel::tryFrom((string) ($row['education_level'] ?? ''));

            if ($code === '' || $level === null || in_array($code, $taken, true)) {
                continue;
            }

            SimApplicant::query()->create([
                'sim_staff_request_id' => $request->id,
                'applicant_code' => $code,
                'name' => (string) $row['name'],
                'sex' => $row['sex'] ?? null,
                'education_level' => $level,
                'education_field' => (string) ($row['education_field'] ?? ''),
                'str_profession' => $row['str_profession'] ?? null,
                'str_number' => $row['str_number'] ?? null,
                'experience_years' => (int) ($row['experience_years'] ?? 0),
                'profile_note' => $row['profile_note'] ?? null,
                'test_score' => (float) ($row['test_score'] ?? 0),
                'interview_brief' => $row['interview_brief'] ?? null,
                'applied_on' => now()->toDateString(),
                'admin_status' => ApplicantAdminStatus::Pending,
            ]);
            $codes[] = $code;
        }

        return $codes;
    }
}
