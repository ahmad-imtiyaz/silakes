<?php

namespace App\Livewire\Simulation\Hr;

use App\Actions\Simulation\Hr\CorrectAttendance;
use App\Actions\Simulation\Hr\ForwardOvertimeRecap;
use App\Enums\AttendanceStatus;
use App\Enums\HrRequestStatus;
use App\Enums\SimAbility;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Livewire\Simulation\Hr\Concerns\ManagesLeaveRequests;
use App\Livewire\Simulation\Hr\Concerns\ManagesOvertimeRequests;
use App\Models\Simulation\SimEmployeeAttendance;
use App\Models\Simulation\SimLeaveRequest;
use App\Models\Simulation\SimOvertimeRecap;
use App\Models\Simulation\SimOvertimeRequest;
use App\Models\Simulation\SimServiceUnit;
use App\Models\Simulation\SimShift;
use App\Models\SimWorkspace;
use App\Simulation\Hr\AttendanceBook;
use App\Simulation\Hr\AttendanceResult;
use App\Simulation\Hr\HrAccess;
use App\Simulation\Hr\HrReports;
use App\Simulation\Hr\HrSettings;
use App\Simulation\Hr\OvertimeRecapBuilder;
use Carbon\CarbonImmutable;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Menu "Kehadiran, Cuti & Lembur" (dokumen Bu Arum U-05A: "Cocokkan kehadiran dengan jadwal. Proses
 * pengajuan dan persetujuan cuti atau lembur. Simpan koreksi serta teruskan rekap disetujui ke keuangan."
 * Keluaran: "Rekap hadir, cuti, dan lembur").
 */
class AttendanceIndex extends Component
{
    use InteractsWithSimulation;
    use ManagesLeaveRequests;
    use ManagesOvertimeRequests;
    use WithPagination;

    public const TABS = [
        'kehadiran' => 'Kehadiran',
        'cuti' => 'Cuti',
        'lembur' => 'Lembur',
        'rekap' => 'Rekap & teruskan ke keuangan',
    ];

    /** Rentang kehadiran paling panjang yang ditampilkan sekaligus. */
    public const MAX_DAYS = 31;

    #[Url(as: 'tab')]
    public string $tab = 'kehadiran';

    #[Url(as: 'unit')]
    public string $unit = '';

    #[Url(as: 'mulai')]
    public string $from = '';

    #[Url(as: 'sampai')]
    public string $to = '';

    #[Url(as: 'status')]
    public string $status = '';

    #[Url(as: 'bulan')]
    public string $month = '';

    #[Url(as: 'cari')]
    public string $search = '';

    #[Locked]
    public ?int $correctAttendanceId = null;

    #[Locked]
    public ?int $manualShiftId = null;

    public string $clockIn = '';

    public string $clockOut = '';

    public string $correctionReason = '';

    public function mount(SimWorkspace $workspace): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        abort_unless(HrAccess::canOpenAttendance(), 403, 'Halaman ini untuk Bagian SDM, Kepala Unit, dan Pegawai (U-05A).');
        HrAccess::applyDueChanges();

        if (! array_key_exists($this->tab, self::TABS)) {
            $this->tab = 'kehadiran';
        }

