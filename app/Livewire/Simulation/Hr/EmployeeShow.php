<?php

namespace App\Livewire\Simulation\Hr;

use App\Enums\EmploymentEndingStatus;
use App\Enums\JobDescriptionStatus;
use App\Enums\PayrollStatus;
use App\Enums\SimAbility;
use App\Enums\TransferStatus;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Livewire\Simulation\Hr\Concerns\ManagesEmployeeDocuments;
use App\Livewire\Simulation\Hr\Concerns\ManagesEmployeeForm;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimPayrollLine;
use App\Models\SimWorkspace;
use App\Simulation\CurrentWorkspace;
use App\Simulation\Hr\Credentials;
use App\Simulation\Hr\EmployeeDocuments;
use App\Simulation\Hr\HrAccess;
use App\Simulation\Hr\HrDevelopmentSettings;
use App\Simulation\Hr\HrSettings;
use App\Simulation\Hr\JobDescriptionState;
use App\Simulation\Hr\JobDescriptionVersions;
use App\Simulation\Hr\LeaveBalance;
use App\Simulation\Hr\TrainingHours;
use App\Simulation\Payroll\PayrollAccess;
use Carbon\CarbonInterface;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Detail satu pegawai: identitas & penempatan, pusat biaya, dokumen beserta keadaannya, dokumen wajib
 * yang belum ada, uraian jabatan yang berlaku untuk jabatannya, jadwal dinas 14 hari ke depan, serta
 * cuti dan lembur terakhir beserta sisa cuti tahunan. Sejak langkah 23-5 juga siklus pegawai (rancangan 19):
 * riwayat jabatan, orientasi, pelatihan & jam, SPK, penilaian kinerja, mutasi, dan akhir masa kerja.
 */
class EmployeeShow extends Component
{
    use InteractsWithSimulation;
    use ManagesEmployeeDocuments;
    use ManagesEmployeeForm;

    public const LIFECYCLE_TABS = [
        'jabatan' => 'Riwayat jabatan',
        'orientasi' => 'Orientasi',
        'pelatihan' => 'Pelatihan',
        'spk' => 'SPK',
        'kinerja' => 'Kinerja',
        'mutasi' => 'Mutasi & akhir masa kerja',
        'gaji' => 'Gaji',
    ];

    #[Locked]
    public int $employeeId;

    #[Url(as: 'siklus')]
    public string $lifecycleTab = 'jabatan';

    public function mount(SimWorkspace $workspace, int $employee): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        abort_unless(HrAccess::canOpen(), 403, 'Halaman ini untuk Bagian SDM dan Kepala Unit (U-05A).');
        HrAccess::applyDueChanges();

        $this->employeeId = SimEmployee::query()->findOrFail($employee)->id;

