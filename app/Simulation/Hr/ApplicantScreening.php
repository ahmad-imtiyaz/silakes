<?php

namespace App\Simulation\Hr;

use App\Enums\EducationLevel;
use App\Models\Simulation\SimApplicant;
use App\Models\Simulation\SimStaffRequest;

/**
 * Pencocokan syarat administrasi permintaan tenaga dengan data pelamar (rancangan 19, A. Rekrutmen):
 * pendidikan minimal, bidang pendidikan, STR profesi yang diminta, dan pengalaman minimal. Hasilnya hanya
 * bantuan; keputusan lolos/tidak lolos tetap diambil Bagian SDM (berbeda dari hasil pencocokan wajib beralasan).
 */
class ApplicantScreening
{
    /**
     * @return list<array{key: string, label: string, required: string, actual: string, ok: bool}>
     */
    public function checks(SimApplicant $applicant, SimStaffRequest $request): array
    {
        $requirements = (array) $request->requirements;
        $minimum = EducationLevel::tryFrom((string) ($requirements['education_level'] ?? '')) ?? EducationLevel::Diploma3;
        $checks = [[
            'key' => 'education_level',
            'label' => 'Pendidikan minimal',
            'required' => $minimum->label(),
            'actual' => $applicant->education_level->label(),
            'ok' => $applicant->education_level->meets($minimum),
        ]];

        $fields = array_values(array_filter((array) ($requirements['education_fields'] ?? [])));
        if ($fields !== []) {
            $accepted = array_map(fn (string $field) => mb_strtolower(trim($field)), $fields);
            $checks[] = [
                'key' => 'education_field',
                'label' => 'Bidang pendidikan',
                'required' => implode(' atau ', $fields),
                'actual' => $applicant->education_field,
                'ok' => in_array(mb_strtolower(trim($applicant->education_field)), $accepted, true),
            ];
        }

        if ((bool) ($requirements['str_required'] ?? false)) {
            $str = $applicant->str_profession;
            $checks[] = [
                'key' => 'str',
                'label' => 'STR '.mb_strtolower($request->profession),
                'required' => 'Ada',
                'actual' => match (true) {
                    $str === null => 'Belum ada',
                    mb_strtolower($str) === mb_strtolower($request->profession) => 'Ada'.($applicant->str_number ? " ({$applicant->str_number})" : ''),
                    default => 'STR '.mb_strtolower($str).', bukan '.mb_strtolower($request->profession),
                },
                'ok' => $str !== null && mb_strtolower($str) === mb_strtolower($request->profession),
            ];
        }

        $years = (int) ($requirements['min_experience_years'] ?? 0);
        $checks[] = [
            'key' => 'experience',
            'label' => 'Pengalaman kerja',
            'required' => $years > 0 ? "Minimal {$years} tahun" : 'Tidak disyaratkan',
            'actual' => $applicant->experience_years.' tahun',
            'ok' => $applicant->experience_years >= $years,
        ];

        return $checks;
    }

    /**
     * @param  list<array{ok: bool}>  $checks
     */
    public function allMet(array $checks): bool
    {
        return collect($checks)->every(fn (array $check) => $check['ok']);
    }

    /**
     * Label syarat yang tidak terpenuhi.
     *
     * @param  list<array{label: string, ok: bool}>  $checks
     * @return list<string>
     */
    public function unmet(array $checks): array
    {
        return array_values(array_map(fn (array $check) => $check['label'], array_filter($checks, fn (array $check) => ! $check['ok'])));
    }
}
