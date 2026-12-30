<?php

namespace App\Livewire\Simulation\Finance;

use App\Actions\Simulation\Payroll\CancelPayroll;
use App\Actions\Simulation\Payroll\DecidePayroll;
use App\Actions\Simulation\Payroll\PayPayroll;
use App\Actions\Simulation\Payroll\RecalculatePayroll;
use App\Actions\Simulation\Payroll\RemitPayrollDeductions;
use App\Actions\Simulation\Payroll\SubmitPayroll;
use App\Enums\JournalSourceType;
use App\Enums\JournalStatus;
use App\Enums\PayrollStatus;
use App\Enums\SimAbility;
use App\Enums\SimRole;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimJournal;
use App\Models\Simulation\SimPayroll;
use App\Models\Simulation\SimPayrollLine;
use App\Models\SimWorkspace;
use App\Simulation\Finance\FinanceCheck;
use App\Simulation\Ledger\LedgerAccess;
use App\Simulation\Payroll\PayrollAccess;
use App\Simulation\Payroll\PayrollSettings;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Satu daftar gaji DG-: pemeriksaan PG-1–PG-4, baris per pegawai (prorata, lembur dengan nomor RLB-), rekap per
 * pusat biaya, lalu hitung ulang → ajukan → setujui/kembalikan → bayar (BKK-) → setor potongan (BKK-).
 */
class PayrollShow extends Component
{
    use InteractsWithSimulation;

    #[Locked]
    public int $payrollId;

    public string $reason = '';

