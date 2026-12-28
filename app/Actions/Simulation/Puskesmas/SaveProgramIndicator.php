<?php

namespace App\Actions\Simulation\Puskesmas;

use App\Actions\Simulation\Hr\HrRules;
use App\Enums\DenominatorSource;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimProgram;
use App\Models\Simulation\SimProgramIndicator;
use App\Simulation\Puskesmas\PuskesmasSettings;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Penanggung Jawab Program mengisi kamus indikator: definisi, pembilang, penyebut + sumbernya, target,
 * periode, sumber verifikasi, dan penanggung jawab. Sumber penyebut dipilih per indikator (keputusan
 * user 29 Des 2026). Periode hitung latihan: bulanan.
 */
class SaveProgramIndicator
{
    public function __construct(private SimContext $sim) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(SimProgram $program, array $data, ?SimProgramIndicator $indicator = null): SimProgramIndicator
    {
        $this->sim->authorize(SimAbility::ManagePrograms);
        PuskesmasRules::facility();
        $this->sim->assertInWorkspace(...array_filter([$program, $indicator]));

        if ($indicator !== null && $indicator->sim_program_id !== $program->id) {
            throw new BusinessRuleException('Indikator ini bukan milik program tersebut.');
        }

        $code = PuskesmasRules::code($data['code'] ?? null, 'indikator', 'IND-02');
        $group = HrRules::isBlank($data['target_group'] ?? null) ? $program->target_group : (string) $data['target_group'];
        if (! PuskesmasSettings::for($this->sim->workspace())->hasTargetGroup($group)) {
            throw new BusinessRuleException('Pilih kelompok sasaran indikator.');
        }

        $programKinds = array_column($program->activity_kinds, 'code');
        $counted = array_values(array_unique(array_map('strval', (array) ($data['counted_kinds'] ?? []))));
        if ($counted === [] || array_diff($counted, $programKinds) !== []) {
            throw new BusinessRuleException('Pilih paling sedikit satu jenis kegiatan program yang dihitung sebagai pembilang.');
        }

        $target = HrRules::number($data['target_percent'] ?? null, 'Target (%)', 0.01, 100);
        $pic = PuskesmasRules::employee($data['pic_employee_id'] ?? null, 'penanggung jawab indikator');

        $attributes = [
            'sim_program_id' => $program->id,
            'code' => $code,
            'name' => HrRules::text($data['name'] ?? null, 200) ?? throw new BusinessRuleException('Tulis nama indikator.'),
            'definition' => HrRules::text($data['definition'] ?? null, 2000),
            'numerator_definition' => HrRules::text($data['numerator_definition'] ?? null, 2000) ?? throw new BusinessRuleException('Tulis definisi pembilang.'),
            'denominator_definition' => HrRules::text($data['denominator_definition'] ?? null, 2000) ?? throw new BusinessRuleException('Tulis definisi penyebut.'),
            'denominator_source' => DenominatorSource::tryFrom((string) ($data['denominator_source'] ?? '')) ?? throw new BusinessRuleException('Pilih sumber angka penyebut.'),
            'target_group' => $group,
            'counted_kinds' => $counted,
            'target_percent' => round($target, 2),
            'frequency' => 'monthly',
            'verification_source' => HrRules::text($data['verification_source'] ?? null, 255) ?? throw new BusinessRuleException('Tulis sumber verifikasi, mis. register kegiatan Posyandu.'),
            'pic_employee_id' => ($pic ?? $program->pic)?->id,
            'is_active' => filter_var($data['is_active'] ?? true, FILTER_VALIDATE_BOOL),
        ];

        return DB::transaction(function () use ($indicator, $attributes, $code, $program): SimProgramIndicator {
            if (SimProgramIndicator::query()->where('code', $code)->when($indicator, fn ($q) => $q->whereKeyNot($indicator?->id))->exists()) {
                throw new BusinessRuleException("Kode indikator {$code} sudah dipakai.");
            }

            $created = $indicator === null;
            $indicator ??= new SimProgramIndicator;
            $indicator->fill($attributes)->save();

            $this->sim->activity->log($created ? 'program_indicator_created' : 'program_indicator_updated', ($created ? 'Menambah' : 'Mengubah')." indikator {$indicator->code} {$indicator->name} ({$program->code})", $indicator, [
                'target_percent' => (float) $indicator->target_percent,
                'denominator_source' => $indicator->denominator_source->value,
            ]);

            return $indicator;
        });
    }
}
