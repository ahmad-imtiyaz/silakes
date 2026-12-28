<?php

namespace App\Http\Controllers;

use App\Enums\SimRole;
use App\Enums\SupplierInvoiceStatus;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Livewire\Simulation\Finance\BudgetIndex;
use App\Models\Simulation\SimBudget;
use App\Models\Simulation\SimCostCenter;
use App\Models\Simulation\SimFacility;
use App\Models\Simulation\SimSupplierInvoice;
use App\Models\Simulation\SimSupplierPayment;
use App\Models\SimWorkspace;
use App\Simulation\Finance\FinanceAccess;
use App\Simulation\Finance\InvoiceMatcher;
use App\Simulation\Finance\SupplierPayables;
use App\Simulation\WorkspaceEntry;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Dokumen cetak U-05B lanjutan: usulan anggaran, ringkasan realisasi anggaran, bukti kas keluar,
 * serta register tagihan / daftar utang pemasok. Semua memuat label DATA SIMULASI.
 */
class SimFinanceController
{
    public function budget(Request $request, SimWorkspace $workspace, int $budget): View
    {
        $this->enter($request, $workspace);

        $model = SimBudget::query()->with(['lines.account', 'costCenter', 'proposer:id,name', 'decider:id,name'])->findOrFail($budget);

        return view('simulation.print.budget', [
            'budget' => $model,
            'proposerRole' => SimRole::tryFrom((string) $model->proposer_sim_role)?->label(),
            'facility' => SimFacility::query()->orderBy('id')->first(),
        ]);
    }

    public function budgets(Request $request, SimWorkspace $workspace): View
    {
        $this->enter($request, $workspace);

        $year = ctype_digit((string) $request->query('tahun')) ? (int) $request->query('tahun') : (int) now()->year;
        $center = (string) $request->query('pusat', '');

        return view('simulation.print.budget-summary', [
            'summary' => BudgetIndex::summary($year, $center),
            'center' => $center !== '' ? SimCostCenter::query()->find((int) $center) : null,
            'facility' => SimFacility::query()->orderBy('id')->first(),
        ]);
    }

    public function payment(Request $request, SimWorkspace $workspace, int $payment): View
    {
        $this->enter($request, $workspace);

        $model = SimSupplierPayment::query()->with(['invoice.supplier', 'invoice.order.location.costCenter', 'invoice.lines.orderLine.item', 'invoice.decider:id,name', 'payer:id,name'])->findOrFail($payment);

        return view('simulation.print.supplier-payment', [
            'payment' => $model,
            'invoice' => $model->invoice,
            'facility' => SimFacility::query()->orderBy('id')->first(),
        ]);
    }

    public function invoices(Request $request, SimWorkspace $workspace, SupplierPayables $payables, InvoiceMatcher $matcher): View
    {
        $this->enter($request, $workspace);

        $payablesOnly = $request->query('tab') === 'utang';
        $status = SupplierInvoiceStatus::tryFrom((string) $request->query('status'));
        $invoices = $payablesOnly
            ? $payables->outstanding()
            : SimSupplierInvoice::query()->with(['supplier', 'order', 'payment'])
                ->when($status, fn ($q) => $q->where('status', $status?->value))
                ->orderBy('id')->get();

        $matches = [];
        foreach ($invoices as $invoice) {
            $matches[$invoice->id] = $matcher->match($invoice)->isMatched();
        }

        return view('simulation.print.supplier-invoices', [
            'invoices' => $invoices,
            'matches' => $matches,
            'payablesOnly' => $payablesOnly,
            'status' => $status,
            'totals' => $payables->totals(),
            'facility' => SimFacility::query()->orderBy('id')->first(),
        ]);
    }

    private function enter(Request $request, SimWorkspace $workspace): void
    {
        $user = $request->user();
        abort_if($user === null, 403);

        app(WorkspaceEntry::class)->enter($user, $workspace, SimRole::tryFrom((string) $request->session()->get(InteractsWithSimulation::roleSessionKey($workspace))));
        abort_unless(FinanceAccess::canOpen(), 403, 'Dokumen keuangan lanjutan hanya untuk peran keuangan (U-05B).');
    }
}
