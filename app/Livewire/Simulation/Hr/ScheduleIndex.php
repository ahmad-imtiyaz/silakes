<?php

namespace App\Livewire\Simulation\Hr;

use App\Actions\Simulation\Hr\ReplaceShift;
use App\Actions\Simulation\Hr\SaveShift;
use App\Enums\ShiftStatus;
use App\Enums\SimAbility;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimServiceUnit;
use App\Models\Simulation\SimShift;
use App\Models\Simulation\SimShiftRequirement;
use App\Models\Simulation\SimShiftType;
use App\Models\SimWorkspace;
use App\Simulation\Hr\HrAccess;
use App\Simulation\Hr\HrSettings;
use App\Simulation\Hr\ScheduleBoard;
use App\Simulation\Hr\ScheduleVacancy;
use Carbon\CarbonImmutable;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Menu "Jadwal & Shift" (dokumen Bu Arum U-05A: "Atur jadwal per unit, kompetensi yang dibutuhkan dan
 * pengganti. Tandai benturan atau shift yang belum terpenuhi." Keluaran: "Jadwal dinas dan daftar
 * kekosongan"). Kepala Unit dan Bagian SDM menugaskan dan menunjuk pengganti; Pegawai dan dosen membaca.
 */
class ScheduleIndex extends Component
{
    use InteractsWithSimulation;

    public const TABS = [
        'jadwal' => 'Jadwal dinas',
        'kekosongan' => 'Daftar kekosongan',
        'kebutuhan' => 'Kebutuhan shift',
    ];

    #[Url(as: 'tab')]
    public string $tab = 'jadwal';

    #[Url(as: 'unit')]
    public string $unit = '';

    #[Url(as: 'minggu')]
    public string $week = '';

    #[Locked]
    public ?int $assignUnitId = null;

    #[Locked]
    public ?int $assignTypeId = null;

    #[Locked]
    public string $assignDate = '';

    public string $assignEmployee = '';

    public string $assignNotes = '';

    #[Locked]
    public ?int $replaceShiftId = null;

    public string $replaceEmployee = '';

    public string $replaceNote = '';

    #[Locked]
    public ?int $removeShiftId = null;

    public string $removeReason = '';

    public function mount(SimWorkspace $workspace): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        abort_unless(HrAccess::canOpenSchedule(), 403, 'Halaman ini untuk Bagian SDM, Kepala Unit, dan Pegawai (U-05A).');
        HrAccess::applyDueChanges();

        if (! array_key_exists($this->tab, self::TABS)) {
            $this->tab = 'jadwal';
        }

        $units = self::units();
        if ($this->unit === '' && $this->tab !== 'kekosongan' || ($this->unit !== '' && ! $units->contains('id', (int) $this->unit))) {
            $this->unit = (string) ($units->first()->id ?? '');
        }

        $this->week = self::weekStart($this->week)->toDateString();
    }

    /** Senin dari minggu yang diminta (Y-m-d), atau minggu ini. */
    public static function weekStart(string $value): CarbonImmutable
    {
        $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1 ? CarbonImmutable::createFromFormat('Y-m-d', $value) : null;

        return ($date ?: CarbonImmutable::now())->startOfDay()->startOfWeek(CarbonImmutable::MONDAY);
    }

    /**
     * Unit yang punya kebutuhan shift (unit yang dijadwalkan).
     *
     * @return Collection<int, SimServiceUnit>
     */
    public static function units(): Collection
    {
        return SimServiceUnit::query()
            ->whereIn('id', SimShiftRequirement::query()->select('sim_service_unit_id'))
            ->orderBy('code')->get();
    }

    public function previousWeek(): void
    {
        $this->week = self::weekStart($this->week)->subWeek()->toDateString();
    }

    public function nextWeek(): void
    {
        $this->week = self::weekStart($this->week)->addWeek()->toDateString();
    }

    public function thisWeek(): void
    {
        $this->week = self::weekStart('')->toDateString();
    }

    /**
     * Buka formulir penugasan untuk sel jadwal: jenis shift + hari ke-n minggu ini, di unit terpilih
     * (atau unit yang disebut, dari daftar kekosongan semua unit).
     */
    public function openAssign(int $type, int $day, int $unit = 0): void
    {
        $unitId = $unit > 0 ? $unit : (ctype_digit($this->unit) ? (int) $this->unit : 0);

        if (! HrAccess::allows(SimAbility::ManageSchedule) || ! self::units()->contains('id', $unitId) || $day < 0 || $day > 6) {
            return;
        }

        $this->resetValidation();
        $this->assignUnitId = $unitId;
        $this->assignTypeId = SimShiftType::query()->findOrFail($type)->id;
        $this->assignDate = self::weekStart($this->week)->addDays($day)->toDateString();
        $this->assignEmployee = '';
        $this->assignNotes = '';

        Flux::modal('assign-shift')->show();
    }

    public function assign(SaveShift $save): void
    {
        $this->validate(['assignEmployee' => ['required', 'integer']], [], ['assignEmployee' => 'pegawai']);

        $shift = $this->attempt(fn () => $save->assign([
            'employee' => (int) $this->assignEmployee,
            'unit' => (int) $this->assignUnitId,
            'shift_type' => (int) $this->assignTypeId,
            'date' => $this->assignDate,
            'notes' => $this->assignNotes,
        ]));

        if ($shift instanceof SimShift) {
            Flux::modal('assign-shift')->close();
            Flux::toast("{$shift->employee->name} ditugaskan shift {$shift->shiftType->name} {$shift->shift_date->translatedFormat('d M Y')}.", variant: 'success');
        }
    }

    public function openReplace(int $shift): void
    {
        if (! HrAccess::allows(SimAbility::ManageSchedule)) {
            return;
        }

        $this->resetValidation();
        $this->replaceShiftId = SimShift::query()->findOrFail($shift)->id;
        $this->replaceEmployee = '';
        $this->replaceNote = '';

        Flux::modal('replace-shift')->show();
    }

    public function replace(ReplaceShift $replace): void
    {
        $this->validate(['replaceEmployee' => ['required', 'integer'], 'replaceNote' => ['nullable', 'string', 'max:500']], [], ['replaceEmployee' => 'pegawai pengganti', 'replaceNote' => 'catatan']);

        $shift = SimShift::query()->findOrFail((int) $this->replaceShiftId);
        $new = $this->attempt(fn () => $replace->handle($shift, (int) $this->replaceEmployee, $this->replaceNote));

        if ($new instanceof SimShift) {
            Flux::modal('replace-shift')->close();
            Flux::toast("{$new->employee->name} menggantikan {$shift->employee->name} pada shift {$new->shiftType->name} {$new->shift_date->translatedFormat('d M Y')}.", variant: 'success');
        }
    }

    public function openRemove(int $shift): void
    {
        if (! HrAccess::allows(SimAbility::ManageSchedule)) {
            return;
        }

        $this->removeShiftId = SimShift::query()->findOrFail($shift)->id;
        $this->removeReason = '';

        Flux::modal('remove-shift')->show();
    }

    public function remove(SaveShift $save): void
    {
        $shift = SimShift::query()->with(['employee', 'shiftType'])->findOrFail((int) $this->removeShiftId);
        $name = $shift->employee->name;

        $removed = $this->attempt(function () use ($save, $shift): bool {
            $save->remove($shift, $this->removeReason);

            return true;
        });

        if ($removed === true) {
            Flux::modal('remove-shift')->close();
            Flux::toast("Penugasan {$name} dihapus dari jadwal.", variant: 'success');
        }
    }

    public function render(): View
    {
        $settings = HrSettings::for($this->workspace);
        $start = self::weekStart($this->week);
        $end = $start->addDays(6);
        $board = ScheduleBoard::load($start, $end, $settings);
        $units = self::units();
        $unit = ctype_digit($this->unit) ? $units->firstWhere('id', (int) $this->unit) : null;
        $canManage = HrAccess::allows(SimAbility::ManageSchedule);
        $today = CarbonImmutable::today();

        $inUnit = $board->shiftsInRange($unit?->id);
        $vacancies = $board->vacancies($unit?->id);
        $days = collect(range(0, 6))->map(fn (int $i) => $start->addDays($i));

        $assignType = $this->assignTypeId !== null ? $board->types->firstWhere('id', $this->assignTypeId) : null;
        $assignUnit = $this->assignUnitId !== null ? $units->firstWhere('id', $this->assignUnitId) : null;
        $replacing = $this->replaceShiftId !== null ? $board->shifts->firstWhere('id', $this->replaceShiftId) : null;
        if ($replacing === null && $this->replaceShiftId !== null) {
            $replacing = SimShift::query()->with(['shiftType', 'serviceUnit', 'employee'])->find($this->replaceShiftId);
        }
        $replaceBoard = $replacing !== null && ! $replacing->shift_date->betweenIncluded($start, $end)
            ? ScheduleBoard::load($replacing->shift_date, $replacing->shift_date, $settings)
            : $board;

        return $this->simView('livewire.simulation.hr.schedule-index', 'Jadwal & Shift', [
            'tabs' => self::TABS,
            'board' => $board,
            'units' => $units,
            'unitModel' => $unit,
            'start' => $start,
            'end' => $end,
            'days' => $days,
            'today' => $today,
            'canManage' => $canManage,
            'vacancies' => $vacancies,
            'stats' => [
                'shifts' => $inUnit->where('status', '!=', ShiftStatus::Replaced)->count(),
                'missing' => array_sum(array_map(fn (ScheduleVacancy $vacancy) => $vacancy->missing(), $vacancies)),
                'needs_replacement' => $inUnit->where('status', ShiftStatus::NeedsReplacement)->count(),
                'conflicts' => $inUnit->filter(fn (SimShift $shift) => $shift->status === ShiftStatus::Assigned && ! $board->isValid($shift))->count(),
            ],
            'requirements' => $board->requirements->sortBy(fn (SimShiftRequirement $r) => sprintf('%s|%03d|%s', $r->serviceUnit->code, $r->shiftType->position, $r->profession))->values(),
            'assignType' => $assignType,
            'assignUnit' => $assignUnit,
            'assignOptions' => $canManage && $assignType !== null && $assignUnit !== null && $this->assignDate !== ''
                ? $board->slotOptions($assignUnit->id, $assignType, CarbonImmutable::parse($this->assignDate))
                : [],
            'replacing' => $replacing,
            'replaceConflicts' => $replacing !== null ? $replaceBoard->conflictsOf($replacing) : [],
            'replaceCandidates' => $canManage && $replacing !== null ? $replaceBoard->candidates($replacing) : collect(),
            'replaceWorking' => $replacing !== null ? fn (int $employeeId) => $replaceBoard->worksOn($employeeId, $replacing->shift_date) : fn () => false,
            'removing' => $this->removeShiftId !== null ? $board->shifts->firstWhere('id', $this->removeShiftId) : null,
        ]);
    }
}
