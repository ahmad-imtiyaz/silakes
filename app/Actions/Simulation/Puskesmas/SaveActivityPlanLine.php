<?php

namespace App\Actions\Simulation\Puskesmas;

use App\Actions\Simulation\Hr\HrRules;
use App\Enums\ActivityPlanType;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimActivityPlan;
use App\Models\Simulation\SimActivityPlanLine;
use App\Simulation\SimContext;

/**
 * Baris kegiatan RUK/RPK (dokumen Bu Arum U-06: "Isi jadwal, lokasi, pelaksana, kebutuhan biaya, dan target").
 *
 * - RUK: jadwal = bulan pelaksanaan (boleh beberapa bulan).
 * - RPK: jadwal = tanggal pelaksanaan di tahun rencana. Baris boleh menunjuk baris RUK asal; baris di luar
 *   RUK wajib diberi keterangan dan ditandai "tidak ada di RUK".
 *
 * Hanya rencana draf atau dikembalikan yang bisa diubah.
 */
class SaveActivityPlanLine
{
    public function __construct(private SimContext $sim) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(SimActivityPlan $plan, array $data, ?SimActivityPlanLine $line = null): SimActivityPlanLine
    {
        $this->sim->authorize(SimAbility::ManageActivityPlans);
        PuskesmasRules::facility();
        $this->sim->assertInWorkspace($plan);

        if ($line !== null && $line->sim_activity_plan_id !== $plan->id) {
            throw new BusinessRuleException('Baris ini bukan bagian dari rencana yang dipilih.');
        }

        if (! $plan->status->isEditable()) {
            throw new BusinessRuleException("{$plan->plan_number} sudah {$plan->status->label()} dan tidak bisa diubah.");
        }

        $program = $plan->program;
        $region = PuskesmasRules::programRegion($program, $data['sim_region_id'] ?? null);
        $notes = HrRules::text($data['notes'] ?? null, 1000);

        $attributes = [
            'activity_kind' => PuskesmasRules::activityKind($program, $data['activity_kind'] ?? null),
            'name' => HrRules::text($data['name'] ?? null, 255) ?? throw new BusinessRuleException('Tulis nama kegiatan.'),
            'objective' => HrRules::text($data['objective'] ?? null, 1000),
            'target_value' => HrRules::number($data['target_value'] ?? null, 'Target', 0, 1_000_000),
            'target_unit' => HrRules::text($data['target_unit'] ?? null, 40) ?? throw new BusinessRuleException('Tulis satuan target (mis. balita, kali).'),
            'sim_region_id' => $region?->id,
            'sim_network_unit_id' => PuskesmasRules::network($data['sim_network_unit_id'] ?? null, $region)?->id,
            'location' => HrRules::text($data['location'] ?? null, 255),
            'executor_employee_id' => PuskesmasRules::employee($data['executor_employee_id'] ?? null, 'pelaksana')?->id,
            'cost_estimate' => PuskesmasRules::money($data['cost_estimate'] ?? null, 'Kebutuhan biaya'),
            'notes' => $notes,
        ];

        if ($attributes['location'] === null && $region === null) {
            throw new BusinessRuleException('Isi lokasi kegiatan: pilih desa/jejaring atau tulis tempatnya.');
        }

        if ($plan->type === ActivityPlanType::Ruk) {
            $attributes['planned_months'] = $this->months($data['planned_months'] ?? []);
            $attributes['planned_on'] = null;
            $attributes['ruk_line_id'] = null;
        } else {
            $date = HrRules::date($data['planned_on'] ?? null, 'tanggal pelaksanaan');
            if ($date->year !== $plan->year) {
                throw new BusinessRuleException("Tanggal pelaksanaan harus di tahun {$plan->year}.");
            }

            $rukLine = null;
            if ((int) ($data['ruk_line_id'] ?? 0) !== 0) {
                $rukLine = SimActivityPlanLine::query()->find((int) $data['ruk_line_id']);
                if ($rukLine === null || $plan->source_plan_id === null || $rukLine->sim_activity_plan_id !== $plan->source_plan_id) {
                    throw new BusinessRuleException('Baris RUK asal harus dari RUK sumber RPK ini.');
                }
            }

            if ($rukLine === null && $notes === null) {
                throw new BusinessRuleException('Baris di luar RUK wajib diberi keterangan (alasan kegiatan tambahan).');
            }

            $attributes['planned_on'] = $date->toDateString();
            $attributes['planned_months'] = [$date->month];
            $attributes['ruk_line_id'] = $rukLine?->id;
        }

        if ($line === null) {
            $line = SimActivityPlanLine::query()->create([
                ...$attributes,
                'sim_activity_plan_id' => $plan->id,
                'position' => (int) SimActivityPlanLine::query()->where('sim_activity_plan_id', $plan->id)->max('position') + 1,
            ]);
            $this->sim->activity->log('activity_plan_line_added', "Menambah baris \"{$line->name}\" di {$plan->plan_number}", $plan, ['line_id' => $line->id]);

            return $line;
        }

        $line->update($attributes);
        $this->sim->activity->log('activity_plan_line_updated', "Mengubah baris \"{$line->name}\" di {$plan->plan_number}", $plan, ['line_id' => $line->id]);

        return $line;
    }

    /**
     * @return list<int>
     */
    private function months(mixed $value): array
    {
        $months = [];
        foreach ((array) $value as $month) {
            $month = (int) $month;
            if ($month >= 1 && $month <= 12) {
                $months[$month] = $month;
            }
        }

        if ($months === []) {
            throw new BusinessRuleException('Pilih minimal satu bulan pelaksanaan.');
        }

        ksort($months);

        return array_values($months);
    }
}
