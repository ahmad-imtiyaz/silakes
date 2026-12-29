<?php

namespace App\Simulation\Hr;

use App\Enums\AttendanceStatus;
use App\Enums\EmploymentEndingStatus;
use App\Enums\EmploymentType;
use App\Enums\HrRequestStatus;
use App\Enums\LeaveType;
use App\Enums\OrientationStatus;
use App\Enums\PerformanceRating;
use App\Enums\PerformanceReviewStatus;
use App\Enums\StaffRequestStatus;
use App\Enums\TransferStatus;
use App\Enums\VerificationStatus;
use App\Enums\WorkloadAnalysisStatus;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimEmployeeDocument;
use App\Models\Simulation\SimEmployeeTransfer;
use App\Models\Simulation\SimEmploymentEnding;
use App\Models\Simulation\SimLeaveRequest;
use App\Models\Simulation\SimOrientation;
use App\Models\Simulation\SimPerformanceReview;
use App\Models\Simulation\SimStaffRequest;
use App\Models\Simulation\SimWorkloadAnalysis;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Angka dasbor ketenagaan dan laporan SDM per periode (bulan), dari satu sumber
 * (dokumen Bu Arum: "Rekap sebaran pegawai, kebutuhan dan kekurangan tenaga, cuti, kehadiran, dan
 * dokumen yang memerlukan tindak lanjut"):
 * - sebaran pegawai aktif: unit × profesi dan jenis hubungan kerja (keadaan saat ini);
 * - kebutuhan vs tersedia: lembar ABK final terbaru per unit + profesi (angka yang dibekukan saat final),
 *   disandingkan dengan pegawai aktif saat ini; kekurangan = selisih negatif;
 * - cuti: pengajuan yang menyentuh bulan itu per status, dan hari cuti disetujui di dalam bulan itu;
 * - kehadiran: penugasan bulan itu yang shiftnya sudah selesai (hadir, terlambat, pulang cepat,
 *   presensi tidak lengkap, tidak hadir, cuti) dan persen hadir = hadir ÷ (jadwal − cuti);
 * - dokumen tindak lanjut (keadaan saat ini): kedaluwarsa, segera berakhir, menunggu verifikasi,
 *   pegawai dengan dokumen wajib belum ada;
 * - siklus pegawai (langkah 23-5, rancangan 19 "Tambahan di luar teks"): lowongan terbuka & pelamarnya, pegawai
 *   baru mulai kerja dalam bulan itu, masa orientasi, keadaan SPK, rata-rata jam pelatihan 12 bulan, sebaran predikat
 *   penilaian kinerja terakhir yang ditetapkan, mutasi berlaku dalam bulan itu, pegawai keluar (hari kerja terakhir
 *   dalam bulan itu), dan angka pergantian pegawai = keluar ÷ rata-rata pegawai aktif (awal + akhir bulan) × 100.
 */
class HrDashboard
{
    public function __construct(
        private AttendanceBook $attendance,
        private EmployeeDocuments $documents,
        private StaffCounter $staff,
        private Credentials $credentials,
        private TrainingHours $hours,
    ) {}

    /**
     * @return array{
     *     period: array{start: CarbonImmutable, end: CarbonImmutable},
     *     employees: array{active: int, inactive: int, units: list<array{unit: string, code: string, total: int, professions: array<string, int>}>, employment: array<string, int>},
     *     workforce: list<array{analysis: SimWorkloadAnalysis, unit: string, profession: string, required: int, available: int, current: int, gap: int}>,
     *     leave: array{submitted: int, approved: int, rejected: int, approved_days: int, by_type: array<string, int>},
     *     attendance: array{scheduled: int, present: int, late: int, early: int, incomplete: int, absent: int, on_leave: int, rate: ?float},
     *     documents: array{expired: int, expiring: int, pending: int, missing: int},
     *     lifecycle: array<string, mixed>
     * }
     */
    public function for(CarbonInterface $month, HrSettings $settings, ?CarbonInterface $now = null): array
    {
        $start = CarbonImmutable::parse($month->format('Y-m-01'));
        $end = $start->endOfMonth()->startOfDay();
        $now = CarbonImmutable::parse(($now ?? now())->toDateTimeString());

        return [
            'period' => ['start' => $start, 'end' => $end],
            'employees' => $this->employees(),
            'workforce' => $this->workforce(),
            'leave' => $this->leave($start, $end),
            'attendance' => $this->attendanceSummary($start, $end, $settings, $now),
            'documents' => $this->documentFollowUp($settings, $now),
            'lifecycle' => $this->lifecycle($start, $end, $settings, $now),
        ];
    }

    /**
     * Siklus pegawai per bulan (lihat docblock kelas). Pegawai aktif pada suatu tanggal = sudah mulai kerja, belum
     * melewati hari kerja terakhir akhir masa kerja yang ditetapkan, dan tidak dinonaktifkan tanpa akhir masa kerja.
     *
     * @return array{open_requests: int, applicants: int, new_hires: int, in_orientation: int, spk: array{valid: int, expiring: int, missing: int}, training_average: float, ratings: array<string, int>, transfers: int, leavers: int, active_start: int, active_end: int, turnover: ?float}
     */
    private function lifecycle(CarbonImmutable $start, CarbonImmutable $end, HrSettings $settings, CarbonImmutable $now): array
    {
        $employees = SimEmployee::query()->with('credentials')->get();
        $leftOn = SimEmploymentEnding::query()
            ->whereIn('status', [EmploymentEndingStatus::Established->value, EmploymentEndingStatus::Completed->value])
            ->get()->keyBy('sim_employee_id');

        $activeOn = fn (CarbonImmutable $day) => $employees->filter(function (SimEmployee $employee) use ($day, $leftOn): bool {
            if ($employee->started_on === null || $employee->started_on->gt($day)) {
                return false;
            }
            $ending = $leftOn->get($employee->id);
            if ($ending !== null) {
                return $ending->last_working_day->gte($day);
            }

            return $employee->is_active;
        })->count();

        $leavers = $leftOn->filter(fn (SimEmploymentEnding $ending) => $ending->last_working_day->betweenIncluded($start, $end))->count();
        $activeStart = $activeOn($start);
        $activeEnd = $activeOn($end);
        $average = ($activeStart + $activeEnd) / 2;

        $today = $now->startOfDay();
        $licensed = $employees->filter(fn (SimEmployee $employee) => $employee->is_active && $employee->started_on !== null && $employee->started_on->lte($today) && $settings->requiresLicense($employee->profession));
        $states = $licensed->map(fn (SimEmployee $employee) => $this->credentials->state($employee, $settings->reminderDays, $today));

        $hours = $this->hours->lastTwelveMonths($now);
        $working = $employees->filter(fn (SimEmployee $employee) => $employee->is_active && $employee->started_on !== null && $employee->started_on->lte($today));

        $latest = SimPerformanceReview::query()->where('status', PerformanceReviewStatus::Finalized->value)
            ->orderByDesc('period_end')->orderByDesc('id')->get()->unique('sim_employee_id');
        $ratings = [];
        foreach (PerformanceRating::cases() as $rating) {
            $ratings[$rating->label()] = $latest->filter(fn (SimPerformanceReview $review) => $review->rating === $rating)->count();
        }

        $open = SimStaffRequest::query()->whereIn('status', [StaffRequestStatus::Open->value, StaffRequestStatus::ResultSubmitted->value])->withCount('applicants')->get();

        return [
            'open_requests' => $open->count(),
            'applicants' => (int) $open->sum('applicants_count'),
            'new_hires' => $employees->filter(fn (SimEmployee $employee) => $employee->started_on !== null && $employee->started_on->betweenIncluded($start, $end))->count(),
            'in_orientation' => SimOrientation::query()->where('status', OrientationStatus::InProgress->value)->count(),
            'spk' => [
                'valid' => $states->filter(fn (SpkState $state) => $state === SpkState::Valid)->count(),
                'expiring' => $states->filter(fn (SpkState $state) => $state === SpkState::Expiring)->count(),
                'missing' => $states->filter(fn (SpkState $state) => in_array($state, [SpkState::Expired, SpkState::None], true))->count(),
            ],
            'training_average' => $working->isEmpty() ? 0.0 : round($working->avg(fn (SimEmployee $employee) => (float) ($hours[$employee->id] ?? 0)), 1),
            'ratings' => $ratings,
            'transfers' => SimEmployeeTransfer::query()->whereIn('status', [TransferStatus::Established->value, TransferStatus::Applied->value])
                ->whereDate('effective_on', '>=', $start->toDateString())->whereDate('effective_on', '<=', $end->toDateString())->count(),
            'leavers' => $leavers,
            'active_start' => $activeStart,
            'active_end' => $activeEnd,
            'turnover' => $average > 0 ? round($leavers / $average * 100, 2) : null,
        ];
    }

    /**
     * @return array{active: int, inactive: int, units: list<array{unit: string, code: string, total: int, professions: array<string, int>}>, employment: array<string, int>}
     */
    private function employees(): array
    {
        $employees = SimEmployee::query()->with('serviceUnit')->get();
        $active = $employees->where('is_active', true);

        $units = $active
            ->groupBy(fn (SimEmployee $employee) => $employee->serviceUnit->code ?? '-')
            ->sortKeys()
            ->map(function ($group, $code): array {
                $professions = [];
                foreach ($group as $employee) {
                    $professions[$employee->profession] = ($professions[$employee->profession] ?? 0) + 1;
                }
                ksort($professions);

                return ['unit' => (string) ($group->first()->serviceUnit->name ?? 'Tanpa unit'), 'code' => (string) $code, 'total' => $group->count(), 'professions' => $professions];
            })
            ->values()->all();

        $units = array_values($units);

        $employment = [];
        foreach (EmploymentType::cases() as $type) {
            $employment[$type->label()] = $active->filter(fn (SimEmployee $employee) => $employee->employment_type === $type)->count();
        }

        return ['active' => $active->count(), 'inactive' => $employees->count() - $active->count(), 'units' => $units, 'employment' => $employment];
    }

    /**
     * @return list<array{analysis: SimWorkloadAnalysis, unit: string, profession: string, required: int, available: int, current: int, gap: int}>
     */
    private function workforce(): array
    {
        return array_values(SimWorkloadAnalysis::query()
            ->with('serviceUnit')
            ->where('status', WorkloadAnalysisStatus::Final->value)
            ->orderByDesc('finalized_at')->orderByDesc('id')
            ->get()
            ->unique(fn (SimWorkloadAnalysis $analysis) => $analysis->sim_service_unit_id.'|'.$analysis->profession)
            ->sortBy(fn (SimWorkloadAnalysis $analysis) => $analysis->serviceUnit->code.'|'.$analysis->profession)
            ->map(function (SimWorkloadAnalysis $analysis): array {
                $required = (int) round((float) $analysis->required_staff);
                $available = (int) $analysis->available_staff;

                return [
                    'analysis' => $analysis,
                    'unit' => $analysis->serviceUnit->name,
                    'profession' => $analysis->profession,
                    'required' => $required,
                    'available' => $available,
                    'current' => $this->staff->available($analysis->sim_service_unit_id, $analysis->profession),
                    'gap' => $available - $required,
                ];
            })
            ->values()->all());
    }

    /**
     * @return array{submitted: int, approved: int, rejected: int, approved_days: int, by_type: array<string, int>}
     */
    private function leave(CarbonImmutable $start, CarbonImmutable $end): array
    {
        $leaves = SimLeaveRequest::query()
            ->whereDate('start_date', '<=', $end->toDateString())
            ->whereDate('end_date', '>=', $start->toDateString())
            ->get();

        $days = 0;
        $byType = array_fill_keys(array_map(fn (LeaveType $type) => $type->label(), LeaveType::cases()), 0);

        foreach ($leaves->where('status', HrRequestStatus::Approved) as $leave) {
            $from = CarbonImmutable::parse($leave->start_date->format('Y-m-d'))->max($start);
            $to = CarbonImmutable::parse($leave->end_date->format('Y-m-d'))->min($end);
            $inMonth = (int) $from->diffInDays($to) + 1;
            $days += $inMonth;
            $byType[$leave->leave_type->label()] += $inMonth;
        }

        return [
            'submitted' => $leaves->where('status', HrRequestStatus::Submitted)->count(),
            'approved' => $leaves->where('status', HrRequestStatus::Approved)->count(),
            'rejected' => $leaves->where('status', HrRequestStatus::Rejected)->count(),
            'approved_days' => $days,
            'by_type' => $byType,
        ];
    }

    /**
     * @return array{scheduled: int, present: int, late: int, early: int, incomplete: int, absent: int, on_leave: int, rate: ?float}
     */
    private function attendanceSummary(CarbonImmutable $start, CarbonImmutable $end, HrSettings $settings, CarbonImmutable $now): array
    {
        $summary = ['scheduled' => 0, 'present' => 0, 'late' => 0, 'early' => 0, 'incomplete' => 0, 'absent' => 0, 'on_leave' => 0, 'rate' => null];

        foreach ($this->attendance->rows($start, $end, $settings, now: $now) as $row) {
            if ($row->shift === null || $row->shift->window()[1]->gt($now)) {
                continue; // hadir di luar jadwal dan shift yang belum selesai tidak dihitung
            }

            $summary['scheduled']++;
            $summary['on_leave'] += $row->status === AttendanceStatus::OnLeave ? 1 : 0;
            $summary['present'] += $row->status->isPresent() ? 1 : 0;
            $summary['late'] += $row->late ? 1 : 0;
            $summary['early'] += $row->early ? 1 : 0;
            $summary['incomplete'] += $row->incomplete ? 1 : 0;
            $summary['absent'] += $row->status === AttendanceStatus::Absent ? 1 : 0;
        }

        $expected = $summary['scheduled'] - $summary['on_leave'];
        $summary['rate'] = $expected > 0 ? round($summary['present'] / $expected * 100, 1) : null;

        return $summary;
    }

    /**
     * @return array{expired: int, expiring: int, pending: int, missing: int}
     */
    private function documentFollowUp(HrSettings $settings, CarbonImmutable $now): array
    {
        $states = [];
        $reminders = $this->documents->reminders($settings->reminderDays, $now);
        foreach ($reminders as $document) {
            $states[] = $this->documents->dateState($document, $settings->reminderDays, $now);
        }

        $missing = SimEmployee::query()->where('is_active', true)->with('documents')->get()
            ->filter(fn (SimEmployee $employee) => $this->documents->missingRequired($employee, $settings) !== [])
            ->count();

        return [
            'expired' => count(array_filter($states, fn (DocumentState $state) => $state === DocumentState::Expired)),
            'expiring' => count(array_filter($states, fn (DocumentState $state) => $state === DocumentState::Expiring)),
            'pending' => SimEmployeeDocument::query()->where('verification_status', VerificationStatus::Pending->value)->count(),
            'missing' => $missing,
        ];
    }
}
