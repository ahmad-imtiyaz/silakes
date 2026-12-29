<?php

namespace App\Actions\Simulation\Hr;

use App\Enums\ApplicantAdminStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimApplicant;
use App\Models\Simulation\SimStaffRequest;
use App\Simulation\Hr\ApplicantScreening;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Bagian SDM memutuskan seleksi administrasi satu pelamar (rancangan 19 A). Pencocokan syarat dibekukan
 * di lamaran. Keputusan yang berbeda dari hasil pencocokan (lolos padahal ada syarat ✗, atau tidak lolos
 * padahal semua ✓) tidak diblokir tetapi wajib beralasan; ketepatannya dinilai lewat kunci jawaban.
 * Keputusan boleh diubah selama lowongan masih dibuka.
 */
class ScreenApplicant
{
    public function __construct(private SimContext $sim, private ApplicantScreening $screening) {}

    public function handle(SimApplicant $applicant, bool $passed, ?string $note = null): SimApplicant
    {
        $this->sim->authorize(SimAbility::ManageRecruitment);
        $this->sim->assertInWorkspace($applicant);
        $note = HrRules::text($note);

        return DB::transaction(function () use ($applicant, $passed, $note): SimApplicant {
            $request = SimStaffRequest::query()->lockForUpdate()->findOrFail($applicant->sim_staff_request_id);
            $applicant = SimApplicant::query()->lockForUpdate()->findOrFail($applicant->id);

            if (! $request->isOpen()) {
                throw new BusinessRuleException("Lowongan {$request->request_number} tidak sedang dibuka ({$request->status->label()}); seleksi administrasi tidak bisa diubah.");
            }

            $checks = $this->screening->checks($applicant, $request);
            $allMet = $this->screening->allMet($checks);

            if ($passed !== $allMet && ($note === null || mb_strlen($note) < 5)) {
                throw new BusinessRuleException($passed
                    ? 'Syarat yang tidak terpenuhi: '.implode(', ', $this->screening->unmet($checks)).'. Tulis alasan menyatakan lolos (minimal 5 karakter).'
                    : 'Semua syarat administrasi terpenuhi. Tulis alasan menyatakan tidak lolos (minimal 5 karakter).');
            }

            $applicant->update([
                'admin_status' => $passed ? ApplicantAdminStatus::Passed : ApplicantAdminStatus::Failed,
                'admin_checks' => $checks,
                'admin_note' => $note,
                'screened_by' => auth()->id(),
                'screened_at' => now(),
            ]);

            $this->sim->activity->log('applicant_screened', "Seleksi administrasi {$applicant->applicant_code} {$applicant->name}: ".($passed ? 'lolos' : 'tidak lolos')." ({$request->request_number})",
                $applicant, ['passed' => $passed, 'unmet' => $this->screening->unmet($checks)], $note);

            return $applicant;
        });
    }
}
