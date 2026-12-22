<?php

namespace App\Livewire\Simulation\Records;

use App\Enums\MedicalRecordStatus;
use App\Enums\VisitStatus;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimVisit;
use App\Models\SimWorkspace;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Daftar kerja RME: setiap kunjungan yang sudah dilayani beserta status RME-nya.
 * Petugas Pelayanan mencari draf yang perlu diisi, Petugas Rekam Medis mencari yang perlu dicek
 * dan difinalisasi, Petugas Pengodean mencari yang belum dikode.
 */
class Worklist extends Component
{
    use InteractsWithSimulation;
    use WithPagination;

    public const TABS = [
        'todo' => 'Belum final',
        'uncoded' => 'Belum dikode',
        'verified' => 'Terverifikasi',
        'final' => 'Final',
        'all' => 'Semua',
    ];

    #[Url]
    public string $status = 'todo';

    #[Url(as: 'q')]
    public string $search = '';

    public function mount(SimWorkspace $workspace): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();

        if (! array_key_exists($this->status, self::TABS)) {
            $this->status = 'todo';
        }
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function render(): View
    {
        $search = trim($this->search);

        $visits = SimVisit::query()
            ->whereIn('status', [VisitStatus::InService->value, VisitStatus::Done->value])
            ->with(['patient', 'serviceUnit', 'medicalRecord' => fn ($q) => $q->withCount('codes')->with('latestCheck')])
            ->when($search !== '', fn (Builder $q) => $q->where(fn (Builder $q) => $q
                ->where('visit_number', 'like', "%{$search}%")
                ->orWhereHas('patient', fn (Builder $p) => $p->where('name', 'like', "%{$search}%")->orWhere('rm_number', 'like', "%{$search}%"))))
            ->when($this->status === 'todo', fn (Builder $q) => $q->where(fn (Builder $q) => $q
                ->whereDoesntHave('medicalRecord')
                ->orWhereHas('medicalRecord', fn (Builder $r) => $r->where('status', MedicalRecordStatus::Draft->value))))
            ->when($this->status === 'uncoded', fn (Builder $q) => $q
                ->whereHas('medicalRecord', fn (Builder $r) => $r->where('status', '!=', MedicalRecordStatus::Final->value)->whereDoesntHave('codes')))
            ->when($this->status === 'verified', fn (Builder $q) => $q->whereHas('medicalRecord', fn (Builder $r) => $r->where('status', MedicalRecordStatus::Verified->value)))
            ->when($this->status === 'final', fn (Builder $q) => $q->whereHas('medicalRecord', fn (Builder $r) => $r->where('status', MedicalRecordStatus::Final->value)))
            ->orderByDesc('registered_at')
            ->paginate(15);

        return $this->simView('livewire.simulation.records.worklist', 'Daftar RME', [
            'visits' => $visits,
            'tabs' => self::TABS,
        ]);
    }
}
