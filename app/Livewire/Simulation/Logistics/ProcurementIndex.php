<?php

namespace App\Livewire\Simulation\Logistics;

use App\Actions\Simulation\Logistics\ClosePurchaseOrder;
use App\Actions\Simulation\Logistics\PrepareProcurementPlan;
use App\Actions\Simulation\Logistics\PrepareReorderPlan;
use App\Actions\Simulation\Logistics\SaveDemandProposal;
use App\Enums\ProcurementPlanKind;
use App\Enums\ProcurementPlanStatus;
use App\Enums\PurchaseOrderStatus;
use App\Enums\SimAbility;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimDemandProposal;
use App\Models\Simulation\SimItem;
use App\Models\Simulation\SimProcurementPlan;
use App\Models\Simulation\SimPurchaseOrder;
use App\Models\Simulation\SimStockLocation;
use App\Models\SimWorkspace;
use App\Simulation\Logistics\LogisticsAccess;
use App\Simulation\Logistics\ProcurementPlanner;
use App\Simulation\Logistics\ReorderPlanner;
use Carbon\CarbonImmutable;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * U-05C "Perencanaan dan pengadaan" (dokumen Bu Arum: "Gunakan saldo, konsumsi, dan usulan unit untuk
 * merencanakan kebutuhan. Catat persetujuan, pesanan, kuantitas, harga, dan status pemenuhan";
 * keluaran "Usulan kebutuhan dan pesanan"). Tab: usulan unit, rencana kebutuhan, pemesanan ulang
 * (Tahap 3, titik pesan ulang, rancangan 18), pesanan.
 */
class ProcurementIndex extends Component
{
    use InteractsWithSimulation;
    use WithPagination;

    public const TABS = ['usulan' => 'Usulan unit', 'rencana' => 'Rencana kebutuhan', 'ulang' => 'Pemesanan ulang', 'pesanan' => 'Pesanan'];

    #[Url(as: 'tab')]
    public string $tab = 'usulan';

    /** Bulan usulan yang ditampilkan (YYYY-MM). */
    #[Url(as: 'bulan')]
    public string $month = '';

    #[Url(as: 'status')]
    public string $status = '';

    // Formulir usulan unit
    public ?int $proposalId = null;

    public string $proposalUnit = '';

    public string $proposalItem = '';

    public string $proposalMonth = '';

    public string $proposalQuantity = '';

    public string $proposalUnitType = 'base';

    public string $proposalNote = '';

    // Formulir susun rencana
    public string $planMonth = '';

    public string $planNotes = '';

    // Formulir tutup pesanan
    public ?int $closeOrderId = null;

    public string $closeReason = '';

    public function mount(SimWorkspace $workspace): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        abort_unless(LogisticsAccess::canOpen(), 403, 'Halaman ini untuk peran logistik (U-05C).');

        if (! array_key_exists($this->tab, self::TABS)) {
            $this->tab = 'usulan';
        }

