<?php

namespace App\Http\Controllers;

use App\Enums\SimRole;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimFacility;
use App\Models\Simulation\SimPayroll;
use App\Models\SimWorkspace;
use App\Models\User;
use App\Simulation\Payroll\PayrollAccess;
use App\Simulation\Payroll\PayrollReports;
use App\Simulation\Payroll\PayrollSettings;
use App\Simulation\Reports\ReportExporter;
use App\Simulation\WorkspaceEntry;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cetak & ekspor menu Penggajian (langkah 24-5): daftar gaji, slip gaji (satu atau semua), dan bukti kas keluar
 * gaji/setoran potongan. Semua memuat label DATA SIMULASI.
 */
class SimPayrollController
{
    public function payroll(Request $request, SimWorkspace $workspace, int $payroll, PayrollReports $reports): View
    {
        $model = $this->find($request, $workspace, $payroll);

        return view('simulation.print.payroll', [
            'payroll' => $model,
            'table' => $reports->payroll($model),
            'facility' => SimFacility::query()->orderBy('id')->first(),
            'roles' => $this->roles($model),
        ]);
    }

    public function export(Request $request, SimWorkspace $workspace, int $payroll, string $format, PayrollReports $reports): Response
    {
        $table = $reports->payroll($this->find($request, $workspace, $payroll));

        return $format === 'csv'
            ? ReportExporter::csvResponse($table->lines(), $table->fileName('csv'))
            : ReportExporter::xlsxResponse($table->lines(), $table->fileName('xlsx'), 'Daftar gaji', $table->headerIndex());
    }

    /** Slip gaji: semua pegawai (satu slip per halaman) atau satu baris (?baris=). Hanya setelah disetujui. */
    public function slips(Request $request, SimWorkspace $workspace, int $payroll): View
    {
        $model = $this->find($request, $workspace, $payroll);
        abort_unless($model->isApproved(), 404, 'Slip gaji bisa dicetak setelah daftar gaji disetujui.');

        $lines = $model->lines()->orderBy('employee_number')
            ->when($request->filled('baris'), fn ($query) => $query->whereKey((int) $request->query('baris')))
            ->get();
        abort_if($lines->isEmpty(), 404);

        return view('simulation.print.payroll-slips', [
            'payroll' => $model,
            'lines' => $lines,
            'settings' => PayrollSettings::fromFrozen((array) $model->settings),
            'facility' => SimFacility::query()->orderBy('id')->first(),
        ]);
    }

    /** Bukti kas keluar pembayaran gaji neto (gaji) atau setoran potongan (setoran). */
    public function voucher(Request $request, SimWorkspace $workspace, int $payroll, string $kind): View
    {
        $model = $this->find($request, $workspace, $payroll);
        $remittance = $kind === 'setoran';
        abort_if($remittance ? $model->remittance_number === null : $model->payment_number === null, 404);

        return view('simulation.print.payroll-voucher', [
            'payroll' => $model,
            'remittance' => $remittance,
            'payerName' => User::query()->whereKey($remittance ? $model->remitted_by : $model->paid_by)->value('name'),
            'facility' => SimFacility::query()->orderBy('id')->first(),
            'roles' => $this->roles($model),
        ]);
    }

    private function find(Request $request, SimWorkspace $workspace, int $payroll): SimPayroll
    {
        $user = $request->user();
        abort_if($user === null, 403);

        app(WorkspaceEntry::class)->enter($user, $workspace, SimRole::tryFrom((string) $request->session()->get(InteractsWithSimulation::roleSessionKey($workspace))));
        abort_unless(PayrollAccess::canOpen(), 403, 'Penggajian untuk Bagian Keuangan dan Pemberi Persetujuan (U-05B).');

        return SimPayroll::query()->with(['preparer:id,name', 'decider:id,name'])->findOrFail($payroll);
    }

    /**
     * @return array{preparer: ?string, decider: ?string}
     */
    private function roles(SimPayroll $payroll): array
    {
        return [
            'preparer' => SimRole::tryFrom((string) $payroll->preparer_sim_role)?->label(),
            'decider' => SimRole::tryFrom((string) $payroll->decider_sim_role)?->label(),
        ];
    }
}
