<?php

namespace App\Livewire\Simulation;

use App\Enums\BedStatus;
use App\Enums\QueueStatus;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimAdmission;
use App\Models\Simulation\SimBed;
use App\Models\Simulation\SimFacility;
use App\Models\Simulation\SimProgramActivity;
use App\Models\Simulation\SimProgramTarget;
use App\Models\Simulation\SimQueueTicket;
use App\Models\Simulation\SimVisit;
use App\Models\SimWorkspace;
use App\Simulation\CurrentWorkspace;
use App\Simulation\SimGate;
use App\Support\SimNavigation;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class Home extends Component
{
    use InteractsWithSimulation;

    public function mount(SimWorkspace $workspace): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
    }

    public function render(): View
    {
        $today = now()->toDateString();
        $facility = SimFacility::query()->orderBy('id')->first();

        return $this->simView('livewire.simulation.home', 'Beranda fasilitas', [
            'stats' => [
                'visits' => SimVisit::query()->whereDate('registered_at', $today)->count(),
                'waiting' => SimQueueTicket::query()->whereDate('queue_date', $today)->whereIn('status', [QueueStatus::Waiting->value, QueueStatus::Called->value])->count(),
                ...($facility?->isPuskesmas() ? [
                    // Ruang Puskesmas: sasaran & kegiatan program menggantikan angka rawat inap (rancangan 14).
                    'targets' => SimProgramTarget::query()->active()->count(),
                    'activities' => SimProgramActivity::query()->whereDate('held_on', '>=', now()->startOfMonth()->toDateString())->whereDate('held_on', '<=', $today)->count(),
                ] : [
                    'inpatients' => SimAdmission::query()->whereNull('discharged_at')->count(),
                    'freeBeds' => SimBed::query()->where('status', BedStatus::Available->value)->count(),
                ]),
            ],
            'recent' => SimVisit::query()->with(['patient', 'serviceUnit'])->latest('registered_at')->limit(8)->get(),
            'facility' => $facility,
            'shortcuts' => SimNavigation::for(app(SimGate::class), app(CurrentWorkspace::class)->isSupervisor(), $facility?->type),
            'steps' => $this->workspace->session->scenario->steps()->orderBy('position')->get(),
        ]);
    }
}
