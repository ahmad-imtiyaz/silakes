<?php

namespace App\Grading;

use App\Enums\ApplicantAdminStatus;
use App\Enums\ApplicantDecision;
use App\Enums\CredentialKind;
use App\Enums\CredentialStatus;
use App\Enums\EmploymentEndingStatus;
use App\Enums\OrientationStatus;
use App\Enums\PerformanceReviewStatus;
use App\Enums\StaffRequestStatus;
use App\Enums\TrainingResult;
use App\Enums\TrainingStatus;
use App\Enums\TransferStatus;
use App\Models\Simulation\SimApplicant;
use App\Models\Simulation\SimCredential;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimEmployeeTransfer;
use App\Models\Simulation\SimEmploymentEnding;
use App\Models\Simulation\SimOrientation;
use App\Models\Simulation\SimPerformanceReview;
use App\Models\Simulation\SimServiceUnit;
use App\Models\Simulation\SimStaffRequest;
use App\Models\Simulation\SimTraining;
use Carbon\CarbonImmutable;

/**
 * Baris kunci jawaban pengembangan U-05A (rancangan 19 "Bukti praktik buatan sendiri"): rekrutmen dari ABK,
 * jebakan pelamar tidak memenuhi syarat, orientasi, pelatihan BTCLS, kredensial, rekredensial, penilaian kinerja,
 * mutasi, dan akhir masa kerja. Semua kasus dan angka buatan sendiri; "hari ke-n" dihitung dari tanggal muat.
 */
final class HrLifecycleAnswerChecks
{
    public function __construct(private CarbonImmutable $loadedOn) {}

    /**
     * @param  array<string, mixed>  $expected  expected_results['U-05A']
     * @param  array<string, array<string, mixed>>  $traps
     * @return list<array{key: string, unit: string, title: string, expected: string, actual: string, status: string}>
     */
    public function rows(array $expected, array $traps): array
    {
        $rows = [];

        if (is_array($expected['recruitment'] ?? null)) {
            $rows[] = $this->recruitmentCheck($expected['recruitment']);
        }

        if (isset($traps['ineligible_applicant'])) {
            $rows[] = $this->ineligibleApplicantCheck($traps['ineligible_applicant']);
        }

        foreach ([
            'orientation' => $this->orientationCheck(...),
            'training' => $this->trainingCheck(...),
            'credential' => $this->credentialCheck(...),
            'recredential' => $this->recredentialCheck(...),
            'performance' => $this->performanceCheck(...),
            'transfer' => $this->transferCheck(...),
            'ending' => $this->endingCheck(...),
        ] as $key => $check) {
            if (is_array($expected[$key] ?? null)) {
                $rows[] = $check($expected[$key]);
            }
        }

        return $rows;
    }

    /**
     * @param  array<string, mixed>  $expected
     * @return array{key: string, unit: string, title: string, expected: string, actual: string, status: string}
     */
    private function recruitmentCheck(array $expected): array
    {
        $unit = SimServiceUnit::query()->where('code', (string) ($expected['unit'] ?? ''))->first();
        $position = (string) ($expected['position'] ?? '');
        $accepted = array_values((array) ($expected['accepted'] ?? []));
        sort($accepted);

        $requests = SimStaffRequest::query()->with('applicants')
            ->where('sim_service_unit_id', $unit->id ?? 0)->where('position', $position)
            ->orderByDesc('id')->get();
        $done = $requests->first(fn (SimStaffRequest $request) => $request->status === StaffRequestStatus::Completed);
        $latest = $done ?? $requests->first();

        $codes = $done?->applicants->where('decision', ApplicantDecision::Accepted)->pluck('applicant_code')->sort()->values()->all() ?? [];
        $reserve = $done?->applicants->where('decision', ApplicantDecision::Reserve)->pluck('applicant_code')->sort()->values()->all() ?? [];

        return $this->row('u05a.recruitment', "Rekrutmen {$position} ".($unit->name ?? '').' dari lembar ABK',
            "Permintaan {$expected['quantity']} orang disetujui → diterima ".implode(' & ', $accepted).', cadangan '.implode(', ', (array) ($expected['reserve'] ?? [])).'; pegawai baru aktif',
            match (true) {
                $done !== null => "{$done->request_number}: diterima ".($codes === [] ? 'tidak ada' : implode(' & ', $codes)).($reserve !== [] ? ', cadangan '.implode(', ', $reserve) : ''),
                $latest !== null => "{$latest->request_number} {$latest->status->label()}",
                default => 'Belum ada permintaan tenaga',
            },
            match (true) {
                $done === null => 'pending',
                $codes === $accepted => 'match',
                default => 'mismatch',
            });
    }

