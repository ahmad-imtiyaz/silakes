<?php

namespace App\Actions\Simulation\Hr;

use App\Enums\HrRequestStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimOvertimeRequest;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Kepala Unit menyetujui atau menolak lembur (✅ Keputusan 3). Saat disetujui, tarif lembur per jam
 * pegawai (fiktif) dibekukan dan biaya = jam × tarif. Penyederhanaan latihan biaya, bukan rumus upah
 * lembur resmi. Penolakan wajib beralasan; keputusan tidak diubah lagi.
 */
class DecideOvertimeRequest
{
    public function __construct(private SimContext $sim) {}

    public function approve(SimOvertimeRequest $request, ?string $note = null): SimOvertimeRequest
    {
        return $this->decide($request, HrRequestStatus::Approved, HrRules::text($note));
    }

    public function reject(SimOvertimeRequest $request, ?string $reason): SimOvertimeRequest
    {
        return $this->decide($request, HrRequestStatus::Rejected, HrRules::reason($reason, 'penolakan'));
    }

    private function decide(SimOvertimeRequest $request, HrRequestStatus $status, ?string $note): SimOvertimeRequest
    {
        $this->sim->authorize(SimAbility::ApproveLeave);
        $this->sim->assertInWorkspace($request);

        return DB::transaction(function () use ($request, $status, $note): SimOvertimeRequest {
            $request = SimOvertimeRequest::query()->with('employee')->lockForUpdate()->findOrFail($request->id);

            if ($request->status !== HrRequestStatus::Submitted) {
                throw new BusinessRuleException("Lembur {$request->overtime_number} sudah {$request->status->label()}; keputusan tidak diubah lagi.");
            }

            $approved = $status === HrRequestStatus::Approved;
            $rate = (float) $request->employee->overtime_rate;

            if ($approved && $rate <= 0) {
                throw new BusinessRuleException("Tarif lembur per jam {$request->employee->name} belum diisi Bagian SDM (Data Pegawai).");
            }

            $request->update([
                'status' => $status,
                'hourly_rate' => $approved ? $rate : null,
                'amount' => $approved ? round((float) $request->hours * $rate, 2) : null,
                'decided_by' => auth()->id(),
                'decider_sim_role' => $this->sim->current->role()?->value,
                'decided_at' => now(),
                'decision_note' => $note,
            ]);

            $this->sim->activity->log($approved ? 'overtime_approved' : 'overtime_rejected',
                ($approved ? 'Menyetujui' : 'Menolak')." lembur {$request->overtime_number} {$request->employee->employee_number} {$request->employee->name} (".angka((float) $request->hours).' jam'
                .($approved ? ', '.rupiah((float) $request->amount) : '').')',
                $request, ['hours' => (float) $request->hours, 'amount' => $approved ? (float) $request->amount : null], $note);

            return $request;
        });
    }
}
