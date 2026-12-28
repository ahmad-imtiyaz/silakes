<?php

namespace App\Actions\Simulation\Puskesmas;

use App\Actions\Simulation\Hr\HrRules;
use App\Enums\ActivityPlanStatus;
use App\Enums\ActivityPlanType;
use App\Enums\ActivitySetting;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimActivityPlanLine;
use App\Models\Simulation\SimProgram;
use App\Models\Simulation\SimProgramActivity;
use App\Models\Simulation\SimServiceUnit;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Mencatat kegiatan program (KGT-) dalam atau luar gedung (dokumen Bu Arum U-06, Pencatatan kegiatan dan
 * sasaran: "Catat kegiatan dalam dan luar gedung, peserta fiktif, hasil, rujukan, dan tindak lanjut").
 *
 * Kegiatan boleh menunjuk satu baris RPK yang sudah disetujui (program dan jenis kegiatan sama); satu baris
 * RPK hanya dilaksanakan satu kegiatan. Kegiatan tanpa baris RPK ditandai "di luar rencana". Luar gedung
 * wajib menyebut desa; dalam gedung wajib menyebut poli. Tanggal kegiatan tidak boleh di masa depan.
 */
class SaveProgramActivity
{
    public function __construct(private SimContext $sim) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(array $data, ?SimProgramActivity $activity = null): SimProgramActivity
    {
        $this->sim->authorize(SimAbility::RecordProgramActivities);
        PuskesmasRules::facility();

        if ($activity !== null) {
            $this->sim->assertInWorkspace($activity);
            $program = $activity->program;
        } else {
            $program = SimProgram::query()->find((int) ($data['sim_program_id'] ?? 0)) ?? throw new BusinessRuleException('Pilih program.');
            if (! $program->is_active) {
                throw new BusinessRuleException("Program {$program->code} tidak aktif.");
            }
        }

        $kind = PuskesmasRules::activityKind($program, $data['activity_kind'] ?? null);
        $setting = ActivitySetting::tryFrom((string) ($data['setting'] ?? '')) ?? throw new BusinessRuleException('Pilih dalam gedung atau luar gedung.');
        $heldOn = HrRules::date($data['held_on'] ?? null, 'tanggal kegiatan');
        if ($heldOn->isAfter(now()->startOfDay())) {
            throw new BusinessRuleException('Tanggal kegiatan tidak boleh di masa depan. Kegiatan dicatat setelah dilaksanakan.');
        }

        $planLine = $this->planLine($data['sim_activity_plan_line_id'] ?? null, $program, $kind, $activity);
        $region = PuskesmasRules::programRegion($program, $data['sim_region_id'] ?? $planLine?->sim_region_id, $setting === ActivitySetting::Outside);
        $network = PuskesmasRules::network($data['sim_network_unit_id'] ?? null, $region);

        $unit = null;
        if ($setting === ActivitySetting::Inside) {
            $unit = SimServiceUnit::query()->find((int) ($data['sim_service_unit_id'] ?? 0)) ?? throw new BusinessRuleException('Kegiatan dalam gedung: pilih poli/unit tempat kegiatan.');
        }

        $attributes = [
            'sim_activity_plan_line_id' => $planLine?->id,
            'activity_kind' => $kind,
            'setting' => $setting,
            'held_on' => $heldOn->toDateString(),
            'sim_region_id' => $region?->id,
            'sim_network_unit_id' => $network?->id,
            'sim_service_unit_id' => $unit?->id,
            'executor_employee_id' => PuskesmasRules::employee($data['executor_employee_id'] ?? null, 'pelaksana')?->id,
            'result_summary' => HrRules::text($data['result_summary'] ?? null, 2000),
            'follow_up' => HrRules::text($data['follow_up'] ?? null, 2000),
        ];

        return DB::transaction(function () use ($activity, $attributes, $program, $planLine): SimProgramActivity {
            if ($planLine !== null) {
                $used = SimProgramActivity::query()->where('sim_activity_plan_line_id', $planLine->id)
                    ->when($activity, fn ($q) => $q->whereKeyNot($activity?->id))->lockForUpdate()->value('activity_number');
                if ($used !== null) {
                    throw new BusinessRuleException("Baris RPK ini sudah dilaksanakan oleh {$used}.");
                }
            }

            if ($activity === null) {
                $activity = SimProgramActivity::query()->create([
                    ...$attributes,
                    'activity_number' => $this->sim->numbers->puskesmasNumber($this->sim->workspace(), 'KGT'),
                    'sim_program_id' => $program->id,
                    'recorded_by' => auth()->id(),
                    'recorder_sim_role' => $this->sim->current->role()?->value,
                ]);
                $this->sim->activity->log('program_activity_recorded', "Mencatat kegiatan {$activity->activity_number} {$program->activityKindName($activity->activity_kind)}", $activity, [
                    'program' => $program->code,
                    'plan_line' => $planLine?->id,
                    'held_on' => $activity->held_on->toDateString(),
                ]);

                return $activity;
            }

            $activity->update($attributes);
            $this->sim->activity->log('program_activity_updated', "Mengubah kegiatan {$activity->activity_number}", $activity, ['plan_line' => $planLine?->id]);

            return $activity;
        });
    }

    private function planLine(mixed $id, SimProgram $program, string $kind, ?SimProgramActivity $activity): ?SimActivityPlanLine
    {
        if ($id === null || (int) $id === 0) {
            return null;
        }

        $line = SimActivityPlanLine::query()->with('plan')->find((int) $id);
        $plan = $line?->plan;

        if ($line === null || $plan === null || $plan->type !== ActivityPlanType::Rpk || $plan->sim_program_id !== $program->id) {
            throw new BusinessRuleException('Pilih baris RPK program ini.');
        }

        // Baris yang sudah ditautkan tetap boleh disimpan ulang walau RPK-nya berubah status.
        if ($plan->status !== ActivityPlanStatus::Approved && $activity?->sim_activity_plan_line_id !== $line->id) {
            throw new BusinessRuleException("{$plan->plan_number} belum disetujui Kepala Puskesmas, jadi barisnya belum bisa dilaksanakan.");
        }

        if ($line->activity_kind !== $kind) {
            throw new BusinessRuleException('Jenis kegiatan harus sama dengan jenis kegiatan pada baris RPK.');
        }

        return $line;
    }
}
