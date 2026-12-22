<?php

namespace App\Livewire\Simulation\Reports;

use App\Enums\ReportStatus;
use App\Enums\SimAbility;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimReport;
use App\Models\SimWorkspace;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Daftar laporan U-03 yang tersimpan (draf & final).
 */
class ReportIndex extends Component
{
    use InteractsWithSimulation;
    use WithPagination;

    #[Url(as: 'status')]
    public string $status = 'semua';

    public function mount(SimWorkspace $workspace): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        abort_unless(Dashboard::canOpen(), 403, 'Halaman ini untuk Operator Data, Analis, dan Pimpinan.');
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function render(): View
    {
        $reports = SimReport::query()
            ->with(['generator:id,name', 'finalizer:id,name'])
            ->when($this->status === 'draf', fn ($q) => $q->where('status', ReportStatus::Draft->value))
            ->when($this->status === 'final', fn ($q) => $q->where('status', ReportStatus::Final->value))
            ->latest('id')
            ->paginate(15);

        return $this->simView('livewire.simulation.reports.report-index', 'Laporan', [
            'reports' => $reports,
            'canManage' => $this->allows(SimAbility::ManageReports),
            'counts' => [
                'semua' => SimReport::query()->count(),
                'draf' => SimReport::query()->where('status', ReportStatus::Draft->value)->count(),
                'final' => SimReport::query()->where('status', ReportStatus::Final->value)->count(),
            ],
        ]);
    }
}
