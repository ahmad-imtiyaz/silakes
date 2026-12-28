<?php

namespace App\Actions\Simulation\Hr;

use App\Enums\JobDescriptionStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimJobDescription;
use App\Simulation\Hr\JobDescriptionVersions;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Pimpinan menyetujui atau menolak uraian jabatan yang diajukan (✅ Keputusan 4 rancangan 13).
 * Uraian jabatan yang disetujui = "uraian jabatan terverifikasi" dan tidak diubah lagi.
 */
class DecideJobDescription
{
    public function __construct(private SimContext $sim, private JobDescriptionVersions $versions) {}

    public function approve(SimJobDescription $description, ?string $note = null): SimJobDescription
    {
        return $this->decide($description, JobDescriptionStatus::Approved, HrRules::text($note));
    }

    public function reject(SimJobDescription $description, ?string $reason): SimJobDescription
    {
        return $this->decide($description, JobDescriptionStatus::Rejected, HrRules::reason($reason, 'penolakan'));
    }

    private function decide(SimJobDescription $description, JobDescriptionStatus $status, ?string $note): SimJobDescription
    {
        $this->sim->authorize(SimAbility::ApproveJobDescriptions);
        $this->sim->assertInWorkspace($description);

        return DB::transaction(function () use ($description, $status, $note): SimJobDescription {
            $description = SimJobDescription::query()->lockForUpdate()->findOrFail($description->id);

            if ($description->status !== JobDescriptionStatus::Submitted) {
                throw new BusinessRuleException("Uraian jabatan {$description->job_number} berstatus {$description->status->label()}; hanya yang diajukan yang bisa diputuskan.");
            }

            $approved = $status === JobDescriptionStatus::Approved;

            if ($approved) {
                $newer = $this->versions->versionsOf($description->position, $description->sim_service_unit_id)
                    ->where('status', JobDescriptionStatus::Approved)
                    ->first(fn (SimJobDescription $other) => ! $other->effective_from->lt($description->effective_from));

                if ($newer !== null) {
                    throw new BusinessRuleException("Sudah ada versi disetujui {$newer->job_number} yang berlaku sejak {$newer->effective_from->translatedFormat('d M Y')}. Kembalikan untuk diperbaiki tanggal berlakunya.");
                }
            }

            $description->update([
                'status' => $status,
                'decided_by' => auth()->id(),
                'decider_sim_role' => $this->sim->current->role()?->value,
                'decided_at' => now(),
                'decision_note' => $note,
            ]);

            $this->sim->activity->log($approved ? 'job_description_approved' : 'job_description_rejected',
                ($approved ? 'Menyetujui' : 'Menolak')." uraian jabatan {$description->job_number} {$description->position} (versi {$description->version})",
                $description, ['effective_from' => $description->effective_from->toDateString()], $note);

            return $description;
        });
    }
}
