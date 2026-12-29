<?php

namespace App\Livewire\Simulation\Hr;

use App\Actions\Simulation\Hr\AssignOrientationMentor;
use App\Actions\Simulation\Hr\CheckOrientationItem;
use App\Actions\Simulation\Hr\CompleteOrientation;
use App\Enums\OrientationItemCategory;
use App\Enums\SimAbility;
use App\Enums\SimRole;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimApplicant;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimOrientation;
use App\Models\Simulation\SimOrientationItem;
use App\Models\SimWorkspace;
use App\Simulation\CurrentWorkspace;
use App\Simulation\Hr\HrAccess;
use App\Simulation\Hr\HrSettings;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Satu program orientasi (ORT-): data pegawai baru, pendamping (ditunjuk Kepala Unit), kegiatan umum
 * (Bagian SDM) dan kegiatan unit (Kepala Unit) dengan centang + catatan, lalu evaluasi akhir oleh Kepala Unit:
 * layak bekerja mandiri atau perpanjang orientasi. Rancangan 19 B.
 */
class OrientationShow extends Component
{
    use InteractsWithSimulation;

    #[Locked]
    public int $orientationId;

    public string $mentor = '';

    #[Locked]
    public ?int $itemId = null;

    public string $itemNote = '';

    public string $evaluationNote = '';

    public string $plannedEndOn = '';

    public function mount(SimWorkspace $workspace, int $orientation): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        abort_unless(HrAccess::canOpenDevelopment(), 403, 'Halaman ini untuk Bagian SDM, Kepala Unit, Pimpinan, dan Pegawai (U-05A).');

