<?php

namespace App\Livewire\Simulation\Logistics;

use App\Actions\Simulation\Logistics\StartStockOpname;
use App\Enums\StockOpnameStatus;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimStockLocation;
use App\Models\Simulation\SimStockOpname;
use App\Models\SimWorkspace;
use App\Simulation\Logistics\LogisticsAccess;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * U-05C "Stok opname" (dokumen Bu Arum: "Bandingkan hitungan fisik dan saldo sistem. Simpan alasan
 * selisih, persetujuan koreksi, dan saldo setelah koreksi"; keluaran "Berita acara dan koreksi stok").
 */
class OpnameIndex extends Component
{
    use InteractsWithSimulation;
    use WithPagination;

    #[Url(as: 'status')]
    public string $status = '';

    #[Url(as: 'lokasi')]
    public string $location = '';

    public string $startLocation = '';

    public string $startNotes = '';

    public function mount(SimWorkspace $workspace): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        abort_unless(LogisticsAccess::canOpen(), 403, 'Halaman ini untuk peran logistik (U-05C).');
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['status', 'location'], true)) {
            $this->resetPage();
        }
    }

    public function openStart(): void
    {
        $this->resetValidation();
        $this->startLocation = (string) LogisticsAccess::manageableLocations()->first()?->id;
        $this->startNotes = '';
        Flux::modal('start-opname')->show();
    }

    public function start(StartStockOpname $start): void
    {
        $this->validate([
            'startLocation' => ['required', 'integer'],
            'startNotes' => ['nullable', 'string', 'max:500'],
        ], attributes: ['startLocation' => 'lokasi', 'startNotes' => 'catatan']);

        $opname = $this->attempt(fn () => $start->handle(SimStockLocation::query()->findOrFail((int) $this->startLocation), $this->startNotes));

        if ($opname instanceof SimStockOpname) {
            Flux::modal('start-opname')->close();
            Flux::toast('Isi hitungan fisik setiap bets, lalu ajukan untuk disetujui.', heading: "Opname {$opname->opname_number} dimulai; saldo sistem dibekukan", variant: 'success');
            $this->redirectRoute('sim.logistics.opname', [$this->workspace, $opname->id], navigate: true);
        }
    }

    public function render(): View
    {
        $locations = SimStockLocation::query()->orderBy('id')->get();
        $locationFilter = $locations->firstWhere('code', $this->location);

        $opnames = SimStockOpname::query()
            ->with(['location', 'counter:id,name', 'lines'])
            ->when(StockOpnameStatus::tryFrom($this->status), fn ($q, StockOpnameStatus $status) => $q->where('status', $status->value))
            ->when($locationFilter, fn ($q) => $q->where('sim_stock_location_id', $locationFilter?->id))
            ->latest('started_at')
            ->latest('id')
            ->paginate(15);

        $manageable = LogisticsAccess::manageableLocations();

        return $this->simView('livewire.simulation.logistics.opname-index', 'Stok Opname', [
            'opnames' => $opnames,
            'locations' => $locations,
            'statuses' => StockOpnameStatus::cases(),
            'manageable' => $manageable,
            'canStart' => $manageable->isNotEmpty(),
        ]);
    }
}
