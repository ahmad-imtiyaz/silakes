<?php

namespace App\Actions\Simulation\Payroll;

use App\Actions\Simulation\Finance\FinanceRules;
use App\Enums\PayrollStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimPayroll;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Pemberi Persetujuan menyetujui daftar gaji yang diajukan (beban gaji diakui) atau mengembalikannya dengan alasan
 * (Bagian Keuangan memperbaiki, menghitung ulang, lalu mengajukan lagi).
 */
class DecidePayroll
{
    public function __construct(private SimContext $sim) {}

    public function handle(SimPayroll $payroll, bool $approve, ?string $note = null): SimPayroll
    {
        $this->sim->authorize(SimAbility::ApprovePayroll);
        $this->sim->assertInWorkspace($payroll);
        $note = $approve ? FinanceRules::text($note) : FinanceRules::reason($note, 'pengembalian daftar gaji');

        return DB::transaction(function () use ($payroll, $approve, $note): SimPayroll {
            $payroll = SimPayroll::query()->lockForUpdate()->findOrFail($payroll->id);

            if ($payroll->status !== PayrollStatus::Submitted) {
                throw new BusinessRuleException("Daftar gaji {$payroll->payroll_number} berstatus {$payroll->status->label()}; hanya yang diajukan yang bisa diputuskan.");
            }

            $payroll->update([
                'status' => $approve ? PayrollStatus::Approved : PayrollStatus::Returned,
                'decided_by' => auth()->id(),
                'decider_sim_role' => $this->sim->current->role()?->value,
                'decided_at' => now(),
                'decision_note' => $note,
            ]);

            $this->sim->activity->log(
                event: $approve ? 'payroll_approved' : 'payroll_returned',
                description: ($approve ? 'Menyetujui' : 'Mengembalikan')." daftar gaji {$payroll->payroll_number}",
                subject: $payroll,
                properties: ['net' => (float) $payroll->total_net],
                reason: $approve ? null : $note,
            );

            return $payroll;
        });
    }
}
