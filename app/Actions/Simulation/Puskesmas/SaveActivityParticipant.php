<?php

namespace App\Actions\Simulation\Puskesmas;

use App\Actions\Simulation\Hr\HrRules;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimActivityParticipant;
use App\Models\Simulation\SimProgram;
use App\Models\Simulation\SimProgramActivity;
use App\Models\Simulation\SimProgramTarget;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Peserta fiktif satu kegiatan: dipilih dari register sasaran (pengenal SAS-) atau diketik namanya bila
 * belum terdaftar. Per peserta: dilayani ya/tidak, catatan hasil, dirujuk + tujuan, tindak lanjut.
 * Peserta tanpa pengenal tidak ikut dihitung cakupan (pemeriksaan V-4). Satu sasaran sekali per kegiatan.
 */
class SaveActivityParticipant
{
    public function __construct(private SimContext $sim) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(SimProgramActivity $activity, array $data, ?SimActivityParticipant $participant = null): SimActivityParticipant
    {
        $this->sim->authorize(SimAbility::RecordProgramActivities);
        PuskesmasRules::facility();
        $this->sim->assertInWorkspace($activity);

        if ($participant !== null && $participant->sim_program_activity_id !== $activity->id) {
            throw new BusinessRuleException('Peserta ini bukan peserta kegiatan yang dipilih.');
        }

        $target = null;
        if ((int) ($data['sim_program_target_id'] ?? 0) !== 0) {
            $target = self::target((int) $data['sim_program_target_id'], $activity->program);
        }

        if ($participant?->sim_visit_id !== null && $participant->sim_program_target_id !== $target?->id) {
            throw new BusinessRuleException('Peserta dari kunjungan poli tidak bisa diganti sasarannya.');
        }

        $name = $target === null ? (HrRules::text($data['participant_name'] ?? null, 255) ?? throw new BusinessRuleException('Pilih sasaran dari register, atau tulis nama peserta (fiktif) bila belum terdaftar.')) : null;
        $referred = filter_var($data['referred'] ?? false, FILTER_VALIDATE_BOOL);
        $destination = HrRules::text($data['referral_destination'] ?? null, 255);
        if ($referred && $destination === null) {
            throw new BusinessRuleException('Tulis tujuan rujukan.');
        }

        $attributes = [
            'sim_program_target_id' => $target?->id,
            'participant_name' => $name,
            'served' => filter_var($data['served'] ?? true, FILTER_VALIDATE_BOOL),
            'result_note' => HrRules::text($data['result_note'] ?? null, 1000),
            'referred' => $referred,
            'referral_destination' => $referred ? $destination : null,
            'follow_up' => HrRules::text($data['follow_up'] ?? null, 1000),
        ];

        return DB::transaction(function () use ($activity, $participant, $attributes, $target): SimActivityParticipant {
            if ($target !== null) {
                $exists = SimActivityParticipant::query()->where('sim_program_activity_id', $activity->id)->where('sim_program_target_id', $target->id)
                    ->when($participant, fn ($q) => $q->whereKeyNot($participant?->id))->lockForUpdate()->exists();
                if ($exists) {
                    throw new BusinessRuleException("Sasaran {$target->target_number} sudah tercatat di kegiatan {$activity->activity_number}.");
                }
            }

            if ($participant === null) {
                $participant = SimActivityParticipant::query()->create([...$attributes, 'sim_program_activity_id' => $activity->id]);
                $this->sim->activity->log('activity_participant_added', "Menambah peserta {$participant->displayName()} ke {$activity->activity_number}", $activity, [
                    'target' => $target?->target_number,
                    'served' => $participant->served,
                ]);

                return $participant;
            }

            $participant->update($attributes);
            $this->sim->activity->log('activity_participant_updated', "Mengubah peserta {$participant->displayName()} di {$activity->activity_number}", $activity, [
                'target' => $target?->target_number,
                'served' => $participant->served,
            ]);

            return $participant;
        });
    }

    /**
     * Sasaran yang boleh menjadi peserta: aktif, kelompok sasaran program, berdomisili di wilayah program.
     */
    public static function target(int $id, SimProgram $program): SimProgramTarget
    {
        $target = SimProgramTarget::query()->find($id) ?? throw new BusinessRuleException('Sasaran tidak ditemukan.');

        if (! $target->is_active) {
            throw new BusinessRuleException("Sasaran {$target->target_number} sudah nonaktif.");
        }

        if ($target->target_group !== $program->target_group) {
            throw new BusinessRuleException("Sasaran {$target->target_number} bukan kelompok sasaran program {$program->code}.");
        }

        if ($program->regionIds() !== [] && ! in_array($target->sim_region_id, $program->regionIds(), true)) {
            throw new BusinessRuleException("Sasaran {$target->target_number} berdomisili di luar wilayah program {$program->code}.");
        }

        return $target;
    }
}
