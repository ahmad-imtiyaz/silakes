<?php

namespace App\Livewire\Simulation\Billing;

use App\Actions\Simulation\Billing\GenerateBill;
use App\Enums\BillAdjustmentStatus;
use App\Enums\BillStatus;
use App\Enums\SimAbility;
use App\Enums\VisitServiceStatus;
use App\Enums\VisitStatus;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimBill;
use App\Models\Simulation\SimBillAdjustment;
use App\Models\Simulation\SimPayment;
use App\Models\Simulation\SimVisit;
use App\Models\SimWorkspace;
use App\Simulation\CurrentWorkspace;
use App\Simulation\Finance\FinanceReports;
use App\Simulation\SimGate;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Daftar tagihan (U-05B): kunjungan yang siap ditagih, tagihan belum lunas, yang sudah lunas,
 * koreksi rincian tagihan (KTG-), dan daftar piutang simulasi (U-05B lanjutan).
 */
class BillIndex extends Component
{
    use InteractsWithSimulation;
    use WithPagination;

    public const TABS = ['siap' => 'Siap ditagih', 'belum' => 'Belum lunas', 'lunas' => 'Lunas', 'semua' => 'Semua tagihan', 'koreksi' => 'Koreksi rincian', 'piutang' => 'Piutang'];

    #[Url(as: 'tab')]
    public string $tab = 'siap';

    #[Url(as: 'cari')]
    public string $search = '';

    public function mount(SimWorkspace $workspace): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        abort_unless(self::canOpen(), 403, 'Halaman ini untuk Kasir dan Pimpinan.');

        if (! array_key_exists($this->tab, self::TABS)) {
            $this->tab = 'siap';
        }
    }

    public function updatedTab(): void
    {
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function generate(int $visitId, GenerateBill $generate): void
    {
        $bill = $this->attempt(fn () => $generate->handle(SimVisit::query()->findOrFail($visitId)), 'Tagihan dibuat dari layanan yang sudah selesai.');

        if ($bill !== null) {
            $this->redirectRoute('sim.billing.show', [$this->workspace, $bill->id], navigate: true);
        }
    }

    public function render(FinanceReports $reports): View
    {
        $term = trim($this->search);

        $visits = $this->tab === 'siap'
            ? SimVisit::query()
                ->with(['patient', 'serviceUnit', 'payer'])
                ->where('status', VisitStatus::Done->value)
                ->whereDoesntHave('bill')
                ->withCount(['services as billable_count' => fn (Builder $q) => $q->where('status', VisitServiceStatus::Done->value)])
                ->withSum(['services as billable_total' => fn (Builder $q) => $q->where('status', VisitServiceStatus::Done->value)], 'amount')
                ->when($term !== '', fn (Builder $q) => $q->where(fn (Builder $w) => $w
                    ->where('visit_number', 'like', "%{$term}%")
                    ->orWhereHas('patient', fn (Builder $p) => $p->where('name', 'like', "%{$term}%")->orWhere('rm_number', 'like', "%{$term}%"))))
                ->latest('finished_at')
                ->paginate(15)
            : null;

        $bills = in_array($this->tab, ['belum', 'lunas', 'semua'], true)
            ? SimBill::query()
                ->with(['visit.patient', 'visit.serviceUnit', 'payer'])
                ->when($this->tab === 'belum', fn (Builder $q) => $q->whereIn('status', [BillStatus::Open->value, BillStatus::Final->value, BillStatus::PartiallyPaid->value]))
                ->when($this->tab === 'lunas', fn (Builder $q) => $q->where('status', BillStatus::Paid->value))
                ->when($term !== '', fn (Builder $q) => $q->where(fn (Builder $w) => $w
                    ->where('bill_number', 'like', "%{$term}%")
                    ->orWhereHas('visit', fn (Builder $v) => $v->where('visit_number', 'like', "%{$term}%"))
                    ->orWhereHas('visit.patient', fn (Builder $p) => $p->where('name', 'like', "%{$term}%")->orWhere('rm_number', 'like', "%{$term}%"))))
                ->latest('id')
                ->paginate(15)
            : null;

        // Koreksi yang masih diajukan tampil paling atas.
        $adjustments = $this->tab === 'koreksi'
            ? SimBillAdjustment::query()
                ->with(['bill.visit.patient', 'item', 'requester:id,name', 'decider:id,name'])
                ->when($term !== '', fn (Builder $q) => $q->where(fn (Builder $w) => $w
                    ->where('adjustment_number', 'like', "%{$term}%")
                    ->orWhereHas('bill', fn (Builder $b) => $b->where('bill_number', 'like', "%{$term}%"))
                    ->orWhereHas('bill.visit.patient', fn (Builder $p) => $p->where('name', 'like', "%{$term}%")->orWhere('rm_number', 'like', "%{$term}%"))))
                ->orderByRaw('case when status = ? then 0 else 1 end', [BillAdjustmentStatus::Requested->value])
                ->latest('id')
                ->paginate(15)
            : null;

        $unpaid = SimBill::query()->whereIn('status', [BillStatus::Open->value, BillStatus::Final->value, BillStatus::PartiallyPaid->value]);

        return $this->simView('livewire.simulation.billing.bill-index', 'Tagihan & Kasir', [
            'visits' => $visits,
            'bills' => $bills,
            'adjustments' => $adjustments,
            'receivables' => $this->tab === 'piutang' ? $reports->receivables(now()) : null,
            'pendingAdjustments' => $this->allows(SimAbility::ApproveFinance)
                ? SimBillAdjustment::query()->where('status', BillAdjustmentStatus::Requested->value)->count()
                : 0,
            'tabs' => self::TABS,
            'stats' => [
                'ready' => SimVisit::query()->where('status', VisitStatus::Done->value)->whereDoesntHave('bill')->count(),
                'unpaid' => (clone $unpaid)->count(),
                'outstanding' => (float) (clone $unpaid)->selectRaw('COALESCE(SUM(total_amount - paid_amount), 0) as s')->value('s'),
                'today' => (float) SimPayment::query()->whereBetween('paid_at', [now()->startOfDay(), now()->endOfDay()])->sum('amount'),
            ],
            'canGenerate' => $this->allows(SimAbility::ManageBilling),
        ]);
    }

    /**
     * Kasir, Pimpinan, Pemberi Persetujuan, Bagian Keuangan (lihat, untuk rekonsiliasi), Analis/Operator
     * data, dan dosen pengampu boleh membuka halaman tagihan.
     */
    public static function canOpen(): bool
    {
        $gate = app(SimGate::class);

        return app(CurrentWorkspace::class)->isSupervisor()
            || collect([SimAbility::ManageBilling, SimAbility::RecordPayment, SimAbility::ApprovePaymentCorrection, SimAbility::ViewReconciliation, SimAbility::ViewReports])
                ->contains(fn (SimAbility $ability) => $gate->canView($ability));
    }
}
