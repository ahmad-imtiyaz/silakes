<?php

namespace App\Http\Controllers;

use App\Enums\ClaimResult;
use App\Enums\SimRole;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimClaim;
use App\Models\Simulation\SimClaimItem;
use App\Models\Simulation\SimFacility;
use App\Models\SimWorkspace;
use App\Models\User;
use App\Simulation\Claims\ClaimAccess;
use App\Simulation\WorkspaceEntry;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Cetak menu Klaim Penjamin (langkah 24-5b): berkas klaim / hasil verifikasi tiruan dan bukti kas masuk (BKM-)
 * pembayaran klaim. Semua memuat label DATA SIMULASI.
 */
class SimClaimController
{
    public function claim(Request $request, SimWorkspace $workspace, int $claim): View
    {
        $model = $this->find($request, $workspace, $claim);

        return view('simulation.print.claim', [
            'claim' => $model,
            'items' => $model->items()->with(['visit.patient', 'visit.serviceUnit', 'tariff'])->get()
                ->sortBy(fn (SimClaimItem $item) => $item->visit?->visit_number)->values(),
            'facility' => SimFacility::query()->find($model->sim_facility_id),
        ]);
    }

    public function receipt(Request $request, SimWorkspace $workspace, int $claim): View
    {
        $model = $this->find($request, $workspace, $claim);
        abort_if($model->receipt_number === null, 404, 'Pembayaran klaim belum dicatat.');
        $eligible = $model->items()->where('result', ClaimResult::Eligible->value)->get();

        return view('simulation.print.claim-receipt', [
            'claim' => $model,
            'eligibleShare' => round((float) $eligible->sum(fn (SimClaimItem $item) => (float) $item->guarantor_amount), 2),
            'difference' => round((float) $eligible->sum(fn (SimClaimItem $item) => (float) $item->difference), 2),
            'recorderName' => $model->payment_recorded_by !== null ? User::query()->whereKey($model->payment_recorded_by)->value('name') : null,
            'facility' => SimFacility::query()->find($model->sim_facility_id),
        ]);
    }

    private function find(Request $request, SimWorkspace $workspace, int $claim): SimClaim
    {
        $user = $request->user();
        abort_if($user === null, 403);

        app(WorkspaceEntry::class)->enter($user, $workspace, SimRole::tryFrom((string) $request->session()->get(InteractsWithSimulation::roleSessionKey($workspace))));
        abort_unless(ClaimAccess::canOpen(), 403, 'Klaim Penjamin untuk Bagian Keuangan, Pemberi Persetujuan, dan Pimpinan (U-05B).');

        return SimClaim::query()->with(['payer', 'preparer:id,name'])->findOrFail($claim);
    }
}
