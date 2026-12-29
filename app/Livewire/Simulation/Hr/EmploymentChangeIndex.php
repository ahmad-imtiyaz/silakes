<?php

namespace App\Livewire\Simulation\Hr;

use App\Actions\Simulation\Hr\SaveEmployeeTransfer;
use App\Actions\Simulation\Hr\SubmitEmploymentEnding;
use App\Enums\EmploymentEndingKind;
use App\Enums\EmploymentEndingStatus;
use App\Enums\SimAbility;
use App\Enums\TransferKind;
use App\Enums\TransferStatus;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimCostCenter;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimEmployeeTransfer;
use App\Models\Simulation\SimEmploymentEnding;
use App\Models\Simulation\SimServiceUnit;
use App\Models\SimWorkspace;
use App\Simulation\Hr\HrAccess;
use App\Simulation\Hr\HrDevelopmentSettings;
use Carbon\CarbonImmutable;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Menu "Mutasi & Akhir Masa Kerja" (dokumen Bu Arum, pengembangan U-05A: "mutasi, dan akhir masa kerja";
 * rancangan 19 F–G, ✅ Keputusan 4): mutasi (MPG-) disusun Bagian SDM dan ditetapkan Pimpinan; akhir masa kerja
 * (AMK-) diajukan Bagian SDM, atau Pegawai untuk pengunduran diri, lalu ditetapkan Pimpinan. Keduanya berlaku
 * otomatis pada tanggalnya, dan shift sesudahnya menjadi perlu pengganti.
 */
class EmploymentChangeIndex extends Component
{
    use InteractsWithSimulation;

    public const TABS = ['mutasi' => 'Mutasi', 'akhir' => 'Akhir masa kerja'];

    #[Url(as: 'tab')]
    public string $tab = 'mutasi';

    public string $transferEmployee = '';

    public string $transferKind = 'rotation';

    public string $transferUnit = '';

    public string $transferPosition = '';

    public string $transferCostCenter = '';

    public string $transferEffectiveOn = '';

    public string $transferReason = '';

    public string $endingEmployee = '';

    public string $endingKind = '';

    public string $endingLastDay = '';

    public string $endingReason = '';

    public function mount(SimWorkspace $workspace): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        abort_unless(HrAccess::canOpenLifecycle(), 403, 'Halaman ini untuk Bagian SDM, Kepala Unit, Pimpinan, dan Pegawai (U-05A).');
        HrAccess::applyDueChanges();

