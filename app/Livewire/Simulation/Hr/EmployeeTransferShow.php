<?php

namespace App\Livewire\Simulation\Hr;

use App\Actions\Simulation\Hr\DecideEmployeeTransfer;
use App\Actions\Simulation\Hr\SaveEmployeeTransfer;
use App\Enums\SimAbility;
use App\Enums\TransferKind;
use App\Enums\TransferStatus;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimCostCenter;
use App\Models\Simulation\SimEmployeeTransfer;
use App\Models\Simulation\SimServiceUnit;
use App\Models\SimWorkspace;
use App\Simulation\Hr\HrAccess;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Satu mutasi pegawai (MPG-), rancangan 19 F: data asal (dibekukan) → tujuan, draf diubah/diajukan/dihapus
 * Bagian SDM, ditetapkan atau ditolak Pimpinan. Saat ditetapkan, penugasan di unit asal sejak tanggal efektif
 * menjadi perlu pengganti; pada tanggal efektif unit, jabatan, dan pusat biaya pegawai berubah.
 */
class EmployeeTransferShow extends Component
{
    use InteractsWithSimulation;

    #[Locked]
    public int $transferId;

    public string $kind = '';

    public string $toUnit = '';

    public string $toPosition = '';

    public string $toCostCenter = '';

    public string $effectiveOn = '';

    public string $reason = '';

    public string $decisionNote = '';

    public function mount(SimWorkspace $workspace, int $transfer): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        abort_unless(HrAccess::canOpenLifecycle(), 403, 'Halaman ini untuk Bagian SDM, Kepala Unit, Pimpinan, dan Pegawai (U-05A).');
        HrAccess::applyDueChanges();

        $this->transferId = SimEmployeeTransfer::query()->findOrFail($transfer)->id;
        $this->fillForm();
    }

    private function transfer(): SimEmployeeTransfer
    {
        return SimEmployeeTransfer::query()->with([
            'employee.serviceUnit', 'fromUnit', 'toUnit', 'fromCostCenter', 'toCostCenter',
            'releasedShifts' => fn ($q) => $q->with(['shiftType', 'serviceUnit', 'replacement.employee'])->orderBy('shift_date')->orderBy('id'),
            'preparer:id,name', 'decider:id,name',
        ])->findOrFail($this->transferId);
    }

    private function fillForm(): void
    {
        $transfer = $this->transfer();
        $this->kind = $transfer->kind->value;
        $this->toUnit = (string) $transfer->to_unit_id;
        $this->toPosition = $transfer->to_position;
        $this->toCostCenter = (string) ($transfer->to_cost_center_id ?? '');
        $this->effectiveOn = $transfer->effective_on->toDateString();
        $this->reason = $transfer->reason;
    }

    public function save(SaveEmployeeTransfer $save): void
    {
        $this->validate([
            'kind' => ['required', 'string'],
            'toUnit' => ['required', 'integer'],
            'toPosition' => ['required', 'string', 'max:100'],
            'toCostCenter' => ['nullable', 'integer'],
            'effectiveOn' => ['required', 'date_format:Y-m-d'],
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
        ], [], ['kind' => 'jenis mutasi', 'toUnit' => 'unit tujuan', 'toPosition' => 'jabatan tujuan', 'toCostCenter' => 'pusat biaya tujuan', 'effectiveOn' => 'tanggal efektif', 'reason' => 'alasan mutasi']);

        if ($this->attempt(fn () => $save->handle([
            'kind' => $this->kind,
            'to_unit_id' => $this->toUnit,
            'to_position' => $this->toPosition,
            'to_cost_center_id' => $this->toCostCenter,
            'effective_on' => $this->effectiveOn,
            'reason' => $this->reason,
        ], $this->transfer())) instanceof SimEmployeeTransfer) {
            $this->fillForm();
            Flux::toast('Draf mutasi disimpan.', variant: 'success');
        }
    }

    public function submit(SaveEmployeeTransfer $save): void
    {
        if ($this->attempt(fn () => $save->submit($this->transfer())) instanceof SimEmployeeTransfer) {
            Flux::toast('Mutasi diajukan ke Pimpinan.', variant: 'success');
        }
    }

    public function delete(SaveEmployeeTransfer $save): void
    {
        $transfer = $this->transfer();
        if ($this->attempt(function () use ($save, $transfer) {
            $save->delete($transfer);

            return true;
        }) === true) {
            Flux::toast("Draf mutasi {$transfer->transfer_number} dihapus.", variant: 'success');
            $this->redirectRoute('sim.hr.changes', [$this->workspace], navigate: true);
        }
    }

    public function openDecision(string $modal): void
    {
        if (! in_array($modal, ['establish-transfer', 'reject-transfer'], true)) {
            return;
        }

        $this->resetValidation();
        $this->decisionNote = '';
        Flux::modal($modal)->show();
    }

    public function establish(DecideEmployeeTransfer $decide): void
    {
        $this->validate(['decisionNote' => ['nullable', 'string', 'max:500']]);

        $transfer = $this->attempt(fn () => $decide->establish($this->transfer(), $this->decisionNote));
        if ($transfer instanceof SimEmployeeTransfer) {
            Flux::modal('establish-transfer')->close();
            Flux::toast("Mutasi ditetapkan. {$transfer->released_shifts} penugasan di unit asal menjadi perlu pengganti.", variant: 'success');
        }
    }

    public function reject(DecideEmployeeTransfer $decide): void
    {
        $this->validate(['decisionNote' => ['required', 'string', 'min:5', 'max:500']], attributes: ['decisionNote' => 'alasan penolakan']);

        if ($this->attempt(fn () => $decide->reject($this->transfer(), $this->decisionNote)) instanceof SimEmployeeTransfer) {
            Flux::modal('reject-transfer')->close();
            Flux::toast('Mutasi ditolak.', variant: 'success');
        }
    }

    public function render(): View
    {
        $transfer = $this->transfer();
        $canManage = HrAccess::allows(SimAbility::ManageEmploymentChanges);
        $canEdit = $canManage && $transfer->status === TransferStatus::Draft;

        return $this->simView('livewire.simulation.hr.employee-transfer-show', $transfer->transfer_number, [
            'transfer' => $transfer,
            'employee' => $transfer->employee,
            'canEdit' => $canEdit,
            'canDecide' => HrAccess::allows(SimAbility::ApproveHrDecisions) && $transfer->status === TransferStatus::Submitted,
            'canOpenSchedule' => HrAccess::canOpenSchedule(),
            'kinds' => TransferKind::cases(),
            'units' => $canEdit ? SimServiceUnit::query()->orderBy('code')->get() : collect(),
            'costCenters' => $canEdit ? SimCostCenter::query()->where('is_active', true)->orderBy('code')->get() : collect(),
            'nextStep' => match ($transfer->status) {
                TransferStatus::Draft => 'Bagian SDM memeriksa data tujuan lalu mengajukan mutasi ke Pimpinan.',
                TransferStatus::Submitted => 'Pimpinan menetapkan atau menolak mutasi. Saat ditetapkan, penugasan di unit asal sejak tanggal efektif menjadi perlu pengganti.',
                TransferStatus::Established => 'Mutasi berlaku otomatis pada '.$transfer->effective_on->translatedFormat('d M Y').': unit, jabatan, dan pusat biaya pegawai berubah.',
                TransferStatus::Applied => 'Mutasi sudah berlaku. Riwayat jabatan tercatat di detail pegawai.',
                TransferStatus::Rejected => 'Mutasi ditolak Pimpinan. Susun mutasi baru bila perlu.',
            },
        ]);
    }
}
