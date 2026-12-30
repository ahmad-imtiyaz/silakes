<?php

namespace App\Livewire\Simulation\Finance;

use App\Actions\Simulation\Payroll\PreparePayroll;
use App\Enums\PayrollStatus;
use App\Enums\SimAbility;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimPayroll;
use App\Models\SimWorkspace;
use App\Simulation\Ledger\AccountingPeriods;
use App\Simulation\Ledger\LedgerReports;
use App\Simulation\Payroll\PayrollAccess;
use App\Simulation\Payroll\PayrollSettings;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Menu "Penggajian" (rancangan 20 bagian E): daftar gaji DG- per bulan dan tombol menyusun daftar gaji baru.
 * Angka dihitung dari data pegawai U-05A, mutasi, akhir masa kerja, dan rekap lembur RLB- yang diteruskan.
 */
class PayrollIndex extends Component
{
    use InteractsWithSimulation;

    #[Url(as: 'status')]
    public string $status = '';

    public string $period = '';

    public string $notes = '';

    public function mount(SimWorkspace $workspace): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        abort_unless(PayrollAccess::canOpen(), 403, 'Halaman ini untuk Bagian Keuangan dan Pemberi Persetujuan (U-05B).');

        if (PayrollStatus::tryFrom($this->status) === null) {
            $this->status = '';
        }
    }

    public function openPrepare(): void
    {
        if (! PayrollAccess::allows(SimAbility::ManagePayroll)) {
            return;
        }

        $this->resetValidation();
        $months = (new AccountingPeriods)->months();
        // Bawaan: bulan lalu (gaji yang sudah lewat), atau bulan berjalan bila hanya itu yang ada.
        $this->period = $months[1] ?? $months[0] ?? now()->format('Y-m');
        $this->notes = '';
        Flux::modal('prepare-payroll')->show();
    }

    public function prepare(PreparePayroll $prepare): void
    {
        $this->validate([
            'period' => ['required', 'date_format:Y-m'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], attributes: ['period' => 'bulan gaji', 'notes' => 'catatan']);

        $payroll = $this->attempt(fn () => $prepare->handle($this->period, $this->notes));

        if ($payroll instanceof SimPayroll) {
            Flux::modal('prepare-payroll')->close();
            Flux::toast("Daftar gaji {$payroll->payroll_number} disusun ({$payroll->employee_count} pegawai).", variant: 'success');
            $this->redirectRoute('sim.finance.payroll', [$this->workspace, $payroll->id], navigate: true);
        }
    }

    public function render(): View
    {
        $periods = new AccountingPeriods;
        $ready = $periods->openingDate() !== null;
        $all = SimPayroll::query()->get(['id', 'status', 'total_net', 'total_contribution', 'total_tax', 'remittance_number', 'period']);
        $statusFilter = PayrollStatus::tryFrom($this->status);

        return $this->simView('livewire.simulation.finance.payroll-index', 'Penggajian', [
            'ready' => $ready,
            'canManage' => PayrollAccess::allows(SimAbility::ManagePayroll),
            'canApprove' => PayrollAccess::allows(SimAbility::ApprovePayroll),
            'settings' => PayrollSettings::for($this->workspace),
            'months' => collect($periods->months())->mapWithKeys(fn (string $month) => [$month => LedgerReports::monthLabel($month)])->all(),
            'payrolls' => SimPayroll::query()->with('preparer:id,name')
                ->when($statusFilter, fn ($query) => $query->where('status', $statusFilter?->value))
                ->orderByDesc('period')->orderByDesc('id')
                ->get(),
            'statuses' => PayrollStatus::cases(),
            'stats' => [
                'active' => $all->where('status', '!=', PayrollStatus::Cancelled)->count(),
                'waiting' => $all->where('status', PayrollStatus::Submitted)->count(),
                'unpaid' => $all->where('status', PayrollStatus::Approved)->count(),
                'unremitted' => round((float) $all->where('status', PayrollStatus::Paid)->whereNull('remittance_number')
                    ->sum(fn (SimPayroll $payroll) => $payroll->deductions()), 2),
            ],
        ]);
    }
}