    public function mount(SimWorkspace $workspace, int $payroll): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        abort_unless(PayrollAccess::canOpen(), 403, 'Halaman ini untuk Bagian Keuangan dan Pemberi Persetujuan (U-05B).');
        $this->payrollId = SimPayroll::query()->findOrFail($payroll)->id;
    }

    public function recalculate(RecalculatePayroll $recalculate): void
    {
        $this->attempt(fn () => $recalculate->handle($this->payroll()), 'Daftar gaji dihitung ulang dari data pegawai dan rekap lembur terbaru.');
    }

    public function submit(SubmitPayroll $submit): void
    {
        $this->attempt(fn () => $submit->handle($this->payroll()), 'Daftar gaji diajukan ke Pemberi Persetujuan. Angkanya kini dibekukan.');
    }

    public function pay(PayPayroll $pay): void
    {
        $payroll = $this->attempt(fn () => $pay->handle($this->payroll()));

        if ($payroll instanceof SimPayroll) {
            Flux::toast("Gaji neto dibayar dengan bukti kas keluar {$payroll->payment_number}.", variant: 'success');
        }
    }

    public function remit(RemitPayrollDeductions $remit): void
    {
        $payroll = $this->attempt(fn () => $remit->handle($this->payroll()));

        if ($payroll instanceof SimPayroll) {
            Flux::toast("Potongan disetor dengan bukti kas keluar {$payroll->remittance_number}.", variant: 'success');
        }
    }

    public function openDialog(string $name): void
    {
        $this->resetValidation();
        $this->reason = '';
        Flux::modal($name)->show();
    }

    public function approve(DecidePayroll $decide): void
    {
        $this->validate(['reason' => ['nullable', 'string', 'max:500']]);

        if ($this->attempt(fn () => $decide->handle($this->payroll(), true, $this->reason)) instanceof SimPayroll) {
            Flux::modal('approve-payroll')->close();
            Flux::toast('Daftar gaji disetujui. Bagian Keuangan bisa membayar gajinya.', variant: 'success');
        }
    }

    public function returnPayroll(DecidePayroll $decide): void
    {
        $this->validate(['reason' => ['required', 'string', 'min:5', 'max:500']], attributes: ['reason' => 'alasan pengembalian']);

        if ($this->attempt(fn () => $decide->handle($this->payroll(), false, $this->reason)) instanceof SimPayroll) {
            Flux::modal('return-payroll')->close();
            Flux::toast('Daftar gaji dikembalikan ke Bagian Keuangan.', variant: 'success');
        }
    }

    public function cancel(CancelPayroll $cancel): void
    {
        $this->validate(['reason' => ['required', 'string', 'min:5', 'max:500']], attributes: ['reason' => 'alasan pembatalan']);

        if ($this->attempt(fn () => $cancel->handle($this->payroll(), $this->reason)) instanceof SimPayroll) {
            Flux::modal('cancel-payroll')->close();
            Flux::toast('Daftar gaji dibatalkan. Bulan ini bisa disusun ulang.', variant: 'success');
        }
    }

    private function payroll(): SimPayroll
    {
        return SimPayroll::query()->with(['preparer:id,name', 'decider:id,name'])->findOrFail($this->payrollId);
    }

    /**
     * Rekap beban per pusat biaya dari pembagian baris (gaji menurut hari, lembur menurut pusat biaya rekapnya).
     *
     * @return list<array{code: ?string, name: string, employees: int, salary: float, overtime: float, total: float}>
     */
    public static function costCenterRecap(iterable $lines): array
    {
        $rows = [];
        foreach ($lines as $line) {
            foreach ((array) $line->cost_split as $part) {
                $key = (string) ($part['code'] ?? '–');
                $rows[$key] ??= ['code' => $part['code'] ?? null, 'name' => (string) ($part['name'] ?? 'Tanpa pusat biaya'), 'employees' => [], 'salary' => 0.0, 'overtime' => 0.0];
                $rows[$key]['salary'] += (float) ($part['salary'] ?? 0);
                $rows[$key]['overtime'] += (float) ($part['overtime'] ?? 0);
                if ((float) ($part['salary'] ?? 0) > 0 || (float) ($part['overtime'] ?? 0) > 0) {
                    $rows[$key]['employees'][$line->sim_employee_id] = true;
                }
            }
        }

        ksort($rows);

        return array_values(array_map(fn (array $row) => [
            ...$row,
            'employees' => count($row['employees']),
            'salary' => round($row['salary'], 2),
            'overtime' => round($row['overtime'], 2),
            'total' => round($row['salary'] + $row['overtime'], 2),
        ], $rows));
    }

    public static function nextStep(SimPayroll $payroll): string
    {
        return match ($payroll->status) {
            PayrollStatus::Draft => 'Periksa angka dan pemeriksaan PG di bawah. Hitung ulang bila data pegawai atau rekap lembur berubah, lalu ajukan ke Pemberi Persetujuan.',
            PayrollStatus::Returned => 'Dikembalikan Pemberi Persetujuan. Perbaiki penyebabnya, hitung ulang, lalu ajukan lagi.',
            PayrollStatus::Submitted => 'Menunggu Pemberi Persetujuan menyetujui atau mengembalikan. Angka sudah dibekukan.',
            PayrollStatus::Approved => 'Disetujui: beban gaji diakui. Bagian Keuangan membayar gaji neto (bukti kas keluar BKK-). Slip gaji sudah bisa dicetak.',
            PayrollStatus::Paid => $payroll->remittance_number === null && $payroll->deductions() > 0
                ? 'Gaji sudah dibayar. Langkah terakhir: setor potongan (iuran + pajak latihan) dengan bukti kas keluar.'
                : 'Selesai: gaji dibayar dan potongan disetor. Jurnalnya diusulkan di menu Jurnal.',
            PayrollStatus::Cancelled => 'Dibatalkan. Data tetap tersimpan sebagai jejak; bulan ini bisa disusun ulang dengan nomor berikutnya.',
        };
    }

    public function render(): View
    {
        $payroll = $this->payroll();
        $lines = $payroll->lines()->with('costCenter')->orderBy('employee_number')->get();
        $canManage = PayrollAccess::allows(SimAbility::ManagePayroll);
        $canApprove = PayrollAccess::allows(SimAbility::ApprovePayroll);
        $editable = $payroll->isEditable();

        return $this->simView('livewire.simulation.finance.payroll-show', 'Daftar Gaji '.$payroll->payroll_number, [
            'payroll' => $payroll,
            'lines' => $lines,
            'checks' => FinanceCheck::listFrom($payroll->checks),
            'settings' => PayrollSettings::fromFrozen((array) $payroll->settings),
            'recap' => self::costCenterRecap($lines),
            'nextStep' => self::nextStep($payroll),
            'canManage' => $canManage && $editable,
            'canDecide' => $canApprove && $payroll->status === PayrollStatus::Submitted,
            'canPay' => $canManage && $payroll->status === PayrollStatus::Approved,
            'canRemit' => $canManage && $payroll->status === PayrollStatus::Paid && $payroll->remittance_number === null && $payroll->deductions() > 0,
            'canPrintSlips' => $payroll->isApproved(),
            'roles' => [
                'preparer' => SimRole::tryFrom((string) $payroll->preparer_sim_role)?->label(),
                'decider' => SimRole::tryFrom((string) $payroll->decider_sim_role)?->label(),
            ],
            'journals' => LedgerAccess::canOpen()
                ? SimJournal::query()
                    ->whereIn('source_type', [JournalSourceType::Payroll->value, JournalSourceType::PayrollPayment->value, JournalSourceType::DeductionRemittance->value])
                    ->where('source_id', $payroll->id)
                    ->whereIn('status', [JournalStatus::Proposed->value, JournalStatus::Posted->value])
                    ->orderBy('journal_date')->orderBy('id')
                    ->get()
                : collect(),
            'canSeeJournals' => LedgerAccess::canOpen(),
            'proratedCount' => $lines->filter(fn (SimPayrollLine $line) => $line->isProrated())->count(),
        ]);
    }
}
