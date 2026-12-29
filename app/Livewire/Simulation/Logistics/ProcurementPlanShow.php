<?php

namespace App\Livewire\Simulation\Logistics;

use App\Actions\Simulation\Logistics\CreatePurchaseOrder;
use App\Actions\Simulation\Logistics\DecideProcurementPlan;
use App\Actions\Simulation\Logistics\ReviseProcurementPlan;
use App\Enums\ProcurementPlanStatus;
use App\Enums\SimAbility;
use App\Enums\SimRole;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimProcurementPlan;
use App\Models\Simulation\SimProcurementPlanLine;
use App\Models\Simulation\SimPurchaseOrder;
use App\Models\Simulation\SimSupplier;
use App\Models\SimWorkspace;
use App\Simulation\Logistics\LogisticsAccess;
use App\Simulation\Logistics\ProcurementPlanner;
use Carbon\CarbonImmutable;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Satu rencana kebutuhan: angka rumus per barang (saldo layak, konsumsi bulan lalu, usulan unit,
 * stok minimum), jumlah usulan yang bisa diubah dengan alasan, persetujuan, lalu pesanan per pemasok.
 */
class ProcurementPlanShow extends Component
{
    use InteractsWithSimulation;

    #[Locked]
    public int $planId;

    /** Tampilkan hanya barang yang perlu dipesan (hasil rumus atau jumlah usulan > 0). */
    public bool $onlyNeeded = true;

    /** @var array<int, array{proposed_quantity: string, adjust_reason: string, unit_price: string}> id baris => isian */
    public array $edits = [];

    public string $notes = '';

    public string $decisionNote = '';

    // Formulir pesanan
    public string $orderSupplier = '';

    /** @var array<int, array{quantity: string, unit_price: string}> id barang => isian */
    public array $orderLines = [];

    public string $orderNotes = '';

    /** Tanggal janji datang (Y-m-d); bawaan hari ini + waktu tunggu pemasok. */
    public string $orderExpectedAt = '';

