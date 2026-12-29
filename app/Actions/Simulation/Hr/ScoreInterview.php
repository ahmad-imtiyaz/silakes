<?php

namespace App\Actions\Simulation\Hr;

use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimApplicant;
use App\Models\Simulation\SimStaffRequest;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Kepala Unit mengisi nilai wawancara 0–100 untuk pelamar yang lolos seleksi administrasi (rancangan 19 A).
 * Nilai boleh diubah selama lowongan masih dibuka.
 */
class ScoreInterview
{
    public function __construct(private SimContext $sim) {}

    public function handle(SimApplicant $applicant, mixed $score, ?string $note = null): SimApplicant
    {
        $this->sim->authorize(SimAbility::InterviewApplicants);
        $this->sim->assertInWorkspace($applicant);
        $score = round(HrRules::number($score, 'Nilai wawancara', 0, 100), 2);

        return DB::transaction(function () use ($applicant, $score, $note): SimApplicant {
            $request = SimStaffRequest::query()->lockForUpdate()->findOrFail($applicant->sim_staff_request_id);
            $applicant = SimApplicant::query()->lockForUpdate()->findOrFail($applicant->id);

            if (! $request->isOpen()) {
                throw new BusinessRuleException("Lowongan {$request->request_number} tidak sedang dibuka ({$request->status->label()}); nilai wawancara tidak bisa diubah.");
            }

            if (! $applicant->passedAdministration()) {
                throw new BusinessRuleException("{$applicant->name} belum lolos seleksi administrasi; hanya pelamar yang lolos yang diwawancarai.");
            }

            $applicant->update([
                'interview_score' => $score,
                'interview_note' => HrRules::text($note),
                'interviewed_by' => auth()->id(),
                'interviewed_at' => now(),
            ]);

            $this->sim->activity->log('applicant_interviewed', "Mengisi nilai wawancara {$applicant->applicant_code} {$applicant->name}: ".angka($score)." ({$request->request_number})",
                $applicant, ['score' => $score]);

            return $applicant;
        });
    }
}
