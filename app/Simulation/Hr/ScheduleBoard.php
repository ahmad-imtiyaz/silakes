<?php

namespace App\Simulation\Hr;

use App\Enums\EmployeeDocumentType;
use App\Enums\HrRequestStatus;
use App\Enums\ScheduleConflict;
use App\Enums\ShiftStatus;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimLeaveRequest;
use App\Models\Simulation\SimShift;
use App\Models\Simulation\SimShiftRequirement;
use App\Models\Simulation\SimShiftType;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Jadwal dinas satu rentang tanggal beserta aturan benturannya (rancangan 13, *Jadwal dan shift*):
 * - B-1 Waktu: pegawai punya penugasan lain (unit mana pun) yang jamnya tumpang tindih;
 * - B-2 Cuti: pegawai sedang cuti disetujui pada tanggal itu;
 * - B-3 Tidak aktif: pegawai berstatus tidak aktif;
 * - B-4 Kompetensi/izin: profesi tidak termasuk kebutuhan shift, kompetensi wajib tidak dimiliki
 *   (sertifikat terverifikasi yang berlaku), atau SIP tidak berlaku untuk profesi yang wajib SIP;
 * - B-5 Kredensial (rancangan 19): profesi wajib kredensial tanpa SPK berlaku pada tanggal shift (hanya bila
 *   paket memakai kredensial sebagai syarat jadwal).
 *
 * Penugasan yang berbenturan atau "perlu pengganti" tidak dihitung sah; daftar kekosongan = slot
 * (tanggal, unit, shift, profesi) yang penugasan sahnya kurang dari kebutuhan.
 */
final class ScheduleBoard
{
    /** @var array<int, array<string, string>> benturan per penugasan (disimpan sementara) */
    private array $conflictCache = [];

    /**
     * @param  Collection<int, SimShift>  $shifts  semua penugasan di rentang (± 1 hari untuk shift malam)
     * @param  Collection<int, SimLeaveRequest>  $leaves  cuti disetujui yang menyentuh rentang
     * @param  Collection<int, SimShiftRequirement>  $requirements
     * @param  Collection<int, SimShiftType>  $types
     * @param  Collection<int, SimEmployee>  $employees  semua pegawai (dengan dokumen)
     */
    private function __construct(
        public readonly CarbonImmutable $from,
        public readonly CarbonImmutable $to,
        public readonly Collection $shifts,
        private readonly Collection $leaves,
        public readonly Collection $requirements,
        public readonly Collection $types,
        public readonly Collection $employees,
        private readonly HrSettings $settings,
        private readonly EmployeeDocuments $documents,
        private readonly Credentials $credentials,
    ) {}

    /** Muat jadwal workspace aktif untuk rentang tanggal (termasuk kedua ujungnya). */
    public static function load(CarbonInterface $from, CarbonInterface $to, HrSettings $settings): self
    {
        $from = CarbonImmutable::parse($from->format('Y-m-d'));
        $to = CarbonImmutable::parse($to->format('Y-m-d'));

        $shifts = SimShift::query()
            ->with(['shiftType', 'serviceUnit', 'leaveRequest', 'replaces.employee', 'replacement.employee'])
            ->whereDate('shift_date', '>=', $from->subDay()->toDateString())->whereDate('shift_date', '<=', $to->addDay()->toDateString())
            ->orderBy('shift_date')->orderBy('id')
            ->get();

        $leaves = SimLeaveRequest::query()
            ->where('status', HrRequestStatus::Approved->value)
            ->whereDate('start_date', '<=', $to->addDay()->toDateString())
            ->whereDate('end_date', '>=', $from->subDay()->toDateString())
            ->get();

        $employees = SimEmployee::withTrashed()->with(['documents', 'serviceUnit', 'credentials'])->get()->keyBy('id');
        $shifts->each(fn (SimShift $shift) => $shift->setRelation('employee', $employees->get($shift->sim_employee_id)));

        return new self(
            $from,
            $to,
            $shifts,
            $leaves,
            SimShiftRequirement::query()->with(['shiftType', 'serviceUnit'])->get(),
            SimShiftType::query()->orderBy('position')->orderBy('id')->get(),
            $employees,
            $settings,
            app(EmployeeDocuments::class),
            app(Credentials::class),
        );
    }

