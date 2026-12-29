<?php

namespace App\Simulation\Hr;

use App\Enums\ApplicantAdminStatus;
use App\Enums\ApplicantDecision;
use App\Models\Simulation\SimApplicant;
use App\Models\Simulation\SimStaffRequest;
use Illuminate\Support\Collection;

/**
 * Nilai akhir dan peringkat seleksi (rancangan 19, A. Rekrutmen):
 * nilai akhir = tes × bobot tes + wawancara × bobot wawancara (2 desimal). Peringkat di antara pelamar
 * lolos administrasi dengan nilai akhir ≥ nilai minimal; bila sama: wawancara lebih tinggi → pengalaman lebih
 * lama → kode pelamar. Peringkat 1 sampai jumlah kebutuhan diterima, berikutnya cadangan, sisanya tidak diterima.
 */
class SelectionRanking
{
    public static function finalScore(float $test, float $interview, float $testWeight, float $interviewWeight): float
    {
        return round(($test * $testWeight + $interview * $interviewWeight) / 100, 2);
    }

    /**
     * Hasil per pelamar (id pelamar => hasil), memakai nilai yang tersimpan saat ini.
     *
     * @param  Collection<int, SimApplicant>  $applicants
     * @return array<int, array{final: ?float, rank: ?int, decision: ApplicantDecision, eligible: bool, reason: string}>
     */
    public function rank(SimStaffRequest $request, Collection $applicants): array
    {
        $results = [];
        $eligible = collect();

        foreach ($applicants as $applicant) {
            $final = $applicant->admin_status === ApplicantAdminStatus::Passed && $applicant->interview_score !== null
                ? self::finalScore($applicant->test_score, $applicant->interview_score, $request->test_weight, $request->interview_weight)
                : null;

            $reason = match (true) {
                $applicant->admin_status === ApplicantAdminStatus::Pending => 'Seleksi administrasi belum diputuskan',
                $applicant->admin_status === ApplicantAdminStatus::Failed => 'Tidak lolos seleksi administrasi',
                $final === null => 'Nilai wawancara belum diisi',
                $final < $request->pass_score => 'Nilai akhir di bawah nilai minimal '.angka($request->pass_score),
                default => '',
            };

            $results[$applicant->id] = ['final' => $final, 'rank' => null, 'decision' => ApplicantDecision::NotAccepted, 'eligible' => $reason === '', 'reason' => $reason];

            if ($reason === '') {
                $eligible->push($applicant);
            }
        }

        $sorted = $eligible->sort(function (SimApplicant $a, SimApplicant $b) use ($results): int {
            return [$results[$b->id]['final'], $b->interview_score, $b->experience_years, $a->applicant_code]
                <=> [$results[$a->id]['final'], $a->interview_score, $a->experience_years, $b->applicant_code];
        })->values();

        foreach ($sorted as $index => $applicant) {
            $rank = $index + 1;
            $results[$applicant->id]['rank'] = $rank;
            $results[$applicant->id]['decision'] = $rank <= $request->quantity ? ApplicantDecision::Accepted : ApplicantDecision::Reserve;
            $results[$applicant->id]['reason'] = $rank <= $request->quantity ? "Peringkat {$rank} dari kebutuhan {$request->quantity} orang" : "Peringkat {$rank}, melebihi kebutuhan {$request->quantity} orang";
        }

        return $results;
    }
}
