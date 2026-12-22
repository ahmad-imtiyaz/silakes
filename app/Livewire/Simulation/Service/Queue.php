<?php

namespace App\Livewire\Simulation\Service;

use App\Actions\Simulation\Registration\CallQueueTicket;
use App\Actions\Simulation\Registration\SkipQueueTicket;
use App\Actions\Simulation\Registration\StartService;
use App\Enums\QueueStatus;
use App\Enums\ServiceUnitType;
use App\Enums\SimAbility;
use App\Enums\VisitStatus;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimQueueTicket;
use App\Models\Simulation\SimServiceUnit;
use App\Models\Simulation\SimVisit;
use App\Models\SimWorkspace;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * @property-read Collection<int, SimServiceUnit> $units
 * @property-read ?SimServiceUnit $unit
 * @property-read Collection<int, SimVisit> $visits
 */
class Queue extends Component
{
    use InteractsWithSimulation;

    #[Url(as: 'unit')]
    public ?int $unitId = null;

    public function mount(SimWorkspace $workspace): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        // Buka unit yang sedang ada pasiennya; bila semua kosong, poli pertama.
        $this->unitId ??= ($this->units->first(fn (SimServiceUnit $u) => $u->active_count > 0) ?? $this->units->first())?->id;
    }

    /**
     * @return Collection<int, SimServiceUnit>
     */
    #[Computed]
    public function units(): Collection
    {
        return SimServiceUnit::query()
            ->whereIn('type', [ServiceUnitType::OutpatientClinic->value, ServiceUnitType::Emergency->value])
            ->withCount(['visits as active_count' => fn ($q) => $q->whereIn('status', VisitStatus::activeValues())])
            ->orderByDesc('type')->orderBy('name')->get();
    }

    #[Computed]
    public function unit(): ?SimServiceUnit
    {
        return $this->units->firstWhere('id', $this->unitId);
    }

    /**
     * Kunjungan aktif di unit terpilih, urut nomor antrean / waktu daftar.
     *
     * @return Collection<int, SimVisit>
     */
    #[Computed]
    public function visits(): Collection
    {
        return SimVisit::query()
            ->where('sim_service_unit_id', $this->unitId)
            ->whereIn('status', VisitStatus::activeValues())
            ->with(['patient', 'doctor', 'payer', 'queueTickets' => fn ($q) => $q->where('sim_service_unit_id', $this->unitId)->latest('id')])
            ->orderBy('registered_at')
            ->get();
    }

    public function selectUnit(int $id): void
    {
        $this->unitId = $id;
        unset($this->unit, $this->visits);
    }

    // Catatan: jangan beri nama call()/set()/toggle(): bentrok dengan fungsi bawaan $wire Livewire.
    public function callTicket(int $ticketId, CallQueueTicket $call): void
    {
        $ticket = SimQueueTicket::query()->findOrFail($ticketId);
        $this->attempt(fn () => $call->handle($ticket), "Nomor {$ticket->number} dipanggil.");
    }

    public function skipTicket(int $ticketId, SkipQueueTicket $skip): void
    {
        $ticket = SimQueueTicket::query()->findOrFail($ticketId);
        $this->attempt(fn () => $skip->handle($ticket), "Nomor {$ticket->number} dilewati. Bisa dipanggil ulang.");
    }

    public function startService(int $visitId, StartService $start): void
    {
        $visit = $this->attempt(fn () => $start->handle(SimVisit::query()->findOrFail($visitId)));

        if ($visit !== null) {
            $this->redirectRoute('sim.visit', [$this->workspace, $visit->id], navigate: true);
        }
    }

    public function render(): View
    {
        return $this->simView('livewire.simulation.service.queue', 'Antrean & poli', [
            'canServe' => $this->allows(SimAbility::ServeVisit),
            'waiting' => $this->visits->filter(fn (SimVisit $v) => $v->status !== VisitStatus::InService),
            'inService' => $this->visits->filter(fn (SimVisit $v) => $v->status === VisitStatus::InService),
            'queueStatus' => QueueStatus::class,
        ]);
    }
}
