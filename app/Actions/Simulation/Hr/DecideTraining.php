<?php

namespace App\Actions\Simulation\Hr;

use App\Enums\SimAbility;
use App\Enums\TrainingStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimTraining;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Alur persetujuan kegiatan pelatihan (rancangan 19 C): Bagian SDM mengajukan draf, Pimpinan menyetujui
 * atau menolak (beralasan), dan Bagian SDM boleh membatalkan kegiatan yang belum selesai (beralasan).
 */
class DecideTraining
{
    public function __construct(private SimContext $sim) {}

    public function submit(SimTraining $training): SimTraining
    {
        $this->sim->authorize(SimAbility::ManageTraining);
        $this->sim->assertInWorkspace($training);

        return DB::transaction(function () use ($training): SimTraining {
            $training = SimTraining::query()->withCount('participants')->lockForUpdate()->findOrFail($training->id);

            if (! $training->isDraft()) {
                throw new BusinessRuleException("Pelatihan {$training->training_number} sudah {$training->status->label()}.");
            }

            if ($training->participants_count === 0) {
                throw new BusinessRuleException('Pilih paling sedikit satu peserta sebelum mengajukan pelatihan.');
            }

            $training->update(['status' => TrainingStatus::Submitted, 'submitted_at' => now()]);
            $this->sim->activity->log('training_submitted', "Mengajukan pelatihan {$training->training_number} {$training->title}", $training, ['participants' => $training->participants_count]);

            return $training;
        });
    }

    public function approve(SimTraining $training, ?string $note = null): SimTraining
    {
        return $this->decide($training, true, HrRules::text($note));
    }

    public function reject(SimTraining $training, ?string $reason): SimTraining
    {
        return $this->decide($training, false, HrRules::reason($reason, 'penolakan'));
    }

    public function cancel(SimTraining $training, ?string $reason): SimTraining
    {
        $this->sim->authorize(SimAbility::ManageTraining);
        $this->sim->assertInWorkspace($training);
        $reason = HrRules::reason($reason, 'pembatalan');

        return DB::transaction(function () use ($training, $reason): SimTraining {
            $training = SimTraining::query()->lockForUpdate()->findOrFail($training->id);

            if (! in_array($training->status, [TrainingStatus::Draft, TrainingStatus::Submitted, TrainingStatus::Approved], true)) {
                throw new BusinessRuleException("Pelatihan {$training->training_number} sudah {$training->status->label()}; tidak bisa dibatalkan.");
            }

            $training->update(['status' => TrainingStatus::Cancelled, 'decision_note' => $reason]);
            $this->sim->activity->log('training_cancelled', "Membatalkan pelatihan {$training->training_number} {$training->title}", $training, [], $reason);

            return $training;
        });
    }

    private function decide(SimTraining $training, bool $approved, ?string $note): SimTraining
    {
        $this->sim->authorize(SimAbility::ApproveHrDecisions);
        $this->sim->assertInWorkspace($training);

        return DB::transaction(function () use ($training, $approved, $note): SimTraining {
            $training = SimTraining::query()->lockForUpdate()->findOrFail($training->id);

            if ($training->status !== TrainingStatus::Submitted) {
                throw new BusinessRuleException("Pelatihan {$training->training_number} tidak sedang menunggu persetujuan ({$training->status->label()}).");
            }

            $training->update([
                'status' => $approved ? TrainingStatus::Approved : TrainingStatus::Rejected,
                'decided_by' => auth()->id(),
                'decider_sim_role' => $this->sim->current->role()?->value,
                'decided_at' => now(),
                'decision_note' => $note,
            ]);

            $this->sim->activity->log($approved ? 'training_approved' : 'training_rejected', ($approved ? 'Menyetujui' : 'Menolak')." pelatihan {$training->training_number} {$training->title}", $training, [], $note);

            return $training;
        });
    }
}