        $model = SimOrientation::query()->findOrFail($orientation);
        $this->orientationId = $model->id;
        $this->mentor = (string) ($model->mentor_employee_id ?? '');
    }

    public function assignMentor(AssignOrientationMentor $assign): void
    {
        $this->validate(['mentor' => ['required', 'integer']], [], ['mentor' => 'pendamping']);

        $orientation = $this->attempt(fn () => $assign->handle($this->orientation(), $this->mentor));
        if ($orientation instanceof SimOrientation) {
            Flux::toast('Pendamping orientasi ditunjuk.', variant: 'success');
        }
    }

    /** Centang langsung tanpa catatan, atau batalkan centang. */
    public function toggle(int $item, CheckOrientationItem $check): void
    {
        $model = $this->item($item);
        $this->attempt(fn () => $check->handle($model, ! $model->isDone()));
    }

    public function openItemNote(int $item): void
    {
        $model = $this->item($item);
        $this->resetValidation();
        $this->itemId = $model->id;
        $this->itemNote = (string) $model->note;
        Flux::modal('item-note')->show();
    }

    public function checkWithNote(CheckOrientationItem $check): void
    {
        $this->validate(['itemNote' => ['nullable', 'string', 'max:500']]);

        if ($this->attempt(fn () => $check->handle($this->item((int) $this->itemId), true, $this->itemNote)) instanceof SimOrientationItem) {
            Flux::modal('item-note')->close();
            Flux::toast('Kegiatan orientasi dicentang.', variant: 'success');
        }
    }

    public function openEvaluation(string $modal): void
    {
        if (! in_array($modal, ['complete-orientation', 'extend-orientation'], true)) {
            return;
        }

        $this->resetValidation();
        $this->evaluationNote = '';
        $this->plannedEndOn = now()->addDays(14)->toDateString();
        Flux::modal($modal)->show();
    }

    public function complete(CompleteOrientation $complete): void
    {
        $this->validate(['evaluationNote' => ['nullable', 'string', 'max:1000']]);

        if ($this->attempt(fn () => $complete->complete($this->orientation(), $this->evaluationNote)) instanceof SimOrientation) {
            Flux::modal('complete-orientation')->close();
            Flux::toast('Orientasi selesai: pegawai dinyatakan layak bekerja mandiri.', variant: 'success');
        }
    }

    public function extend(CompleteOrientation $complete): void
    {
        $this->validate([
            'plannedEndOn' => ['required', 'date_format:Y-m-d'],
            'evaluationNote' => ['required', 'string', 'min:5', 'max:1000'],
        ], [], ['plannedEndOn' => 'tanggal rencana selesai', 'evaluationNote' => 'alasan perpanjangan']);

        if ($this->attempt(fn () => $complete->extend($this->orientation(), $this->plannedEndOn, $this->evaluationNote)) instanceof SimOrientation) {
            Flux::modal('extend-orientation')->close();
            Flux::toast('Orientasi diperpanjang.', variant: 'success');
        }
    }

    private function orientation(): SimOrientation
    {
        return SimOrientation::query()->with(['employee.serviceUnit', 'mentor', 'items.doer:id,name', 'completer:id,name'])->findOrFail($this->orientationId);
    }

    private function item(int $id): SimOrientationItem
    {
        return SimOrientationItem::query()->where('sim_orientation_id', $this->orientationId)->findOrFail($id);
    }

    public function render(): View
    {
        $orientation = $this->orientation();
        $employee = $orientation->employee;
        $role = app(CurrentWorkspace::class)->role();
        $canManage = HrAccess::allows(SimAbility::ManageOrientation) && $orientation->isInProgress();
        $isUnitHead = $canManage && $role === SimRole::UnitHead;
        $done = $orientation->items->filter->isDone()->count();

        return $this->simView('livewire.simulation.hr.orientation-show', 'Orientasi '.$orientation->orientation_number, [
            'orientation' => $orientation,
            'employee' => $employee,
            'groups' => [
                OrientationItemCategory::General->value => $orientation->items->where('category', OrientationItemCategory::General)->values(),
                OrientationItemCategory::Unit->value => $orientation->items->where('category', OrientationItemCategory::Unit)->values(),
            ],
            'categories' => OrientationItemCategory::cases(),
            'canCheck' => [
                OrientationItemCategory::General->value => $canManage && $role === SimRole::HrOfficer,
                OrientationItemCategory::Unit->value => $isUnitHead && $orientation->mentor_employee_id !== null,
            ],
            'isUnitHead' => $isUnitHead,
            'mentorOptions' => $isUnitHead
                ? SimEmployee::query()->where('is_active', true)->where('sim_service_unit_id', $employee->sim_service_unit_id)
                    ->where('profession', $employee->profession)->whereKeyNot($employee->id)->orderBy('employee_number')->get()
                : collect(),
            'done' => $done,
            'total' => $orientation->items->count(),
            'origin' => SimApplicant::query()->with('staffRequest:id,request_number')->where('sim_employee_id', $employee->id)->first(),
            'completerRole' => SimRole::tryFrom((string) $orientation->completer_sim_role)?->label(),
            'credentialLink' => ! $orientation->isInProgress() && HrSettings::for($this->workspace)->requiresLicense($employee->profession),
            'nextStep' => match (true) {
                ! $orientation->isInProgress() => 'Orientasi selesai: pegawai dinyatakan layak bekerja mandiri. Untuk tenaga kesehatan berizin, langkah berikutnya kredensial (KR-2 orientasi kini terpenuhi) agar sah dijadwalkan.',
                $orientation->mentor_employee_id === null => 'Kegiatan umum dicentang Bagian SDM. Kepala Unit menunjuk pendamping dulu sebelum mencentang kegiatan unit.',
                $done < $orientation->items->count() => 'Centang kegiatan yang sudah dijalani: kegiatan umum oleh Bagian SDM, kegiatan unit oleh Kepala Unit.',
                default => 'Semua kegiatan sudah dicentang. Kepala Unit menyatakan pegawai layak bekerja mandiri, atau memperpanjang orientasi dengan tanggal baru.',
            },
            'roleHint' => match (true) {
                ! $canManage => null,
                $role === SimRole::HrOfficer => 'Anda bertugas sebagai Bagian SDM: centang kegiatan orientasi umum.',
                $role === SimRole::UnitHead => 'Anda bertugas sebagai Kepala Unit: tunjuk pendamping, centang kegiatan orientasi unit, lalu lakukan evaluasi akhir.',
                default => null,
            },
        ]);
    }
}