    public function mount(SimWorkspace $workspace, int $plan): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        abort_unless(LogisticsAccess::canOpen(), 403, 'Halaman ini untuk peran logistik (U-05C).');
        $this->planId = SimProcurementPlan::query()->findOrFail($plan)->id;
        $this->fillEdits();
    }

    private function fillEdits(): void
    {
        $plan = $this->plan();
        $this->notes = (string) $plan->notes;
        $this->edits = $plan->lines->mapWithKeys(fn (SimProcurementPlanLine $line) => [$line->id => [
            'proposed_quantity' => (string) $line->proposed_quantity,
            'adjust_reason' => (string) $line->adjust_reason,
            'unit_price' => (string) (float) $line->unit_price,
        ]])->all();
    }

    public function save(ReviseProcurementPlan $revise): void
    {
        if ($this->saveEdits($revise) instanceof SimProcurementPlan) {
            Flux::toast('Perubahan rencana disimpan.', variant: 'success');
        }
    }

    private function saveEdits(ReviseProcurementPlan $revise): ?SimProcurementPlan
    {
        $this->validate([
            'edits.*.proposed_quantity' => ['required', 'integer', 'min:0', 'max:1000000'],
            'edits.*.adjust_reason' => ['nullable', 'string', 'max:300'],
            'edits.*.unit_price' => ['nullable', 'numeric', 'min:0', 'max:100000000'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], attributes: ['edits.*.proposed_quantity' => 'jumlah usulan', 'edits.*.adjust_reason' => 'alasan', 'edits.*.unit_price' => 'perkiraan harga', 'notes' => 'catatan']);

        $lines = [];
        foreach ($this->edits as $id => $edit) {
            $lines[(int) $id] = [
                'proposed_quantity' => (int) $edit['proposed_quantity'],
                'adjust_reason' => $edit['adjust_reason'],
                'unit_price' => $edit['unit_price'],
            ];
        }

        return $this->attempt(fn () => $revise->update($this->plan(), $lines, $this->notes));
    }

    public function recalculate(ReviseProcurementPlan $revise): void
    {
        if (($plan = $this->attempt(fn () => $revise->recalculate($this->plan()))) instanceof SimProcurementPlan) {
            $this->fillEdits();
            Flux::toast($plan->isReorder()
                ? 'Usulan dihitung ulang dengan stok, jumlah dalam proses, dan pemakaian 30 hari terbaru. Jumlah yang sudah diubah dengan alasan tetap.'
                : 'Rencana dihitung ulang dengan saldo, konsumsi, dan usulan unit terbaru. Jumlah yang sudah diubah dengan alasan tetap.', variant: 'success');
        }
    }

    public function submit(ReviseProcurementPlan $revise): void
    {
        if (! $this->saveEdits($revise) instanceof SimProcurementPlan) {
            return;
        }

        if (($plan = $this->attempt(fn () => $revise->submit($this->plan()))) instanceof SimProcurementPlan) {
            Flux::toast($plan->isReorder()
                ? 'Usulan pemesanan ulang diajukan. Menunggu keputusan Pemberi Persetujuan; jumlahnya kini terhitung "dalam proses".'
                : 'Rencana diajukan. Menunggu keputusan Pemberi Persetujuan; usulan unit bulan ini terkunci.', variant: 'success');
        }
    }

    public function openApprove(): void
    {
        $this->resetValidation();
        $this->decisionNote = '';
        Flux::modal('approve-plan')->show();
    }

    public function openReject(): void
    {
        $this->resetValidation();
        $this->decisionNote = '';
        Flux::modal('reject-plan')->show();
    }

    public function approve(DecideProcurementPlan $decide): void
    {
        $this->validate(['decisionNote' => ['nullable', 'string', 'max:500']]);

        if ($this->attempt(fn () => $decide->approve($this->plan(), $this->decisionNote)) instanceof SimProcurementPlan) {
            Flux::modal('approve-plan')->close();
            Flux::toast('Rencana disetujui. Petugas Pengadaan bisa membuat pesanan.', variant: 'success');
        }
    }

    public function reject(DecideProcurementPlan $decide): void
    {
        $this->validate(['decisionNote' => ['required', 'string', 'min:5', 'max:500']], attributes: ['decisionNote' => 'alasan penolakan']);

        if ($this->attempt(fn () => $decide->reject($this->plan(), $this->decisionNote)) instanceof SimProcurementPlan) {
            Flux::modal('reject-plan')->close();
            Flux::toast('Rencana ditolak. Petugas Pengadaan bisa menyusun rencana baru untuk bulan ini.', variant: 'success');
        }
    }

    /** Buka formulir pesanan dari satu kelompok usulan (pemasok utama + gudang). */
    public function openOrder(int $group, ProcurementPlanner $planner): void
    {
        $suggestion = $planner->orderSuggestions($this->plan())[$group] ?? null;

        if ($suggestion === null) {
            return;
        }

        $this->resetValidation();
        $this->orderSupplier = (string) ($suggestion['supplier']->id ?? SimSupplier::query()->orderBy('code')->value('id'));
        $this->orderLines = [];
        foreach ($suggestion['lines'] as $line) {
            $this->orderLines[$line['item']->id] = ['quantity' => (string) $line['quantity'], 'unit_price' => (string) $line['unit_price']];
        }
        $this->orderNotes = '';
        $this->updatedOrderSupplier();
        Flux::modal('order-form')->show();
    }

    /** Ganti pemasok → tanggal janji datang bawaan mengikuti waktu tunggu pemasok itu. */
    public function updatedOrderSupplier(): void
    {
        $supplier = SimSupplier::query()->find((int) $this->orderSupplier);
        $this->orderExpectedAt = today()->addDays($supplier?->lead_time_days ?? 0)->toDateString();
    }

    public function createOrder(CreatePurchaseOrder $create): void
    {
        $this->validate([
            'orderSupplier' => ['required', 'integer'],
            'orderLines.*.quantity' => ['required', 'integer', 'min:0', 'max:1000000'],
            'orderLines.*.unit_price' => ['required', 'numeric', 'min:0', 'max:100000000'],
            'orderNotes' => ['nullable', 'string', 'max:500'],
            'orderExpectedAt' => ['required', 'date_format:Y-m-d'],
        ], attributes: ['orderSupplier' => 'pemasok', 'orderLines.*.quantity' => 'jumlah', 'orderLines.*.unit_price' => 'harga satuan', 'orderNotes' => 'catatan', 'orderExpectedAt' => 'tanggal janji datang']);

        $lines = [];
        foreach ($this->orderLines as $itemId => $line) {
            $lines[(int) $itemId] = ['quantity' => (int) $line['quantity'], 'unit_price' => $line['unit_price']];
        }

        $order = $this->attempt(fn () => $create->handle($this->plan(), SimSupplier::query()->findOrFail((int) $this->orderSupplier), $lines, $this->orderNotes, CarbonImmutable::parse($this->orderExpectedAt)));

        if ($order instanceof SimPurchaseOrder) {
            Flux::modal('order-form')->close();
            Flux::toast("Pesanan {$order->po_number} dibuat ke {$order->supplier->name}, dijanjikan datang {$order->expected_at->translatedFormat('d M Y')}. Gudang menerimanya di menu Penerimaan.", variant: 'success');
        }
    }

    private function plan(): SimProcurementPlan
    {
        return SimProcurementPlan::query()
            ->with(['lines' => fn ($q) => $q->join('sim_items', 'sim_items.id', '=', 'sim_procurement_plan_lines.sim_item_id')->orderBy('sim_items.code')->select('sim_procurement_plan_lines.*'), 'lines.item.defaultSupplier', 'lines.item.warehouse', 'preparer:id,name', 'decider:id,name'])
            ->findOrFail($this->planId);
    }

    public function render(ProcurementPlanner $planner): View
    {
        $plan = $this->plan();
        $status = $plan->status;
        $canEdit = $status === ProcurementPlanStatus::Draft && LogisticsAccess::allows(SimAbility::ManageProcurement);
        $lines = $this->onlyNeeded
            ? $plan->lines->filter(fn (SimProcurementPlanLine $line) => $line->calculated_quantity > 0 || $line->proposed_quantity > 0 || (int) ($this->edits[$line->id]['proposed_quantity'] ?? 0) > 0)
            : $plan->lines;
        $approved = $status === ProcurementPlanStatus::Approved;

        $reorder = $plan->isReorder();

        return $this->simView('livewire.simulation.logistics.procurement-plan-show', ($reorder ? 'Usulan ' : 'Rencana ').$plan->plan_number, [
            'reorder' => $reorder,
            'plan' => $plan,
            'lines' => $lines,
            'hiddenCount' => $plan->lines->count() - $lines->count(),
            'preparerRole' => SimRole::tryFrom((string) $plan->preparer_sim_role)?->label(),
            'canEdit' => $canEdit,
            'canDecide' => $status === ProcurementPlanStatus::Submitted && LogisticsAccess::allows(SimAbility::ApproveLogistics),
            'canOrder' => $approved && LogisticsAccess::allows(SimAbility::ManageProcurement),
            'ordered' => $approved ? $planner->orderedQuantities($plan) : [],
            'suggestions' => $approved ? $planner->orderSuggestions($plan) : [],
            'orders' => SimPurchaseOrder::query()->with(['supplier', 'location', 'lines.item'])->where('sim_procurement_plan_id', $plan->id)->orderBy('id')->get(),
            'suppliers' => SimSupplier::query()->orderBy('code')->get(),
            'nextStep' => $reorder ? match ($status) {
                ProcurementPlanStatus::Draft => 'Periksa jumlah usulan. Jumlah yang berbeda dari hasil rumus wajib diberi alasan. Setelah itu ajukan ke Pemberi Persetujuan.',
                ProcurementPlanStatus::Submitted => 'Menunggu keputusan Pemberi Persetujuan. Jumlah usulan sudah terhitung "dalam proses", jadi barang ini tidak diusulkan dua kali.',
                ProcurementPlanStatus::Approved => 'Disetujui. Buat pesanan ke pemasok; tanggal janji datang dipakai untuk menilai ketepatan waktu pemasok.',
                ProcurementPlanStatus::Rejected => 'Ditolak. Usulan ini tidak bisa diubah; susun usulan pemesanan ulang baru bila masih diperlukan.',
            } : match ($status) {
                ProcurementPlanStatus::Draft => 'Periksa jumlah usulan. Jumlah yang berbeda dari hasil rumus wajib diberi alasan. Setelah itu ajukan ke Pemberi Persetujuan.',
                ProcurementPlanStatus::Submitted => 'Menunggu keputusan Pemberi Persetujuan. Usulan unit bulan ini terkunci.',
                ProcurementPlanStatus::Approved => 'Disetujui. Buat pesanan per pemasok dan gudang dari sisa rencana yang belum dipesan.',
                ProcurementPlanStatus::Rejected => 'Ditolak. Rencana ini tidak bisa diubah; susun rencana baru untuk bulan yang sama.',
            },
        ]);
    }
}