        [$from, $to] = self::resolvePeriod($this->from, $this->to);
        $this->from = $from->toDateString();
        $this->to = $to->toDateString();
        $this->month = self::resolveMonth($this->month)->format('Y-m');
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['tab', 'unit', 'from', 'to', 'status', 'search'], true)) {
            $this->resetPage();
        }

        if ($property === 'tab') {
            $this->status = '';
        }
    }

    /**
     * Rentang kehadiran: bawaan 7 hari terakhir sampai hari ini; paling panjang 31 hari.
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    public static function resolvePeriod(string $from, string $to): array
    {
        $parse = fn (string $value) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1 ? (CarbonImmutable::createFromFormat('Y-m-d', $value) ?: null)?->startOfDay() : null;
        $end = $parse($to) ?? CarbonImmutable::today();
        $start = $parse($from) ?? $end->subDays(6);

        if ($start->gt($end)) {
            [$start, $end] = [$end, $start];
        }

        if ($start->diffInDays($end) >= self::MAX_DAYS) {
            $start = $end->subDays(self::MAX_DAYS - 1);
        }

        return [$start, $end];
    }

    /** Bulan rekap (Y-m), bawaan bulan berjalan. */
    public static function resolveMonth(string $value): CarbonImmutable
    {
        $date = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $value) === 1 ? CarbonImmutable::createFromFormat('Y-m-d', $value.'-01') : null;

        return ($date ?: CarbonImmutable::today())->startOfMonth()->startOfDay();
    }

    public function openCorrection(int $attendance): void
    {
        if (! HrAccess::allows(SimAbility::ManageAttendance)) {
            return;
        }

        $model = SimEmployeeAttendance::query()->findOrFail($attendance);
        $this->resetValidation();
        $this->correctAttendanceId = $model->id;
        $this->manualShiftId = null;
        $this->clockIn = $model->clock_in?->format('Y-m-d\TH:i') ?? '';
        $this->clockOut = $model->clock_out?->format('Y-m-d\TH:i') ?? '';
        $this->correctionReason = '';

        Flux::modal('attendance-form')->show();
    }

    public function openManual(int $shift): void
    {
        if (! HrAccess::allows(SimAbility::ManageAttendance)) {
            return;
        }

        $model = SimShift::query()->with('shiftType')->findOrFail($shift);
        [$start, $end] = $model->window();
        $this->resetValidation();
        $this->manualShiftId = $model->id;
        $this->correctAttendanceId = null;
        $this->clockIn = $start->format('Y-m-d\TH:i');
        $this->clockOut = $end->lte(now()) ? $end->format('Y-m-d\TH:i') : '';
        $this->correctionReason = '';

        Flux::modal('attendance-form')->show();
    }

    public function saveAttendance(CorrectAttendance $correct): void
    {
        $this->validate([
            'clockIn' => ['required', 'string'],
            'clockOut' => ['nullable', 'string'],
            'correctionReason' => ['required', 'string', 'max:500'],
        ], [], ['clockIn' => 'jam masuk', 'clockOut' => 'jam pulang', 'correctionReason' => 'alasan']);

        $result = $this->attempt(function () use ($correct) {
            if ($this->correctAttendanceId !== null) {
                return $correct->correct(SimEmployeeAttendance::query()->findOrFail($this->correctAttendanceId), $this->clockIn, $this->clockOut, $this->correctionReason);
            }

            return $correct->recordManual(SimShift::query()->findOrFail((int) $this->manualShiftId), $this->clockIn, $this->clockOut, $this->correctionReason);
        });

        if ($result instanceof SimEmployeeAttendance) {
            Flux::modal('attendance-form')->close();
            Flux::toast($this->correctAttendanceId !== null ? 'Presensi dikoreksi. Nilai sebelumnya tetap tersimpan.' : 'Kehadiran manual dicatat.', variant: 'success');
        }
    }

    public function openForward(): void
    {
        if (HrAccess::allows(SimAbility::ManageAttendance)) {
            Flux::modal('forward-recap')->show();
        }
    }

    public function forward(ForwardOvertimeRecap $forward): void
    {
        $recap = $this->attempt(fn () => $forward->handle($this->month));

        if ($recap instanceof SimOvertimeRecap) {
            Flux::modal('forward-recap')->close();
            Flux::toast("Rekap lembur {$recap->recap_number} diteruskan ke keuangan: ".angka($recap->total_hours).' jam, '.rupiah($recap->total_amount).'.', variant: 'success');
        }
    }

    public function render(AttendanceBook $book, HrReports $reports, OvertimeRecapBuilder $recaps): View
    {
        $settings = HrSettings::for($this->workspace);
        $unitId = ctype_digit($this->unit) ? (int) $this->unit : null;
        $term = mb_strtolower(trim($this->search));
        $matches = fn ($employee) => $term === '' || str_contains(mb_strtolower($employee->name.' '.$employee->employee_number), $term);
        $data = [];

        if ($this->tab === 'kehadiran') {
            [$from, $to] = self::resolvePeriod($this->from, $this->to);
            $all = collect($book->rows($from, $to, $settings, $unitId))
                ->filter(fn (AttendanceResult $row) => $matches($row->employee))
                ->sortBy(fn (AttendanceResult $row) => sprintf('%s|%03d|%s',
                    9_999_999_999 - ($row->shift->shift_date ?? $row->attendance?->work_date)?->getTimestamp(),
                    $row->shift->shiftType->position ?? 999,
                    $row->employee->employee_number))
                ->values();
            $filtered = $all->filter(fn (AttendanceResult $row) => match (true) {
                $this->status === '' => true,
                $this->status === 'tindak' => $row->needsCorrection(),
                default => $row->status->value === $this->status,
            })->values();
            $page = $this->getPage();

            $data = [
                'from' => $from,
                'to' => $to,
                'rows' => new LengthAwarePaginator($filtered->forPage($page, 25)->values(), $filtered->count(), 25, $page, ['path' => Paginator::resolveCurrentPath(), 'pageName' => 'page']),
                'counts' => [
                    'late' => $all->filter(fn (AttendanceResult $row) => $row->late)->count(),
                    'early' => $all->filter(fn (AttendanceResult $row) => $row->early)->count(),
                    'incomplete' => $all->filter(fn (AttendanceResult $row) => $row->incomplete)->count(),
                    'absent' => $all->where('status', AttendanceStatus::Absent)->count(),
                ],
                'statuses' => AttendanceStatus::cases(),
            ];
        } elseif ($this->tab === 'cuti' || $this->tab === 'lembur') {
            $model = $this->tab === 'cuti' ? SimLeaveRequest::class : SimOvertimeRequest::class;
            $dateColumn = $this->tab === 'cuti' ? 'start_date' : 'work_date';
            $query = $model::query()->with(['employee.serviceUnit', 'decider:id,name'])
                ->when($unitId !== null, fn ($q) => $q->whereHas('employee', fn ($e) => $e->withTrashed()->where('sim_service_unit_id', $unitId)))
                ->when($term !== '', fn ($q) => $q->whereHas('employee', fn ($e) => $e->withTrashed()->where(fn ($w) => $w->where('name', 'like', "%{$term}%")->orWhere('employee_number', 'like', "%{$term}%"))));

            $counts = (clone $query)->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

            $data = [
                'requests' => $query
                    ->when(HrRequestStatus::tryFrom($this->status) !== null, fn ($q) => $q->where('status', $this->status))
                    ->orderByRaw("case when status = 'submitted' then 0 else 1 end")
                    ->orderByDesc($dateColumn)->orderByDesc('id')
                    ->paginate(20),
                'requestCounts' => collect(HrRequestStatus::cases())->mapWithKeys(fn (HrRequestStatus $s) => [$s->value => (int) ($counts[$s->value] ?? 0)])->all(),
            ];

            if ($this->tab === 'lembur') {
                $data['requests']->getCollection()->loadMissing('recap');
            }
        } else {
            $month = self::resolveMonth($this->month);
            [$start, $end] = OvertimeRecapBuilder::monthRange($month);
            $pending = $recaps->pending($month);

            $data = [
                'monthStart' => $start,
                'monthEnd' => $end,
                'report' => $reports->attendance($start, $end, $settings, $unitId),
                'pending' => $pending,
                'pendingBreakdown' => $recaps->breakdown($pending),
                'canForwardMonth' => $start->lte(CarbonImmutable::today()),
                'forwarded' => SimOvertimeRecap::query()->with('forwarder:id,name')->orderByDesc('period')->orderByDesc('id')->get(),
            ];
        }

        if ($this->tab === 'rekap') {
            [$printFrom, $printTo] = OvertimeRecapBuilder::monthRange(self::resolveMonth($this->month));
        } else {
            [$printFrom, $printTo] = self::resolvePeriod($this->from, $this->to);
        }

        $correcting = $this->correctAttendanceId !== null ? SimEmployeeAttendance::query()->with(['employee', 'shift.shiftType'])->find($this->correctAttendanceId) : null;
        $manualShift = $this->manualShiftId !== null ? SimShift::query()->with(['employee', 'shiftType', 'serviceUnit'])->find($this->manualShiftId) : null;

        return $this->simView('livewire.simulation.hr.attendance-index', 'Kehadiran, Cuti & Lembur', [
            'tabs' => self::TABS,
            'printPeriod' => ['mulai' => $printFrom->toDateString(), 'sampai' => $printTo->toDateString()],
            'units' => SimServiceUnit::query()->whereHas('employees')->orderBy('code')->get(),
            'settings' => $settings,
            'canCorrect' => HrAccess::allows(SimAbility::ManageAttendance),
            'correcting' => $correcting,
            'manualShift' => $manualShift,
            'pendingCount' => [
                'leave' => SimLeaveRequest::query()->where('status', HrRequestStatus::Submitted->value)->count(),
                'overtime' => SimOvertimeRequest::query()->where('status', HrRequestStatus::Submitted->value)->count(),
            ],
            ...$data,
            ...$this->leaveFormData($settings),
            ...$this->overtimeFormData(),
        ]);
    }
}
