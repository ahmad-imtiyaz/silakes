<?php

namespace App\Actions\Simulation\Puskesmas;

use App\Actions\Simulation\Hr\HrRules;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimProgram;
use App\Models\Simulation\SimProgramActivity;
use App\Models\Simulation\SimRegion;
use App\Simulation\Puskesmas\PuskesmasSettings;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Penanggung Jawab Program menyusun profil program (dokumen Bu Arum U-06 "Profil program dan
 * indikator": "Definisikan masalah prioritas, klaster atau program, sasaran, target, wilayah, …, dan
 * penanggung jawab"). Target, indikator, pembilang, penyebut, dan sumber verifikasi ada di kamus
 * indikator (SaveProgramIndicator). Jenis kegiatan program menentukan kegiatan mana yang dihitung.
 */
class SaveProgram
{
    public function __construct(private SimContext $sim) {}

    /**
     * @param  array<string, mixed>  $data  activity_kinds: daftar nama (teks per baris) atau [{code, name}]
     */
    public function handle(array $data, ?SimProgram $program = null): SimProgram
    {
        $this->sim->authorize(SimAbility::ManagePrograms);
        PuskesmasRules::facility();
        if ($program !== null) {
            $this->sim->assertInWorkspace($program);
        }

        $settings = PuskesmasSettings::for($this->sim->workspace());
        $code = PuskesmasRules::code($data['code'] ?? null, 'program', 'PRG-02');
        $group = (string) ($data['target_group'] ?? '');
        if (! $settings->hasTargetGroup($group)) {
            throw new BusinessRuleException('Pilih kelompok sasaran program.');
        }

        $cluster = HrRules::text($data['cluster'] ?? null, 100);
        if ($cluster !== null && ! $settings->acceptsCluster($cluster)) {
            throw new BusinessRuleException('Pilih klaster dari daftar paket data.');
        }

        $regionIds = array_values(array_unique(array_map('intval', (array) ($data['region_ids'] ?? []))));
        if ($regionIds !== [] && SimRegion::query()->whereIn('id', $regionIds)->count() !== count($regionIds)) {
            throw new BusinessRuleException('Wilayah program harus dipilih dari desa wilayah kerja.');
        }

        $kinds = $this->kinds($data['activity_kinds'] ?? null);
        $pic = PuskesmasRules::employee($data['pic_employee_id'] ?? null, 'penanggung jawab program')
            ?? throw new BusinessRuleException('Pilih penanggung jawab program.');

        $attributes = [
            'code' => $code,
            'name' => HrRules::text($data['name'] ?? null, 150) ?? throw new BusinessRuleException('Tulis nama program.'),
            'cluster' => $cluster,
            'priority_problem' => HrRules::text($data['priority_problem'] ?? null, 2000) ?? throw new BusinessRuleException('Tulis masalah prioritas yang ditangani program.'),
            'target_group' => $group,
            'region_ids' => $regionIds,
            'activity_kinds' => $kinds,
            'pic_employee_id' => $pic->id,
            'is_active' => filter_var($data['is_active'] ?? true, FILTER_VALIDATE_BOOL),
        ];

        return DB::transaction(function () use ($program, $attributes, $code, $kinds): SimProgram {
            if (SimProgram::query()->where('code', $code)->when($program, fn ($q) => $q->whereKeyNot($program?->id))->exists()) {
                throw new BusinessRuleException("Kode program {$code} sudah dipakai.");
            }

            if ($program !== null) {
                $this->guardRemovedKinds($program, array_column($kinds, 'code'));
            }

            $created = $program === null;
            $program ??= new SimProgram;
            $program->fill($attributes)->save();

            $this->sim->activity->log($created ? 'program_created' : 'program_updated', ($created ? 'Menyusun' : 'Mengubah')." profil program {$program->code} {$program->name}", $program, [
                'target_group' => $program->target_group,
                'activity_kinds' => array_column($kinds, 'code'),
            ]);

            return $program;
        });
    }

    /**
     * @return list<array{code: string, name: string}>
     */
    private function kinds(mixed $value): array
    {
        $raw = is_array($value) ? $value : (preg_split('/\R/', (string) $value) ?: []);
        $kinds = [];

        foreach ($raw as $item) {
            $name = HrRules::text(is_array($item) ? ($item['name'] ?? null) : $item, 100);
            if ($name === null) {
                continue;
            }

            $code = is_array($item) && ! HrRules::isBlank($item['code'] ?? null)
                ? (string) $item['code']
                : Str::limit(Str::slug($name, '_'), 40, '');

            if ($code === '' || isset($kinds[$code])) {
                throw new BusinessRuleException("Jenis kegiatan \"{$name}\" kembar atau tidak valid.");
            }

            $kinds[$code] = ['code' => $code, 'name' => $name];
        }

        if ($kinds === []) {
            throw new BusinessRuleException('Isi paling sedikit satu jenis kegiatan program, mis. Penimbangan balita.');
        }

        return array_values($kinds);
    }

    /**
     * Jenis kegiatan yang sudah dipakai indikator atau kegiatan tidak boleh dihapus dari program.
     *
     * @param  list<string>  $codes
     */
    private function guardRemovedKinds(SimProgram $program, array $codes): void
    {
        $removed = array_diff(array_column($program->activity_kinds, 'code'), $codes);
        if ($removed === []) {
            return;
        }

        $usedByIndicator = $program->indicators()->get()->contains(fn ($indicator) => array_intersect($indicator->counted_kinds, $removed) !== []);
        $usedByActivity = SimProgramActivity::query()->where('sim_program_id', $program->id)->whereIn('activity_kind', $removed)->exists();

        if ($usedByIndicator || $usedByActivity) {
            throw new BusinessRuleException('Jenis kegiatan yang sudah dipakai indikator atau kegiatan tidak bisa dihapus dari program.');
        }
    }
}