    /**
     * Benturan bila pegawai ditugaskan di unit + jenis shift + tanggal itu (abaikan satu penugasan,
     * yaitu penugasan itu sendiri atau penugasan yang akan digantikan).
     *
     * @return array<string, string> kode benturan (B-1 … B-5) => penjelasan
     */
    public function problems(SimEmployee $employee, int $unitId, SimShiftType $type, CarbonInterface $date, ?int $ignoreShiftId = null): array
    {
        $date = CarbonImmutable::parse($date->format('Y-m-d'));
        $problems = [];

        if (! $employee->is_active || $employee->trashed()) {
            $problems[ScheduleConflict::Inactive->value] = "{$employee->name} berstatus tidak aktif.";
        }

        $leave = $this->leaveOn($employee->id, $date);
        if ($leave !== null) {
            $problems[ScheduleConflict::OnLeave->value] = "{$employee->name} sedang {$leave->leave_type->label()} {$leave->leave_number} ("
                .$leave->start_date->translatedFormat('d M').' – '.$leave->end_date->translatedFormat('d M Y').').';
        }

        [$start, $end] = $type->window($date);
        $overlap = $this->shifts->first(fn (SimShift $other) => $other->sim_employee_id === $employee->id
            && $other->id !== $ignoreShiftId
            && $other->status === ShiftStatus::Assigned
            && $this->overlaps($start, $end, ...$other->window()));

        if ($overlap !== null) {
            $problems[ScheduleConflict::Overlap->value] = "{$employee->name} sudah bertugas di {$overlap->serviceUnit->name} shift {$overlap->shiftType->name} "
                .$overlap->shift_date->translatedFormat('d M Y').' ('.$overlap->shiftType->timeRange().').';
        }

        $competency = $this->competencyProblems($employee, $unitId, $type, $date);
        if ($competency !== []) {
            $problems[ScheduleConflict::Competency->value] = implode(' ', $competency);
        }

        if ($this->settings->requiresCredential($employee->profession) && $this->credentials->validSpk($employee, $date) === null) {
            $problems[ScheduleConflict::Credential->value] = "{$employee->name} belum punya SPK (Surat Penugasan Klinis) yang berlaku pada ".$date->translatedFormat('d M Y').'.';
        }

        return $problems;
    }

    /**
     * Benturan penugasan yang sudah tercatat (hanya penugasan berstatus bertugas yang diperiksa).
     *
     * @return array<string, string>
     */
    public function conflictsOf(SimShift $shift): array
    {
        if ($shift->status !== ShiftStatus::Assigned) {
            return [];
        }

        if (! isset($this->conflictCache[$shift->id])) {
            $employee = $this->employees->get($shift->sim_employee_id);
            $this->conflictCache[$shift->id] = $employee === null ? [] : $this->problems($employee, $shift->sim_service_unit_id, $shift->shiftType, $shift->shift_date, $shift->id);
        }

        return $this->conflictCache[$shift->id];
    }

    /** Penugasan sah: bertugas dan tanpa benturan. */
    public function isValid(SimShift $shift): bool
    {
        return $shift->status === ShiftStatus::Assigned && $this->conflictsOf($shift) === [];
    }

    /**
     * Penugasan pada rentang (tanpa ± 1 hari), opsional satu unit.
     *
     * @return Collection<int, SimShift>
     */
    public function shiftsInRange(?int $unitId = null): Collection
    {
        return $this->shifts
            ->filter(fn (SimShift $shift) => $shift->shift_date->betweenIncluded($this->from, $this->to)
                && ($unitId === null || $shift->sim_service_unit_id === $unitId))
            ->values();
    }

