<?php

namespace App\Actions\Simulation\Hr;

use App\Enums\ApplicantAdminStatus;
use App\Enums\ApplicantDecision;
use App\Enums\SimAbility;
use App\Enums\StaffRequestStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimApplicant;
use App\Models\Simulation\SimStaffRequest;
use App\Simulation\Hr\HrDevelopmentSettings;
use App\Simulation\Hr\SelectionRanking;
use App\Simulation\SimContext;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Bagian SDM mengajukan hasil seleksi ke Pimpinan (rancangan 19 A): semua lamaran sudah diputuskan seleksi
 * administrasinya, semua yang lolos sudah diwawancarai, minimal satu pelamar diterima. Nilai akhir, peringkat,
 * dan keputusan (diterima/cadangan/tidak diterima) dibekukan; tanggal mulai kerja pegawai baru hari ini
 * sampai paling lambat 30 hari ke depan (angka latihan).
 */
class SubmitSelectionResult
{
    public function __construct(private SimContext $sim, private SelectionRanking $ranking) {}

    public function handle(SimStaffRequest $request, mixed $startWorkOn): SimStaffRequest
    {
        $this->sim->authorize(SimAbility::ManageRecruitment);
        $this->sim->assertInWorkspace($request);

        $settings = HrDevelopmentSettings::for($this->sim->workspace());
        $start = HrRules::date($startWorkOn, 'tanggal mulai kerja');
        $today = CarbonImmutable::today();

        if ($start->lt($today) || $start->gt($today->addDays($settings->maxStartDays))) {
            throw new BusinessRuleException("Tanggal mulai kerja paling cepat hari ini dan paling lambat {$settings->maxStartDays} hari ke depan.");
        }

        return DB::transaction(function () use ($request, $start): SimStaffRequest {
            $request = SimStaffRequest::query()->lockForUpdate()->findOrFail($request->id);
            $applicants = SimApplicant::query()->where('sim_staff_request_id', $request->id)->orderBy('applicant_code')->lockForUpdate()->get();

            if (! $request->isOpen()) {
                throw new BusinessRuleException("Lowongan {$request->request_number} tidak sedang dibuka ({$request->status->label()}).");
            }

            if ($applicants->isEmpty()) {
                throw new BusinessRuleException('Belum ada lamaran pada lowongan ini.');
            }

            $pending = $applicants->where('admin_status', ApplicantAdminStatus::Pending)->pluck('applicant_code');
            if ($pending->isNotEmpty()) {
                throw new BusinessRuleException('Seleksi administrasi belum diputuskan untuk: '.$pending->implode(', ').'.');
            }

            $noInterview = $applicants->filter(fn (SimApplicant $a) => $a->passedAdministration() && $a->interview_score === null)->pluck('applicant_code');
            if ($noInterview->isNotEmpty()) {
                throw new BusinessRuleException('Nilai wawancara belum diisi Kepala Unit untuk: '.$noInterview->implode(', ').'.');
            }

            $results = $this->ranking->rank($request, $applicants);
            $accepted = collect($results)->where('decision', ApplicantDecision::Accepted)->count();

            if ($accepted === 0) {
                throw new BusinessRuleException('Belum ada pelamar yang lolos administrasi dengan nilai akhir minimal '.angka($request->pass_score).'. Hasil seleksi tidak bisa diajukan.');
            }

            foreach ($applicants as $applicant) {
                $result = $results[$applicant->id];
                $applicant->update(['final_score' => $result['final'], 'rank' => $result['rank'], 'decision' => $result['decision']]);
            }

            $request->update([
                'status' => StaffRequestStatus::ResultSubmitted,
                'start_work_on' => $start->toDateString(),
                'result_submitted_by' => auth()->id(),
                'result_submitted_at' => now(),
            ]);

            $names = $applicants->filter(fn (SimApplicant $a) => $results[$a->id]['decision'] === ApplicantDecision::Accepted)->pluck('applicant_code')->implode(', ');
            $this->sim->activity->log('selection_result_submitted', "Mengajukan hasil seleksi {$request->request_number}: diterima {$names}, mulai kerja ".$start->translatedFormat('d M Y'),
                $request, ['accepted' => $accepted, 'results' => collect($results)->map(fn (array $r) => ['final' => $r['final'], 'rank' => $r['rank'], 'decision' => $r['decision']->value])->all()]);

            return $request;
        });
    }
}
