<?php

namespace App\Actions\Simulation\Puskesmas;

use App\Actions\Simulation\Hr\HrRules;
use App\Enums\ActivitySetting;
use App\Enums\SimAbility;
use App\Enums\VisitStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimActivityParticipant;
use App\Models\Simulation\SimProgram;
use App\Models\Simulation\SimProgramActivity;
use App\Models\Simulation\SimProgramTarget;
use App\Models\Simulation\SimVisit;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Tombol "Catat ke program" di register kunjungan (dokumen Bu Arum U-06, Pendaftaran dan pelayanan dasar:
 * "Hubungkan kunjungan pasien dengan catatan program bila relevan").
 *
 * Pasien yang tertaut ke sasaran aktif program dicatat sebagai peserta kegiatan **dalam gedung** pada
 * tanggal kunjungan, di poli kunjungan, untuk jenis kegiatan yang dipilih. Kegiatan (KGT-) dibuat otomatis
 * bila belum ada; satu sasaran hanya sekali per kegiatan. Kunjungan harus sedang dilayani atau selesai.
 */
class RecordVisitToProgram
{
    public function __construct(private SimContext $sim) {}

    public function handle(SimVisit $visit, SimProgram $program, string $activityKind, ?string $note = null): SimActivityParticipant
    {
        $this->sim->authorize(SimAbility::RecordProgramActivities);
        PuskesmasRules::facility();
        $this->sim->assertInWorkspace($visit);
        $this->sim->assertInWorkspace($program);

        if (! in_array($visit->status, [VisitStatus::InService, VisitStatus::Done], true)) {
            throw new BusinessRuleException("Kunjungan {$visit->visit_number} belum dilayani. Catat ke program setelah pelayanan dimulai.");
        }

        if (! $program->is_active) {
            throw new BusinessRuleException("Program {$program->code} tidak aktif.");
        }

        if (! in_array($activityKind, array_column($program->activity_kinds, 'code'), true)) {
            throw new BusinessRuleException('Pilih jenis kegiatan dari daftar jenis kegiatan program.');
        }

        $target = SimProgramTarget::query()->active()
            ->where('sim_patient_id', $visit->sim_patient_id)
            ->where('target_group', $program->target_group)
            ->first()
            ?? throw new BusinessRuleException("Pasien {$visit->patient->rm_number} belum tertaut ke sasaran aktif program {$program->code}. Tautkan pasien di register sasaran lebih dulu.");

        if ($program->regionIds() !== [] && ! in_array($target->sim_region_id, $program->regionIds(), true)) {
            throw new BusinessRuleException("Sasaran {$target->target_number} berdomisili di luar wilayah program {$program->code}.");
        }

        $note = HrRules::text($note, 500);

        return DB::transaction(function () use ($visit, $program, $activityKind, $target, $note): SimActivityParticipant {
            $heldOn = $visit->registered_at->toDateString();

            if (SimActivityParticipant::query()->where('sim_visit_id', $visit->id)
                ->whereHas('activity', fn ($q) => $q->where('sim_program_id', $program->id)->where('activity_kind', $activityKind))->exists()) {
                throw new BusinessRuleException("Kunjungan {$visit->visit_number} sudah dicatat ke {$program->activityKindName($activityKind)}.");
            }

            $activity = SimProgramActivity::query()
                ->where('sim_program_id', $program->id)
                ->where('activity_kind', $activityKind)
                ->where('setting', ActivitySetting::Inside->value)
                ->where('sim_service_unit_id', $visit->sim_service_unit_id)
                ->whereDate('held_on', $heldOn)
                ->lockForUpdate()
                ->first();

            if ($activity === null) {
                $activity = SimProgramActivity::query()->create([
                    'activity_number' => $this->sim->numbers->puskesmasNumber($this->sim->workspace(), 'KGT'),
                    'sim_program_id' => $program->id,
                    'activity_kind' => $activityKind,
                    'setting' => ActivitySetting::Inside->value,
                    'held_on' => $heldOn,
                    'sim_service_unit_id' => $visit->sim_service_unit_id,
                    'executor_employee_id' => $visit->doctor_id,
                    'result_summary' => 'Dicatat dari kunjungan poli.',
                    'recorded_by' => auth()->id(),
                    'recorder_sim_role' => $this->sim->current->role()?->value,
                ]);
            } elseif ($activity->participants()->where('sim_program_target_id', $target->id)->exists()) {
                throw new BusinessRuleException("Sasaran {$target->target_number} sudah tercatat di kegiatan {$activity->activity_number}.");
            }

            $participant = $activity->participants()->create([
                'sim_workspace_id' => $this->sim->workspace()->id,
                'sim_program_target_id' => $target->id,
                'served' => true,
                'result_note' => $note,
                'sim_visit_id' => $visit->id,
            ]);

            $this->sim->activity->log('visit_recorded_to_program', "Mencatat kunjungan {$visit->visit_number} ke {$program->activityKindName($activityKind)} ({$activity->activity_number})", $activity, [
                'visit' => $visit->visit_number,
                'target' => $target->target_number,
                'program' => $program->code,
                'activity_kind' => $activityKind,
            ]);

            return $participant;
        });
    }
}
