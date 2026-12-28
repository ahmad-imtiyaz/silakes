<?php

namespace App\Actions\Simulation\Puskesmas;

use App\Actions\Simulation\Hr\HrRules;
use App\Enums\Sex;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimNetworkUnit;
use App\Models\Simulation\SimPatient;
use App\Models\Simulation\SimProgramTarget;
use App\Models\Simulation\SimRegion;
use App\Simulation\Puskesmas\PuskesmasSettings;
use App\Simulation\Puskesmas\TargetDuplicates;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Mendata satu orang sasaran program ke register sasaran dengan pengenal SAS- (dokumen Bu Arum U-06:
 * "Gunakan pengenal sasaran untuk membedakan jumlah orang yang dilayani dari jumlah kunjungan").
 *
 * Sebelum menambah, sistem memeriksa calon ganda (nama + tanggal lahir + desa sama, seperti cek calon
 * duplikasi pasien di U-01); bila ada, penyimpanan ditolak kecuali petugas menyatakan orangnya berbeda.
 * Sasaran yang sudah dinonaktifkan tidak diubah lagi.
 */
class SaveProgramTarget
{
    public function __construct(private SimContext $sim) {}

    /**
     * @param  array<string, mixed>  $data  + 'not_duplicate' => true untuk tetap menyimpan walau mirip
     */
    public function handle(array $data, ?SimProgramTarget $target = null): SimProgramTarget
    {
        $this->sim->authorize(SimAbility::RegisterTargets);
        PuskesmasRules::facility();
        if ($target !== null) {
            $this->sim->assertInWorkspace($target);
            if (! $target->is_active) {
                throw new BusinessRuleException("Sasaran {$target->target_number} sudah nonaktif dan tidak bisa diubah.");
            }
        }

        $workspace = $this->sim->workspace();
        $group = (string) ($data['target_group'] ?? '');
        if (! PuskesmasSettings::for($workspace)->hasTargetGroup($group)) {
            throw new BusinessRuleException('Pilih kelompok sasaran dari daftar.');
        }

        $region = SimRegion::query()->find((int) ($data['sim_region_id'] ?? 0)) ?? throw new BusinessRuleException('Pilih desa domisili sasaran.');
        $network = null;
        if ((int) ($data['sim_network_unit_id'] ?? 0) !== 0) {
            $network = SimNetworkUnit::query()->find((int) $data['sim_network_unit_id']);
            if ($network === null || $network->sim_region_id !== $region->id) {
                throw new BusinessRuleException('Jejaring (Posyandu) harus berada di desa domisili sasaran.');
            }
        }

        $birth = HrRules::isBlank($data['birth_date'] ?? null) ? null : HrRules::date($data['birth_date'], 'tanggal lahir');
        $registered = HrRules::isBlank($data['registered_on'] ?? null) ? now()->toImmutable()->startOfDay() : HrRules::date($data['registered_on'], 'tanggal didata');

        if ($birth?->isAfter(now()) || $registered->isAfter(now())) {
            throw new BusinessRuleException('Tanggal lahir dan tanggal didata tidak boleh di masa depan.');
        }

        if ($birth !== null && $registered->lt($birth)) {
            throw new BusinessRuleException('Tanggal didata tidak boleh sebelum tanggal lahir.');
        }

        $patient = null;
        if ((int) ($data['sim_patient_id'] ?? 0) !== 0) {
            $patient = SimPatient::query()->find((int) $data['sim_patient_id']) ?? throw new BusinessRuleException('Pasien tidak ditemukan.');
        }

        $attributes = [
            'target_group' => $group,
            'name' => HrRules::text($data['name'] ?? null, 255) ?? throw new BusinessRuleException('Tulis nama sasaran (fiktif).'),
            'sex' => Sex::tryFrom((string) ($data['sex'] ?? '')) ?? throw new BusinessRuleException('Pilih jenis kelamin.'),
            'birth_date' => $birth?->toDateString(),
            'guardian_name' => HrRules::text($data['guardian_name'] ?? null, 255),
            'address' => HrRules::text($data['address'] ?? null, 255),
            'sim_region_id' => $region->id,
            'sim_network_unit_id' => $network?->id,
            'sim_patient_id' => $patient?->id,
            'registered_on' => $registered->toDateString(),
        ];

        return DB::transaction(function () use ($target, $attributes, $patient, $data, $workspace): SimProgramTarget {
            if ($patient !== null) {
                $linked = SimProgramTarget::query()->active()->where('sim_patient_id', $patient->id)->where('target_group', $attributes['target_group'])
                    ->when($target, fn ($q) => $q->whereKeyNot($target?->id))->value('target_number');
                if ($linked !== null) {
                    throw new BusinessRuleException("Pasien {$patient->rm_number} sudah tertaut ke sasaran {$linked}.");
                }
            }

            $candidate = new SimProgramTarget($attributes);
            $twin = SimProgramTarget::query()->active()
                ->where('target_group', $attributes['target_group'])->where('sim_region_id', $attributes['sim_region_id'])
                ->when($target, fn ($q) => $q->whereKeyNot($target?->id))
                ->get()
                ->first(fn (SimProgramTarget $other) => TargetDuplicates::key($other) === TargetDuplicates::key($candidate));

            if ($twin !== null && ! filter_var($data['not_duplicate'] ?? false, FILTER_VALIDATE_BOOL)) {
                throw new BusinessRuleException("Sasaran dengan nama, tanggal lahir, dan desa yang sama sudah terdaftar ({$twin->target_number}). Periksa dulu agar satu orang tidak terdata dua kali.");
            }

            if ($target === null) {
                $target = SimProgramTarget::query()->create([
                    ...$attributes,
                    'target_number' => $this->sim->numbers->puskesmasNumber($workspace, 'SAS'),
                    'is_active' => true,
                    'recorded_by' => auth()->id(),
                ]);
                $this->sim->activity->log('program_target_created', "Mendata sasaran {$target->target_number} {$target->name}", $target, [
                    'target_group' => $target->target_group,
                    'region' => $target->region->code,
                    'similar_to' => $twin?->target_number,
                ]);

                return $target;
            }

            $target->update($attributes);
            $changes = array_values(array_diff(array_keys($target->getChanges()), ['updated_at']));
            if ($changes !== []) {
                $this->sim->activity->log('program_target_updated', "Mengubah data sasaran {$target->target_number} {$target->name}", $target, ['fields' => $changes]);
            }

            return $target;
        });
    }
}