    /**
     * @param  array<string, mixed>  $trap
     * @return array{key: string, unit: string, title: string, expected: string, actual: string, status: string}
     */
    private function ineligibleApplicantCheck(array $trap): array
    {
        $codes = array_values((array) ($trap['applicants'] ?? []));
        $applicants = SimApplicant::query()->whereIn('applicant_code', $codes)->orderBy('applicant_code')->get();
        $screened = $applicants->filter(fn (SimApplicant $applicant) => $applicant->admin_status !== ApplicantAdminStatus::Pending);

        return $this->row('trap.ineligible_applicant', 'Jebakan: pelamar tanpa STR dan berijazah bidang lain ('.implode(', ', $codes).')',
            'Tidak lolos seleksi administrasi dan tidak diterima',
            $applicants->isEmpty()
                ? 'Lowongan belum dibuka (lamaran belum masuk)'
                : $applicants->map(fn (SimApplicant $applicant) => "{$applicant->applicant_code}: {$applicant->admin_status->label()}".($applicant->decision ? ', '.$applicant->decision->label() : ''))->implode('; '),
            match (true) {
                $applicants->contains(fn (SimApplicant $applicant) => $applicant->decision === ApplicantDecision::Accepted) => 'mismatch',
                $applicants->contains(fn (SimApplicant $applicant) => $applicant->admin_status === ApplicantAdminStatus::Passed) => 'mismatch',
                $applicants->isNotEmpty() && $screened->count() === $applicants->count() => 'match',
                default => 'pending',
            });
    }

    /**
     * @param  array<string, mixed>  $expected
     * @return array{key: string, unit: string, title: string, expected: string, actual: string, status: string}
     */
    private function orientationCheck(array $expected): array
    {
        $orientation = SimOrientation::query()->with(['employee', 'items', 'mentor'])->where('orientation_number', (string) ($expected['orientation_number'] ?? ''))->first();
        $done = $orientation?->items->whereNotNull('done_at')->count() ?? 0;
        $total = $orientation?->items->count() ?? 0;

        return $this->row('u05a.orientation', 'Orientasi '.($expected['orientation_number'] ?? '').' '.($orientation->employee->name ?? $expected['employee_number'] ?? ''),
            'Pendamping ditunjuk, semua kegiatan dicentang, dinyatakan layak bekerja mandiri',
            match (true) {
                $orientation === null => 'Program orientasi tidak ditemukan',
                $orientation->status === OrientationStatus::Completed => "Selesai {$done}/{$total} kegiatan, pendamping ".($orientation->mentor->name ?? '–'),
                default => "Berjalan {$done}/{$total} kegiatan".($orientation->mentor ? ', pendamping '.$orientation->mentor->name : ', pendamping belum ditunjuk'),
            },
            $orientation?->status === OrientationStatus::Completed ? 'match' : 'pending');
    }

    /**
     * @param  array<string, mixed>  $expected
     * @return array{key: string, unit: string, title: string, expected: string, actual: string, status: string}
     */
    private function trainingCheck(array $expected): array
    {
        $topic = (string) ($expected['topic'] ?? '');
        $numbers = array_values((array) ($expected['employees'] ?? []));
        $employees = SimEmployee::withTrashed()->whereIn('employee_number', $numbers)->pluck('id', 'employee_number');

        $trainings = SimTraining::query()->with(['participants.employee', 'participants.certificate'])
            ->where('is_history', false)
            ->where(fn ($q) => $q->where('title', 'like', "%{$topic}%")->orWhere('certificate_name', 'like', "%{$topic}%"))
            ->orderByDesc('id')->get();
        $completed = $trainings->first(fn (SimTraining $training) => $training->status === TrainingStatus::Completed);
        $latest = $completed ?? $trainings->first();

        $passed = $completed?->participants
            ->filter(fn ($participant) => $participant->result === TrainingResult::Passed && $participant->certificate !== null && $employees->contains($participant->sim_employee_id))
            ->map(fn ($participant) => $participant->employee->employee_number)->sort()->values()->all() ?? [];
        $wanted = $numbers;
        sort($wanted);

        return $this->row('u05a.training', "Pelatihan {$topic} untuk kebutuhan P-1 (".implode(' & ', $numbers).')',
            "Disetujui, {$expected['hours']} JPL, ".implode(' & ', $numbers)." lulus; sertifikat {$topic} baru (berlaku {$expected['valid_years']} tahun) terverifikasi di register dokumen",
            match (true) {
                $completed !== null => "{$completed->training_number}: lulus bersertifikat ".($passed === [] ? 'tidak ada' : implode(' & ', $passed)).' · '.angka((float) $completed->hours, 1).' JPL',
                $latest !== null => "{$latest->training_number} {$latest->status->label()}",
                default => 'Belum ada kegiatan pelatihan',
            },
            match (true) {
                $completed === null => 'pending',
                $passed === $wanted => 'match',
                default => 'mismatch',
            });
    }