    /**
     * Daftar kekosongan: slot yang penugasan sahnya kurang dari kebutuhan.
     *
     * @return list<ScheduleVacancy>
     */
    public function vacancies(?int $unitId = null): array
    {
        $vacancies = [];
        $requirements = $this->requirements
            ->filter(fn (SimShiftRequirement $requirement) => $unitId === null || $requirement->sim_service_unit_id === $unitId)
            ->sortBy(fn (SimShiftRequirement $requirement) => sprintf('%s|%03d|%s', $requirement->serviceUnit->code, $requirement->shiftType->position, $requirement->profession));

        for ($date = $this->from; $date->lte($this->to); $date = $date->addDay()) {
            foreach ($requirements as $requirement) {
                $slot = $this->slotShifts($requirement->sim_service_unit_id, $requirement->sim_shift_type_id, $date)
                    ->filter(fn (SimShift $shift) => $this->employees->get($shift->sim_employee_id)?->profession === $requirement->profession);

                $valid = $slot->filter(fn (SimShift $shift) => $this->isValid($shift))->count();

                if ($valid < $requirement->required_count) {
                    $vacancies[] = new ScheduleVacancy(
                        $date,
                        $requirement,
                        $valid,
                        $slot->where('status', ShiftStatus::NeedsReplacement)->values(),
                        $slot->filter(fn (SimShift $shift) => $shift->status === ShiftStatus::Assigned && ! $this->isValid($shift))->values(),
                    );
                }
            }
        }

        return $vacancies;
    }

    /**
     * Calon pengganti: profesi sama, aktif, tidak cuti, tidak bertumpuk waktu, kompetensi & izin terpenuhi.
     * Yang belum bertugas pada tanggal itu dan berasal dari unit yang sama didahulukan.
     *
     * @return Collection<int, SimEmployee>
     */
    public function candidates(SimShift $shift): Collection
    {
        $profession = $this->employees->get($shift->sim_employee_id)?->profession;

        return $this->employees
            ->filter(fn (SimEmployee $employee) => $employee->id !== $shift->sim_employee_id
                && $employee->profession === $profession
                && $employee->is_active && ! $employee->trashed()
                && $this->problems($employee, $shift->sim_service_unit_id, $shift->shiftType, $shift->shift_date, $shift->id) === [])
            ->sortBy(fn (SimEmployee $employee) => sprintf('%d|%d|%s',
                $this->worksOn($employee->id, $shift->shift_date) ? 1 : 0,
                $employee->sim_service_unit_id === $shift->sim_service_unit_id ? 0 : 1,
                $employee->employee_number))
            ->values();
    }

    /**
     * Isi satu sel jadwal (unit + jenis shift + tanggal), termasuk penugasan yang sudah digantikan.
     * Urutan: bertugas, perlu pengganti, digantikan; lalu profesi dan nomor pegawai.
     *
     * @return Collection<int, SimShift>
     */
    public function cell(int $unitId, int $typeId, CarbonInterface $date): Collection
    {
        $day = $date->format('Y-m-d');
        $order = [ShiftStatus::Assigned->value => 0, ShiftStatus::NeedsReplacement->value => 1, ShiftStatus::Replaced->value => 2];

        return $this->shifts
            ->filter(fn (SimShift $shift) => $shift->sim_service_unit_id === $unitId
                && $shift->sim_shift_type_id === $typeId
                && $shift->shift_date->format('Y-m-d') === $day)
            ->sortBy(fn (SimShift $shift) => sprintf('%d|%s|%s', $order[$shift->status->value], $shift->employee->profession ?? '', $shift->employee->employee_number ?? ''))
            ->values();
    }

    /**
     * Kebutuhan shift untuk satu unit + jenis shift.
     *
     * @return Collection<int, SimShiftRequirement>
     */
    public function requirementsFor(int $unitId, int $typeId): Collection
    {
        return $this->requirements
            ->filter(fn (SimShiftRequirement $requirement) => $requirement->sim_service_unit_id === $unitId && $requirement->sim_shift_type_id === $typeId)
            ->sortBy('profession')
            ->values();
    }

    /** Jumlah penugasan sah satu profesi pada slot. */
    public function validCount(int $unitId, int $typeId, CarbonInterface $date, string $profession): int
    {
        return $this->slotShifts($unitId, $typeId, $date)
            ->filter(fn (SimShift $shift) => ($this->employees->get($shift->sim_employee_id)->profession ?? null) === $profession && $this->isValid($shift))
            ->count();
    }

