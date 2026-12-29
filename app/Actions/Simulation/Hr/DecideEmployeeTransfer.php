<?php

namespace App\Actions\Simulation\Hr;

use App\Enums\SimAbility;
use App\Enums\TransferStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimEmployeeTransfer;
use App\Simulation\Hr\EmploymentChanges;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Pimpinan menetapkan atau menolak mutasi (rancangan 19 F, ✅ Keputusan 4). Saat ditetapkan, penugasan pegawai
 * di unit asal sejak tanggal efektif menjadi "perlu pengganti" (hanya rotasi yang memindah unit); unit, jabatan,
 * dan pusat biaya pegawai berubah pada tanggal efektif (langsung bila tanggalnya sudah tiba).
 */
class DecideEmployeeTransfer
{
    public function __construct(private SimContext $sim, private EmploymentChanges $changes) {}

    public function establish(SimEmployeeTransfer $transfer, ?string $note = null): SimEmployeeTransfer
    {
        $this->sim->authorize(SimAbility::ApproveHrDecisions);
        $this->sim->assertInWorkspace($transfer);

        return DB::transaction(function () use ($transfer, $note): SimEmployeeTransfer {
            $transfer = SimEmployeeTransfer::query()->with(['employee', 'toUnit'])->lockForUpdate()->findOrFail($transfer->id);
            $this->assertSubmitted($transfer);

            if ($transfer->effective_on->lt(now()->startOfDay())) {
                throw new BusinessRuleException('Tanggal efektif mutasi sudah lewat; tolak mutasi ini lalu susun ulang dengan tanggal baru.');
            }

            $released = $transfer->changesUnit()
                ? $this->changes->releaseShifts($transfer->sim_employee_id, $transfer->effective_on, $transfer->from_unit_id, ['sim_employee_transfer_id' => $transfer->id])
                : 0;

            $transfer->update([
                'status' => TransferStatus::Established,
                'released_shifts' => $released,
                'decided_by' => auth()->id(),
                'decider_sim_role' => $this->sim->current->role()?->value,
                'decided_at' => now(),
                'decision_note' => HrRules::text($note),
            ]);

            $this->sim->activity->log('employee_transfer_established', "Menetapkan mutasi {$transfer->transfer_number} {$transfer->employee->employee_number} {$transfer->employee->name} (efektif "
                .$transfer->effective_on->translatedFormat('d M Y').')', $transfer, [
                    'released_shifts' => $released,
                ], HrRules::text($note));

            if ($transfer->effective_on->lte(now()->startOfDay())) {
                $this->changes->applyTransfer($transfer);
            }

            return $transfer->refresh();
        });
    }

    public function reject(SimEmployeeTransfer $transfer, ?string $reason): SimEmployeeTransfer
    {
        $this->sim->authorize(SimAbility::ApproveHrDecisions);
        $this->sim->assertInWorkspace($transfer);
        $reason = HrRules::reason($reason, 'penolakan');

        return DB::transaction(function () use ($transfer, $reason): SimEmployeeTransfer {
            $transfer = SimEmployeeTransfer::query()->with('employee')->lockForUpdate()->findOrFail($transfer->id);
            $this->assertSubmitted($transfer);

            $transfer->update([
                'status' => TransferStatus::Rejected,
                'decided_by' => auth()->id(),
                'decider_sim_role' => $this->sim->current->role()?->value,
                'decided_at' => now(),
                'decision_note' => $reason,
            ]);
            $this->sim->activity->log('employee_transfer_rejected', "Menolak mutasi {$transfer->transfer_number} {$transfer->employee->employee_number} {$transfer->employee->name}", $transfer, [], $reason);

            return $transfer;
        });
    }

    private function assertSubmitted(SimEmployeeTransfer $transfer): void
    {
        if ($transfer->status !== TransferStatus::Submitted) {
            throw new BusinessRuleException("Mutasi {$transfer->transfer_number} tidak sedang menunggu penetapan ({$transfer->status->label()}).");
        }
    }
}