        if (self::parseMonth($this->month) === null) {
            $this->month = now()->startOfMonth()->addMonth()->format('Y-m');
        }
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['tab', 'status'], true)) {
            $this->resetPage();
        }
    }

    /** "2027-03" → 1 Mar 2027 (null bila bukan bulan yang sah). */
    public static function parseMonth(string $value): ?CarbonImmutable
    {
        if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $value) !== 1) {
            return null;
        }

        return CarbonImmutable::createFromFormat('!Y-m', $value)?->startOfMonth() ?: null;
    }

    public function openProposal(): void
    {
        $this->resetValidation();
        $this->proposalId = null;
        $this->proposalUnit = (string) DistributionIndex::units()->first()?->id;
        $this->proposalItem = '';
        $this->proposalMonth = $this->month;
        $this->proposalQuantity = '';
        $this->proposalUnitType = 'base';
        $this->proposalNote = '';
        Flux::modal('proposal-form')->show();
    }

    public function editProposal(int $id): void
    {
        $proposal = SimDemandProposal::query()->findOrFail($id);
        $this->resetValidation();
        $this->proposalId = $proposal->id;
        $this->proposalUnit = (string) $proposal->sim_stock_location_id;
        $this->proposalItem = (string) $proposal->sim_item_id;
        $this->proposalMonth = $proposal->period->format('Y-m');
        $this->proposalQuantity = (string) $proposal->quantity;
        $this->proposalUnitType = 'base';
        $this->proposalNote = (string) $proposal->note;
        Flux::modal('proposal-form')->show();
    }

    public function saveProposal(SaveDemandProposal $save): void
    {
        $this->validate([
            'proposalUnit' => ['required', 'integer'],
            'proposalItem' => ['required', 'integer'],
            'proposalMonth' => ['required', 'date_format:Y-m'],
            'proposalQuantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'proposalUnitType' => ['required', 'in:base,package'],
            'proposalNote' => ['nullable', 'string', 'max:500'],
        ], attributes: ['proposalUnit' => 'unit', 'proposalItem' => 'barang', 'proposalMonth' => 'bulan', 'proposalQuantity' => 'jumlah', 'proposalNote' => 'catatan']);

        $item = SimItem::query()->findOrFail((int) $this->proposalItem);
        $period = self::parseMonth($this->proposalMonth) ?? now()->toImmutable()->startOfMonth();

        // Saat mengubah dan barang/unit/bulan diganti, usulan lama dihapus dulu supaya tidak tersisa dua.
        $previous = $this->proposalId === null ? null : SimDemandProposal::query()->with(['location', 'item'])->find($this->proposalId);

        $proposal = $this->attempt(function () use ($save, $item, $period, $previous) {
            $unit = SimStockLocation::query()->findOrFail((int) $this->proposalUnit);

            if ($previous !== null && ($previous->sim_stock_location_id !== $unit->id || $previous->sim_item_id !== $item->id || ! $previous->period->equalTo($period))) {
                $save->handle($previous->location, $previous->item, $previous->period, 0);
            }

            return $save->handle($unit, $item, $period, $item->toBaseQuantity((int) $this->proposalQuantity, $this->proposalUnitType === 'package'), $this->proposalNote);
        });

        if ($proposal instanceof SimDemandProposal) {
            Flux::modal('proposal-form')->close();
            $this->month = $period->format('Y-m');
            Flux::toast("Usulan {$item->name} untuk {$period->translatedFormat('F Y')} disimpan.", variant: 'success');
        }
    }

    public function deleteProposal(int $id, SaveDemandProposal $save): void
    {
        $proposal = SimDemandProposal::query()->with(['location', 'item'])->findOrFail($id);
        $deleted = $this->attempt(fn () => $save->handle($proposal->location, $proposal->item, $proposal->period, 0) ?? true);

        if ($deleted === true) {
            Flux::toast("Usulan {$proposal->item->name} dari {$proposal->location->name} dihapus.", variant: 'success');
        }
    }

    public function openPlan(): void
    {
        $this->resetValidation();
        $this->planMonth = $this->month;
        $this->planNotes = '';
        Flux::modal('plan-form')->show();
    }

    public function preparePlan(PrepareProcurementPlan $prepare): void
    {
        $this->validate([
            'planMonth' => ['required', 'date_format:Y-m'],
            'planNotes' => ['nullable', 'string', 'max:500'],
        ], attributes: ['planMonth' => 'bulan', 'planNotes' => 'catatan']);

        $plan = $this->attempt(fn () => $prepare->handle(self::parseMonth($this->planMonth) ?? now()->toImmutable(), $this->planNotes));

        if ($plan instanceof SimProcurementPlan) {
            Flux::modal('plan-form')->close();
            Flux::toast('Periksa jumlah usulan, lalu ajukan untuk disetujui.', heading: "Rencana kebutuhan {$plan->plan_number} disusun dari rumus", variant: 'success');
            $this->redirectRoute('sim.logistics.plan', [$this->workspace, $plan->id], navigate: true);
        }
    }

    /** Susun usulan pemesanan ulang RPU- dari semua barang yang mencapai titik pesan ulang. */
    public function prepareReorder(PrepareReorderPlan $prepare): void
    {
        $plan = $this->attempt(fn () => $prepare->handle());

        if ($plan instanceof SimProcurementPlan) {
            Flux::toast('Periksa jumlah usulan, lalu ajukan untuk disetujui.', heading: "Usulan pemesanan ulang {$plan->plan_number} disusun", variant: 'success');
            $this->redirectRoute('sim.logistics.plan', [$this->workspace, $plan->id], navigate: true);
        }
    }

    public function openClose(int $orderId): void
    {
        $this->resetValidation();
        $this->closeOrderId = SimPurchaseOrder::query()->findOrFail($orderId)->id;
        $this->closeReason = '';
        Flux::modal('close-order')->show();
    }

    public function closeOrder(ClosePurchaseOrder $close): void
    {
        $this->validate(['closeReason' => ['required', 'string', 'min:5', 'max:500']], attributes: ['closeReason' => 'alasan']);

        $order = $this->attempt(fn () => $close->handle(SimPurchaseOrder::query()->findOrFail((int) $this->closeOrderId), $this->closeReason));

        if ($order instanceof SimPurchaseOrder) {
            Flux::modal('close-order')->close();
            Flux::toast("Pesanan {$order->po_number} ditutup. Sisanya tidak akan diterima lagi.", variant: 'success');
        }
    }

    public function render(): View
    {
        $month = self::parseMonth($this->month) ?? now()->toImmutable()->startOfMonth();
        $proposals = null;
        $plans = null;
        $orders = null;
        $reorderRows = null;
        $proposalTotals = [];
        $lockedBy = null;

        if ($this->tab === 'usulan') {
            $proposals = SimDemandProposal::query()
                ->with(['location', 'item', 'proposer:id,name'])
                ->whereDate('period', $month->toDateString())
                ->join('sim_items', 'sim_items.id', '=', 'sim_demand_proposals.sim_item_id')
                ->orderBy('sim_items.code')
                ->orderBy('sim_demand_proposals.sim_stock_location_id')
                ->select('sim_demand_proposals.*')
                ->get();

            foreach ($proposals->groupBy('sim_item_id') as $rows) {
                $proposalTotals[] = ['item' => $rows->first()->item, 'quantity' => (int) $rows->sum('quantity'), 'units' => $rows->count()];
            }

            $lockedBy = SimProcurementPlan::query()
                ->where('kind', ProcurementPlanKind::Monthly->value)
                ->whereDate('period', $month->toDateString())
                ->whereIn('status', [ProcurementPlanStatus::Submitted->value, ProcurementPlanStatus::Approved->value])
                ->first();
        } elseif ($this->tab === 'rencana' || $this->tab === 'ulang') {
            $reorder = $this->tab === 'ulang';
            $reorderRows = $reorder ? app(ReorderPlanner::class)->rows() : null;
            $plans = SimProcurementPlan::query()
                ->where('kind', ($reorder ? ProcurementPlanKind::Reorder : ProcurementPlanKind::Monthly)->value)
                ->with(['lines', 'preparer:id,name', 'decider:id,name'])
                ->withCount('orders')
                ->when(ProcurementPlanStatus::tryFrom($this->status), fn ($q, ProcurementPlanStatus $status) => $q->where('status', $status->value))
                ->latest('period')
                ->latest('id')
                ->paginate(15);
        } else {
            $orders = SimPurchaseOrder::query()
                ->with(['supplier', 'location', 'plan:id,plan_number', 'lines.item'])
                ->when(PurchaseOrderStatus::tryFrom($this->status), fn ($q, PurchaseOrderStatus $status) => $q->where('status', $status->value))
                ->latest('ordered_at')
                ->latest('id')
                ->paginate(15);
        }

        $selectedItem = $this->proposalItem === '' ? null : SimItem::query()->find((int) $this->proposalItem);

        return $this->simView('livewire.simulation.logistics.procurement-index', 'Perencanaan & Pengadaan', [
            'monthDate' => $month,
            'proposals' => $proposals,
            'proposalTotals' => $proposalTotals,
            'lockedBy' => $lockedBy,
            'plans' => $plans,
            'reorderRows' => $reorderRows,
            'reorderDraft' => $this->tab === 'ulang' ? SimProcurementPlan::query()->where('kind', ProcurementPlanKind::Reorder->value)->where('status', ProcurementPlanStatus::Draft->value)->first() : null,
            'orders' => $orders,
            'planStatuses' => ProcurementPlanStatus::cases(),
            'orderStatuses' => PurchaseOrderStatus::cases(),
            'units' => DistributionIndex::units(),
            'items' => SimItem::query()->stockable()->where('is_active', true)->orderBy('code')->get(),
            'selectedItem' => $selectedItem,
            'canPropose' => LogisticsAccess::allows(SimAbility::RequestStock),
            'canProcure' => LogisticsAccess::allows(SimAbility::ManageProcurement),
            'firstMonth' => ProcurementPlanner::firstPlannableMonth()->format('Y-m'),
            'closingOrder' => $this->closeOrderId === null ? null : SimPurchaseOrder::query()->with('lines.item')->find($this->closeOrderId),
        ]);
    }
}
