<?php

namespace App\Actions\Simulation\MedicalRecords;

use App\Enums\ReleaseRequestStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimReleaseRequest;
use App\Simulation\SimContext;

/**
 * Persetujuan pelepasan data: disetujui atau ditolak (alasan wajib bila ditolak).
 */
class DecideReleaseRequest
{
    public function __construct(private SimContext $sim) {}

    public function handle(SimReleaseRequest $request, bool $approve, ?string $reason = null): SimReleaseRequest
    {
        $this->sim->authorize(SimAbility::ApproveRelease);
        $this->sim->assertInWorkspace($request);

        if ($request->status !== ReleaseRequestStatus::Pending) {
            throw new BusinessRuleException('Permintaan ini sudah diputuskan.');
        }

        $reason = trim((string) $reason);
        if (! $approve && $reason === '') {
            throw new BusinessRuleException('Tuliskan alasan penolakan.');
        }

        $request->update([
            'status' => $approve ? ReleaseRequestStatus::Approved : ReleaseRequestStatus::Rejected,
            'approved_by' => auth()->id(),
        ]);

        $this->sim->activity->log(
            $approve ? 'record_release_approved' : 'record_release_rejected',
            "Permintaan salinan dari {$request->requester_name} ".($approve ? 'disetujui' : 'ditolak'),
            $request->medicalRecord,
            ['release_request_id' => $request->id],
            $reason === '' ? null : $reason,
        );

        return $request;
    }
}