        if (! array_key_exists($this->lifecycleTab, self::LIFECYCLE_TABS)) {
            $this->lifecycleTab = 'jabatan';
        }
    }

    /**
     * Riwayat jabatan: mulai kerja, mutasi yang sudah berlaku/ditetapkan, lalu akhir masa kerja (rancangan 19 F).
     *
     * @return list<array{date: ?CarbonInterface, unit: ?string, position: ?string, note: string, number: ?string, route: ?array{0: string, 1: int}, pending: bool}>
     */
    public static function positionHistory(SimEmployee $employee): array
    {
        $transfers = $employee->transfers
            ->filter(fn ($transfer) => in_array($transfer->status, [TransferStatus::Established, TransferStatus::Applied], true))
            ->sortBy(fn ($transfer) => [$transfer->effective_on->timestamp, $transfer->id])
            ->values();
        $first = $transfers->first();

        $rows = [[
            'date' => $employee->started_on,
            'unit' => $first ? $first->fromUnit?->name : $employee->serviceUnit?->name,
            'position' => $first ? $first->from_position : $employee->position,
            'note' => $employee->applicant ? 'Mulai kerja (rekrutmen '.$employee->applicant->applicant_code.')' : 'Mulai kerja',
            'number' => null,
            'route' => null,
            'pending' => (bool) $employee->started_on?->isFuture(),
        ]];

        foreach ($transfers as $transfer) {
            $rows[] = [
                'date' => $transfer->effective_on,
                'unit' => $transfer->toUnit?->name,
                'position' => $transfer->to_position,
                'note' => $transfer->kind->label(),
                'number' => $transfer->transfer_number,
                'route' => ['sim.hr.transfer', $transfer->id],
                'pending' => $transfer->status === TransferStatus::Established,
            ];
        }

        $ending = $employee->employmentEndings->first(fn ($ending) => $ending->isEstablished());
        if ($ending !== null) {
            $rows[] = [
                'date' => $ending->last_working_day,
                'unit' => null,
                'position' => null,
                'note' => 'Hari kerja terakhir · '.$ending->kind->label(),
                'number' => $ending->ending_number,
                'route' => ['sim.hr.ending', $ending->id],
                'pending' => $ending->applied_at === null,
            ];
        }

        return $rows;
    }

    public function render(EmployeeDocuments $documents, JobDescriptionVersions $versions, LeaveBalance $balance, Credentials $credentials, TrainingHours $hours): View
    {
        $employee = SimEmployee::query()->with([
            'serviceUnit', 'costCenter',
            'documents' => fn ($q) => $q->with('verifier:id,name')->orderBy('type')->orderByDesc('issued_on')->orderByDesc('id'),
        ])->findOrFail($this->employeeId);
        $settings = HrSettings::for($this->workspace);

        $jobs = $employee->position !== null ? $versions->versionsOf($employee->position, $employee->sim_service_unit_id) : collect();
        $jobStates = $versions->states($jobs);
        $currentJob = $jobs->first(fn ($job) => ($jobStates[$job->id] ?? null) === JobDescriptionState::Current);

        // Angka gaji per orang hanya untuk Bagian SDM (pengubah) dan dosen (baca); keputusan user 30 Des 2026.
        $canSeeSalary = HrAccess::allows(SimAbility::ManageEmployees) || app(CurrentWorkspace::class)->isSupervisor();
        if ($this->lifecycleTab === 'gaji' && ! $canSeeSalary) {
            $this->lifecycleTab = 'jabatan';
        }

        return $this->simView('livewire.simulation.hr.employee-show', $employee->name, [
            'employee' => $employee,
            'documents' => $employee->documents,
            'states' => $documents->states($employee->documents, $settings->reminderDays),
            'missing' => $documents->missingRequired($employee, $settings),
            'required' => $settings->requiredDocuments($employee->profession, $employee->employment_type),
            'reminderDays' => $settings->reminderDays,
            'currentJob' => $currentJob,
            'openJob' => $jobs->first(fn ($job) => $job->status !== JobDescriptionStatus::Approved),
            'upcomingShifts' => $employee->shifts()->with(['shiftType', 'serviceUnit', 'leaveRequest'])
                ->whereDate('shift_date', '>=', today()->toDateString())->whereDate('shift_date', '<=', today()->addDays(13)->toDateString())
                ->orderBy('shift_date')->orderBy('id')->get(),
            'leaves' => $employee->leaveRequests()->orderByDesc('start_date')->orderByDesc('id')->limit(5)->get(),
            'overtimes' => $employee->overtimeRequests()->with('recap')->orderByDesc('work_date')->orderByDesc('id')->limit(5)->get(),
            'leaveRemaining' => $balance->remaining($employee, (int) now()->year, $settings),
            'annualLeaveDays' => $settings->annualLeaveDays,
            'canOpenSchedule' => HrAccess::canOpenSchedule(),
            'canOpenAttendance' => HrAccess::canOpenAttendance(),
            'lifecycleTabs' => $canSeeSalary ? self::LIFECYCLE_TABS : array_diff_key(self::LIFECYCLE_TABS, ['gaji' => true]),
            'canSeeSalary' => $canSeeSalary,
            'payrollLines' => $canSeeSalary
                ? SimPayrollLine::query()->with('payroll')->where('sim_employee_id', $employee->id)
                    ->whereHas('payroll', fn ($q) => $q->where('status', '!=', PayrollStatus::Cancelled->value))
                    ->get()->sortByDesc(fn (SimPayrollLine $line) => $line->payroll?->period?->timestamp ?? 0)->take(12)->values()
                : collect(),
            'canOpenPayroll' => PayrollAccess::canOpen(),
            'canOpenLifecycle' => HrAccess::canOpenLifecycle(),
            ...$this->lifecycleData($employee, $settings, $credentials, $hours),
            ...$this->employeeFormOptions(),
            ...$this->documentFormOptions(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function lifecycleData(SimEmployee $employee, HrSettings $settings, Credentials $credentials, TrainingHours $hours): array
    {
        $employee->load([
            'applicant', 'orientations.items', 'credentials',
            'trainingParticipations' => fn ($q) => $q->with('training'),
            'performanceReviews' => fn ($q) => $q->orderByDesc('period_end')->orderByDesc('id'),
            'transfers' => fn ($q) => $q->with(['fromUnit', 'toUnit'])->orderByDesc('effective_on')->orderByDesc('id'),
            'employmentEndings' => fn ($q) => $q->orderByDesc('id'),
        ]);

        /** @var Collection<int, mixed> $participations */
        $participations = $employee->trainingParticipations->sortByDesc(fn ($p) => $p->training?->ends_on?->timestamp ?? 0)->values();
        $locking = $employee->employmentEndings->first(fn ($ending) => in_array($ending->status, [EmploymentEndingStatus::Established, EmploymentEndingStatus::Completed], true));

        return [
            'positionHistory' => self::positionHistory($employee),
            'orientations' => $employee->orientations->sortByDesc('starts_on')->values(),
            'participations' => $participations,
            'trainingHours' => (float) ($hours->lastTwelveMonths()[$employee->id] ?? 0),
            'trainingTarget' => HrDevelopmentSettings::for($this->workspace)->trainingHoursTarget,
            'spkList' => $employee->credentials->sortByDesc(fn ($c) => [$c->valid_from?->timestamp ?? PHP_INT_MAX, $c->id])->values(),
            'spkState' => $settings->requiresLicense($employee->profession) ? $credentials->state($employee, $settings->reminderDays) : null,
            'reviews' => $employee->performanceReviews,
            'transfers' => $employee->transfers,
            'endings' => $employee->employmentEndings,
            'statusLockedBy' => $locking,
        ];
    }
}
