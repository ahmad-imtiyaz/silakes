<?php

namespace App\Actions\Simulation\Hr;

use App\Enums\SimAbility;
use App\Enums\StaffRequestStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimStaffRequest;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Bagian SDM mengajukan draf permintaan tenaga ke Pimpinan. Jabatan yang diminta wajib punya uraian
 * jabatan yang disetujui dan sedang berlaku (rujukan kualifikasi, rancangan 19 A).
 */
class SubmitStaffRequest
{
    public function __construct(private SimContext $sim, private SaveStaffRequest $save) {}

    public function handle(SimStaffRequest $request): SimStaffRequest
    {
        $this->sim->authorize(SimAbility::ManageRecruitment);
        $this->sim->assertInWorkspace($request);

        return DB::transaction(function () use ($request): SimStaffRequest {
            $request = SimStaffRequest::query()->with('serviceUnit')->lockForUpdate()->findOrFail($request->id);

            if (! $request->isDraft()) {
                throw new BusinessRuleException("Permintaan tenaga {$request->request_number} sudah {$request->status->label()}.");
            }

            $job = $this->save->currentJobDescription($request->position, $request->sim_service_unit_id)
                ?? throw new BusinessRuleException("Susun dan setujui uraian jabatan {$request->position} di {$request->serviceUnit->name} dulu (menu Analisis Jabatan). Uraian jabatan menjadi rujukan syarat pelamar.");

            $request->update([
                'sim_job_description_id' => $job->id,
                'status' => StaffRequestStatus::Submitted,
                'submitted_at' => now(),
            ]);

            $this->sim->activity->log('staff_request_submitted', "Mengajukan permintaan tenaga {$request->request_number}: {$request->quantity} {$request->profession} ({$request->position}, {$request->serviceUnit->name})",
                $request, ['quantity' => $request->quantity, 'job_description' => $job->job_number]);

            return $request;
        });
    }
}