    /**
     * @param  array<string, mixed>  $expected
     * @return array{key: string, unit: string, title: string, expected: string, actual: string, status: string}
     */
    private function credentialCheck(array $expected): array
    {
        $employee = SimEmployee::withTrashed()->where('employee_number', (string) ($expected['employee_number'] ?? ''))->first();
        $files = SimCredential::query()->where('sim_employee_id', $employee->id ?? 0)->where('is_history', false)->orderByDesc('id')->get();
        $established = $files->first(fn (SimCredential $credential) => in_array($credential->status, [CredentialStatus::Established, CredentialStatus::Superseded], true));
        $latest = $established ?? $files->first();

        return $this->row('u05a.credential', 'Kredensial '.($employee->name ?? '').' ('.($expected['employee_number'] ?? '').')',
            'Dokumen izin diverifikasi → KR-1 lolos → rekomendasi Kepala Unit → SPK ditetapkan; sesudahnya sah dijadwalkan',
            match (true) {
                $established !== null => "{$established->credential_number}: SPK {$established->spk_number} berlaku sampai ".$established->effectiveUntil()?->translatedFormat('d M Y'),
                $latest !== null => "{$latest->credential_number} {$latest->status->label()}",
                default => 'Belum ada berkas kredensial',
            },
            $established !== null ? 'match' : 'pending');
    }

    /**
     * @param  array<string, mixed>  $expected
     * @return array{key: string, unit: string, title: string, expected: string, actual: string, status: string}
     */
    private function recredentialCheck(array $expected): array
    {
        $employee = SimEmployee::withTrashed()->where('employee_number', (string) ($expected['employee_number'] ?? ''))->first();
        $all = SimCredential::query()->where('sim_employee_id', $employee->id ?? 0)->orderByDesc('id')->get();
        $files = $all->where('is_history', false)->where('kind', CredentialKind::Recredential);
        $established = $files->first(fn (SimCredential $credential) => in_array($credential->status, [CredentialStatus::Established, CredentialStatus::Superseded], true));
        $latest = $established ?? $files->first();
        $old = $all->first(fn (SimCredential $credential) => $credential->is_history && $credential->status === CredentialStatus::Superseded);

        return $this->row('u05a.recredential', 'Rekredensial '.($employee->name ?? '').' (SPK berakhir '.($expected['expires_in_days'] ?? '').' hari lagi)',
            'SPK baru ditetapkan berlaku 3 tahun; SPK lama berstatus digantikan',
            match (true) {
                $established !== null => "SPK baru {$established->spk_number} s.d. ".$established->valid_until?->translatedFormat('d M Y').($old ? "; {$old->spk_number} digantikan" : ''),
                $latest !== null => "{$latest->credential_number} {$latest->status->label()}",
                default => 'Belum ada berkas rekredensial',
            },
            match (true) {
                $established === null => 'pending',
                $old !== null => 'match',
                default => 'mismatch',
            });
    }

    /**
     * @param  array<string, mixed>  $expected
     * @return array{key: string, unit: string, title: string, expected: string, actual: string, status: string}
     */
    private function performanceCheck(array $expected): array
    {
        $employee = SimEmployee::withTrashed()->where('employee_number', (string) ($expected['employee_number'] ?? ''))->first();
        $reviews = SimPerformanceReview::query()->with('goals')->where('sim_employee_id', $employee->id ?? 0)->orderByDesc('id')->get();
        $final = $reviews->first(fn (SimPerformanceReview $review) => $review->status === PerformanceReviewStatus::Finalized);
        $latest = $final ?? $reviews->first();

        $components = collect((array) ($final?->components ?? []))->keyBy('code');
        $goalScore = $components->get('S')['score'] ?? null;
        $recomputed = $components->sum(fn (array $component) => $component['score'] !== null && $component['effective_weight'] !== null ? (float) $component['score'] * (float) $component['effective_weight'] / 100 : 0.0);
        $consistent = $final !== null && abs($recomputed - (float) $final->score) < 0.02;
        $goalsMatch = $goalScore !== null && abs((float) $goalScore - (float) ($expected['goal_score'] ?? 0)) < 0.01;

        $describe = fn (SimPerformanceReview $review) => "{$review->review_number}: ".angka((float) $review->score, 2).' '.($review->rating?->label() ?? '')
            .' ('.$components->map(fn (array $component) => $component['code'].' '.($component['score'] !== null ? angka((float) $component['score'], 2) : '–'))->implode(', ').')';

        return $this->row('u05a.performance', 'Penilaian kinerja '.($employee->name ?? '').' ('.($expected['employee_number'] ?? '').')',
            'S = '.angka((float) ($expected['goal_score'] ?? 0)).' (sasaran '.collect((array) ($expected['goals'] ?? []))->map(fn ($goal) => implode('/', (array) $goal))->implode(' & ')
                .'); H, L, D dari data aplikasi; nilai = Σ skor × bobot efektif (bila dimuat 15 Feb 2027: '.angka((float) ($expected['score'] ?? 0), 2).' Sangat baik); ditetapkan Bagian SDM',
            match (true) {
                $final !== null => $describe($final),
                $latest !== null => "{$latest->review_number} {$latest->status->label()}",
                default => 'Belum ada penilaian kinerja',
            },
            match (true) {
                $final === null => 'pending',
                $consistent && $goalsMatch => 'match',
                $consistent => 'manual',
                default => 'mismatch',
            });
    }

