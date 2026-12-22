<?php

namespace App\Livewire\Simulation\Service;

use App\Actions\Simulation\Ancillary\CompleteAncillaryOrder;
use App\Actions\Simulation\Ancillary\StartAncillaryOrder;
use App\Enums\AncillaryOrderStatus;
use App\Enums\SimAbility;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimAncillaryOrder;
use App\Models\SimWorkspace;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * @property-read Collection<int, SimAncillaryOrder> $orders
 */
class Ancillary extends Component
{
    use InteractsWithSimulation;

    #[Url]
    public string $status = 'active';

    public function mount(SimWorkspace $workspace): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
    }

    /**
     * @return Collection<int, SimAncillaryOrder>
     */
    #[Computed]
    public function orders(): Collection
    {
        return SimAncillaryOrder::query()
            ->with(['visit.patient', 'visit.serviceUnit', 'serviceUnit', 'serviceType'])
            ->when($this->status === 'active', fn ($q) => $q->whereIn('status', [AncillaryOrderStatus::Requested->value, AncillaryOrderStatus::Processing->value]))
            ->when($this->status === 'done', fn ($q) => $q->where('status', AncillaryOrderStatus::Done->value))
            ->orderBy('requested_at', $this->status === 'done' ? 'desc' : 'asc')
            ->limit(50)
            ->get();
    }

    public function startOrder(int $id, StartAncillaryOrder $start): void
    {
        $this->attempt(fn () => $start->handle(SimAncillaryOrder::query()->findOrFail($id)), 'Pemeriksaan sedang diproses.');
        unset($this->orders);
    }

    public function completeOrder(int $id, CompleteAncillaryOrder $complete): void
    {
        $this->attempt(fn () => $complete->handle(SimAncillaryOrder::query()->findOrFail($id)), 'Hasil dikirim dan layanan dicatat ke kunjungan.');
        unset($this->orders);
    }

    public function render(): View
    {
        return $this->simView('livewire.simulation.service.ancillary', 'Pelayanan penunjang', [
            'canProcess' => $this->allows(SimAbility::ProcessAncillary),
        ]);
    }
}
