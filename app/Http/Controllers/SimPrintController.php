<?php

namespace App\Http\Controllers;

use App\Enums\SimRole;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Livewire\Simulation\Billing\BillIndex;
use App\Livewire\Simulation\Billing\CashSummary;
use App\Models\Simulation\SimFacility;
use App\Models\Simulation\SimPayment;
use App\Models\SimWorkspace;
use App\Simulation\Billing\CashReport;
use App\Simulation\WorkspaceEntry;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Dokumen cetak dari ruang simulasi (kuitansi, rekap kas). Setiap dokumen memuat label
 * "DATA SIMULASI – BUKAN DATA PASIEN NYATA" (AGENT.md §2.2).
 */
class SimPrintController
{
    public function receipt(Request $request, SimWorkspace $workspace, int $payment): View
    {
        $this->enter($request, $workspace);

        $payment = SimPayment::query()
            ->with(['bill.visit.patient', 'bill.visit.serviceUnit', 'bill.payer', 'bill.items', 'receiver', 'approver', 'correctedPayment'])
            ->findOrFail($payment);

        return view('simulation.print.receipt', [
            'payment' => $payment,
            'bill' => $payment->bill,
            'facility' => SimFacility::query()->first(),
            'title' => 'Kuitansi '.$payment->receipt_number,
        ]);
    }

    public function cashSummary(Request $request, SimWorkspace $workspace, CashReport $report): View
    {
        $this->enter($request, $workspace);

        $date = CashSummary::parseDate((string) $request->query('tanggal', now()->toDateString()));

        return view('simulation.print.cash-summary', [
            'report' => $report->for($date),
            'facility' => SimFacility::query()->first(),
            'title' => 'Rekap kas '.$date->translatedFormat('d M Y'),
        ]);
    }

    private function enter(Request $request, SimWorkspace $workspace): void
    {
        $user = $request->user();
        abort_if($user === null, 403);

        app(WorkspaceEntry::class)->enter($user, $workspace, SimRole::tryFrom((string) $request->session()->get(InteractsWithSimulation::roleSessionKey($workspace))));
        abort_unless(BillIndex::canOpen(), 403, 'Dokumen ini untuk Kasir dan Pimpinan.');
    }
}