    /**
     * Pilihan pegawai untuk ditugaskan pada slot: pegawai aktif yang profesinya termasuk kebutuhan slot
     * (atau semua pegawai aktif bila unit itu belum punya kebutuhan shift), beserta benturannya.
     * Yang tanpa benturan didahulukan.
     *
     * @return list<array{employee: SimEmployee, problems: array<string, string>}>
     */
    public function slotOptions(int $unitId, SimShiftType $type, CarbonInterface $date): array
    {
        $professions = $this->requirementsFor($unitId, $type->id)->pluck('profession')->unique();

        return array_values($this->employees
            ->filter(fn (SimEmployee $employee) => $employee->is_active && ! $employee->trashed()
                && ($professions->isEmpty() || $professions->contains($employee->profession)))
            ->map(fn (SimEmployee $employee) => ['employee' => $employee, 'problems' => $this->problems($employee, $unitId, $type, $date)])
            ->sortBy(fn (array $option) => sprintf('%d|%s|%d|%s',
                $option['problems'] === [] ? 0 : 1,
                $option['employee']->profession,
                $option['employee']->sim_service_unit_id === $unitId ? 0 : 1,
                $option['employee']->employee_number))
            ->all());
    }

    /** Pegawai punya penugasan bertugas pada tanggal itu. */
    public function worksOn(int $employeeId, CarbonInterface $date): bool
    {
        $day = $date->format('Y-m-d');

        return $this->shifts->contains(fn (SimShift $shift) => $shift->sim_employee_id === $employeeId
            && $shift->status === ShiftStatus::Assigned
            && $shift->shift_date->format('Y-m-d') === $day);
    }

    /** Cuti disetujui pegawai yang mencakup tanggal itu. */
    public function leaveOn(int $employeeId, CarbonInterface $date): ?SimLeaveRequest
    {
        return $this->leaves->first(fn (SimLeaveRequest $leave) => $leave->sim_employee_id === $employeeId && $leave->covers($date));
    }

    /**
     * @return Collection<int, SimShift>
     */
    private function slotShifts(int $unitId, int $typeId, CarbonInterface $date): Collection
    {
        $day = $date->format('Y-m-d');

        return $this->shifts->filter(fn (SimShift $shift) => $shift->sim_service_unit_id === $unitId
            && $shift->sim_shift_type_id === $typeId
            && $shift->shift_date->format('Y-m-d') === $day
            && $shift->status !== ShiftStatus::Replaced);
    }

    /**
     * @return list<string>
     */
    private function competencyProblems(SimEmployee $employee, int $unitId, SimShiftType $type, CarbonImmutable $date): array
    {
        $problems = [];
        $requirements = $this->requirements->filter(fn (SimShiftRequirement $requirement) => $requirement->sim_service_unit_id === $unitId
            && $requirement->sim_shift_type_id === $type->id);

        if ($requirements->isNotEmpty()) {
            $own = $requirements->firstWhere('profession', $employee->profession);

            if ($own === null) {
                $problems[] = "Profesi {$employee->profession} tidak termasuk kebutuhan shift ini (".$requirements->pluck('profession')->unique()->implode(', ').').';
            } elseif ($own->competency !== null && ! $this->documents->hasValid($employee, EmployeeDocumentType::Certificate, $date, $own->competency)) {
                $problems[] = "Belum punya sertifikat {$own->competency} terverifikasi yang berlaku pada ".$date->translatedFormat('d M Y').'.';
            }
        }

        if ($this->settings->requiresLicense($employee->profession) && ! $this->documents->hasValid($employee, EmployeeDocumentType::Sip, $date)) {
            $problems[] = 'SIP tidak berlaku pada '.$date->translatedFormat('d M Y').' (belum ada, belum diverifikasi, atau kedaluwarsa).';
        }

        return $problems;
    }

    private function overlaps(CarbonImmutable $start, CarbonImmutable $end, CarbonImmutable $otherStart, CarbonImmutable $otherEnd): bool
    {
        return $start->lt($otherEnd) && $otherStart->lt($end);
    }
}
