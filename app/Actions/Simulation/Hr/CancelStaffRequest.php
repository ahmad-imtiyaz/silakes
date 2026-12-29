<?php

namespace App\Actions\Simulation\Hr;

use App\Enums\SimAbility;
use App\Enums\StaffRequestStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimStaffRequest;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Bagian SDM membatalkan permintaan tenaga yang belum diputuskan (draf atau menunggu persetujuan), dengan alasan.
 * Lowongan yang sudah dibuka tidak dibatalkan di sini (latihan cukup diulang dengan reset sesi).
 */
class CancelStaffRequest
{
    public function __construct(private SimContext $sim) {}

    public function handle(SimStaffRequest $request, ?string $reason): SimStaffRequest
    {
        $this->sim->authorize(SimAbility::ManageRecruitment);
        $this->sim->assertInWorkspace($request);
        $reason = HrRules::reason($reason, 'pembatalan');

        return DB::transaction(function () use ($request, $reason): SimStaffRequest {
            $request = SimStaffRequest::query()->lockForUpdate()->findOrFail($request->id);

            if (! in_array($request->status, [StaffRequestStatus::Draft, StaffRequestStatus::Submitted], true)) {
                throw new BusinessRuleException("Permintaan tenaga {$request->request_number} sudah {$request->status->label()}; tidak bisa dibatalkan.");
            }

            $request->update(['status' => StaffRequestStatus::Cancelled, 'decision_note' => $reason]);
            $this->sim->activity->log('staff_request_cancelled', "Membatalkan permintaan tenaga {$request->request_number}", $request, [], $reason);

            return $request;
        });
    }
}