        if (! array_key_exists($this->tab, self::TABS)) {
            $this->tab = 'mutasi';
        }
    }

    public function openTransferForm(): void
    {
        if (! HrAccess::allows(SimAbility::ManageEmploymentChanges)) {
            return;
        }

        $this->resetValidation();
        $this->reset(['transferEmployee', 'transferUnit', 'transferPosition', 'transferCostCenter', 'transferReason']);
        $this->transferKind = TransferKind::Rotation->value;
        $this->transferEffectiveOn = now()->addDays(7)->toDateString();
        Flux::modal('transfer-form')->show();
    }

    public function updatedTransferEmployee(): void
    {
        $employee = ctype_digit($this->transferEmployee) ? SimEmployee::query()->find((int) $this->transferEmployee) : null;
        if ($employee !== null && $this->transferPosition === '') {
            $this->transferPosition = (string) $employee->position;
        }
    }

    public function saveTransfer(SaveEmployeeTransfer $save): void
    {
        $this->validate([
            'transferEmployee' => ['required', 'integer'],
            'transferKind' => ['required', 'string'],
            'transferUnit' => ['required', 'integer'],
            'transferPosition' => ['required', 'string', 'max:100'],
            'transferCostCenter' => ['nullable', 'integer'],
            'transferEffectiveOn' => ['required', 'date_format:Y-m-d'],
            'transferReason' => ['required', 'string', 'min:5', 'max:1000'],
        ], [], [
            'transferEmployee' => 'pegawai', 'transferKind' => 'jenis mutasi', 'transferUnit' => 'unit tujuan', 'transferPosition' => 'jabatan tujuan',
            'transferCostCenter' => 'pusat biaya tujuan', 'transferEffectiveOn' => 'tanggal efektif', 'transferReason' => 'alasan mutasi',
        ]);

        $transfer = $this->attempt(fn () => $save->handle([
            'sim_employee_id' => $this->transferEmployee,
            'kind' => $this->transferKind,
            'to_unit_id' => $this->transferUnit,
            'to_position' => $this->transferPosition,
            'to_cost_center_id' => $this->transferCostCenter,
            'effective_on' => $this->transferEffectiveOn,
            'reason' => $this->transferReason,
        ]));

        if ($transfer instanceof SimEmployeeTransfer) {
            Flux::modal('transfer-form')->close();
            Flux::toast("Draf mutasi {$transfer->transfer_number} disimpan.", variant: 'success');
            $this->redirectRoute('sim.hr.transfer', [$this->workspace, $transfer->id], navigate: true);
        }
    }

    public function openEndingForm(): void
    {
        $kinds = $this->endingKinds();
        if ($kinds === []) {
            return;
        }

        $this->resetValidation();
        $this->reset(['endingEmployee', 'endingReason']);
        $this->endingKind = $kinds[0]->value;
        $this->endingLastDay = now()->addDays(HrDevelopmentSettings::for($this->workspace)->resignationNoticeDays)->toDateString();
        Flux::modal('ending-form')->show();
    }

    /**
     * Jenis akhir masa kerja yang boleh diajukan peran aktif: Pegawai mengundurkan diri, Bagian SDM jenis lain.
     *
     * @return list<EmploymentEndingKind>
     */
    private function endingKinds(): array
    {
        return array_values(array_filter(EmploymentEndingKind::cases(), fn (EmploymentEndingKind $kind) => $kind === EmploymentEndingKind::Resignation
            ? HrAccess::allows(SimAbility::SubmitResignation)
            : HrAccess::allows(SimAbility::ManageEmploymentChanges)));
    }

    public function saveEnding(SubmitEmploymentEnding $submit): void
    {
        $this->validate([
            'endingEmployee' => ['required', 'integer'],
            'endingKind' => ['required', 'string'],
            'endingLastDay' => ['required', 'date_format:Y-m-d'],
            'endingReason' => ['required', 'string', 'min:5', 'max:1000'],
        ], [], ['endingEmployee' => 'pegawai', 'endingKind' => 'jenis akhir masa kerja', 'endingLastDay' => 'hari kerja terakhir', 'endingReason' => 'alasan']);

        $ending = $this->attempt(fn () => $submit->handle([
            'sim_employee_id' => $this->endingEmployee,
            'kind' => $this->endingKind,
            'last_working_day' => $this->endingLastDay,
            'reason' => $this->endingReason,
        ]));

        if ($ending instanceof SimEmploymentEnding) {
            Flux::modal('ending-form')->close();
            Flux::toast("{$ending->kind->label()} {$ending->ending_number} diajukan ke Pimpinan.", variant: 'success');
            $this->redirectRoute('sim.hr.ending', [$this->workspace, $ending->id], navigate: true);
        }
    }

    /**
     * Pegawai aktif tanpa perubahan lain yang belum berlaku (pilihan formulir).
     *
     * @return Collection<int, SimEmployee>
     */
    private function selectableEmployees(): Collection
    {
        return SimEmployee::query()->with('serviceUnit')
            ->where('is_active', true)
            ->whereDoesntHave('transfers', fn ($q) => $q->whereIn('status', [TransferStatus::Draft->value, TransferStatus::Submitted->value, TransferStatus::Established->value]))
            ->whereDoesntHave('employmentEndings', fn ($q) => $q->whereIn('status', [EmploymentEndingStatus::Submitted->value, EmploymentEndingStatus::Established->value, EmploymentEndingStatus::Completed->value]))
            ->orderBy('employee_number')
            ->get();
    }

    public function render(): View
    {
        $transfers = SimEmployeeTransfer::query()->with(['employee', 'fromUnit', 'toUnit'])->orderByDesc('effective_on')->orderByDesc('id')->get();
        $endings = SimEmploymentEnding::query()->with(['employee.serviceUnit'])->orderByDesc('last_working_day')->orderByDesc('id')->get();
        $canManage = HrAccess::allows(SimAbility::ManageEmploymentChanges);
        $endingKinds = $this->endingKinds();
        $settings = HrDevelopmentSettings::for($this->workspace);
        $needsForm = $canManage || $endingKinds !== [];

        $noticeDays = null;
        if ($this->endingLastDay !== '') {
            $lastDay = CarbonImmutable::createFromFormat('!Y-m-d', $this->endingLastDay);
            $noticeDays = $lastDay !== false ? (int) now()->startOfDay()->diffInDays($lastDay, false) : null;
        }

        return $this->simView('livewire.simulation.hr.employment-change-index', 'Mutasi & Akhir Masa Kerja', [
            'tabs' => self::TABS,
            'transfers' => $transfers,
            'endings' => $endings,
            'canManage' => $canManage,
            'canDecide' => HrAccess::allows(SimAbility::ApproveHrDecisions),
            'endingKinds' => $endingKinds,
            'transferKinds' => TransferKind::cases(),
            'formEmployees' => $needsForm ? $this->selectableEmployees() : collect(),
            'formUnits' => $canManage ? SimServiceUnit::query()->orderBy('code')->get() : collect(),
            'formCostCenters' => $canManage ? SimCostCenter::query()->where('is_active', true)->orderBy('code')->get() : collect(),
            'noticeDays' => $noticeDays,
            'minimumNotice' => $settings->resignationNoticeDays,
            'stats' => [
                'transfersPending' => $transfers->filter(fn (SimEmployeeTransfer $transfer) => in_array($transfer->status, [TransferStatus::Draft, TransferStatus::Submitted], true))->count(),
                'transfersEstablished' => $transfers->where('status', TransferStatus::Established)->count(),
                'endingsPending' => $endings->where('status', EmploymentEndingStatus::Submitted)->count(),
                'endingsRunning' => $endings->where('status', EmploymentEndingStatus::Established)->count(),
                'waiting' => $transfers->where('status', TransferStatus::Submitted)->count() + $endings->where('status', EmploymentEndingStatus::Submitted)->count(),
            ],
        ]);
    }
}