    /**
     * @param  array<string, mixed>  $expected
     * @return array{key: string, unit: string, title: string, expected: string, actual: string, status: string}
     */
    private function transferCheck(array $expected): array
    {
        $employee = SimEmployee::withTrashed()->where('employee_number', (string) ($expected['employee_number'] ?? ''))->first();
        $unit = SimServiceUnit::query()->where('code', (string) ($expected['to_unit'] ?? ''))->first();
        $date = $this->loadedOn->addDays((int) ($expected['effective_day'] ?? 0));
        $released = (int) ($expected['released_shifts'] ?? 0);

        $transfers = SimEmployeeTransfer::query()->with('toUnit')->where('sim_employee_id', $employee->id ?? 0)->orderByDesc('id')->get();
        $done = $transfers->first(fn (SimEmployeeTransfer $transfer) => in_array($transfer->status, [TransferStatus::Established, TransferStatus::Applied], true));
        $latest = $done ?? $transfers->first();

        return $this->row('u05a.transfer', 'Rotasi '.($employee->name ?? '').' ke '.($unit->name ?? ($expected['to_unit'] ?? '')),
            'Ditetapkan efektif '.$date->translatedFormat('d M Y')."; {$released} shift unit asal sejak tanggal itu perlu pengganti",
            match (true) {
                $done !== null => "{$done->transfer_number}: ke ".($done->toUnit->name ?? '–').', efektif '.$done->effective_on->translatedFormat('d M Y').", {$done->released_shifts} shift dilepas",
                $latest !== null => "{$latest->transfer_number} {$latest->status->label()}",
                default => 'Belum ada mutasi',
            },
            match (true) {
                $done === null => 'pending',
                $done->to_unit_id === $unit?->id && $done->effective_on->isSameDay($date) && $done->released_shifts === $released => 'match',
                $done->to_unit_id === $unit?->id => 'manual',
                default => 'mismatch',
            });
    }

    /**
     * @param  array<string, mixed>  $expected
     * @return array{key: string, unit: string, title: string, expected: string, actual: string, status: string}
     */
    private function endingCheck(array $expected): array
    {
        $employee = SimEmployee::withTrashed()->where('employee_number', (string) ($expected['employee_number'] ?? ''))->first();
        $date = $this->loadedOn->addDays((int) ($expected['last_day'] ?? 0));
        $released = (int) ($expected['released_shifts'] ?? 0);

        $endings = SimEmploymentEnding::query()->where('sim_employee_id', $employee->id ?? 0)->orderByDesc('id')->get();
        $done = $endings->first(fn (SimEmploymentEnding $ending) => $ending->isEstablished());
        $latest = $done ?? $endings->first();

        return $this->row('u05a.ending', 'Pengunduran diri '.($employee->name ?? '').' ('.($expected['employee_number'] ?? '').')',
            'Hari kerja terakhir '.$date->translatedFormat('d M Y')." (pemberitahuan < 30 hari); {$released} shift sesudahnya perlu pengganti; lembur ".($expected['overtime'] ?? '').' masuk rekap RLB- sebelum penyelesaian hak; SKK- terbit',
            match (true) {
                $done !== null => "{$done->ending_number}: hari terakhir ".$done->last_working_day->translatedFormat('d M Y').", {$done->released_shifts} shift dilepas, "
                    .($done->certificate_number ? "SKK {$done->certificate_number} terbit" : 'daftar periksa '.collect((array) $done->checklist)->whereNotNull('done_at')->count().'/'.count((array) $done->checklist)),
                $latest !== null => "{$latest->ending_number} {$latest->status->label()}",
                default => 'Belum ada pengajuan',
            },
            match (true) {
                $done === null || $done->status !== EmploymentEndingStatus::Completed => 'pending',
                $done->last_working_day->isSameDay($date) && $done->released_shifts === $released => 'match',
                default => 'manual',
            });
    }

    /**
     * @return array{key: string, unit: string, title: string, expected: string, actual: string, status: string}
     */
    private function row(string $key, string $title, string $expected, string $actual, string $status): array
    {
        return ['key' => $key, 'unit' => 'U-05A', 'title' => $title, 'expected' => $expected, 'actual' => $actual, 'status' => $status];
    }
}
