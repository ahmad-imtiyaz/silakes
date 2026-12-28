<?php

namespace App\Actions\Simulation\Puskesmas;

use App\Actions\Simulation\Hr\HrRules;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimRegion;
use App\Models\Simulation\SimTargetEstimate;
use App\Simulation\Puskesmas\PuskesmasSettings;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Pengelola Data mengisi tabel sasaran: angka satu kelompok sasaran di satu desa untuk satu tahun,
 * beserta sumbernya (dokumen Bu Arum U-06: "kelompok sasaran, serta sumber dan periode data").
 * Satu desa × kelompok × tahun hanya satu baris; menyimpan ulang berarti memperbarui.
 */
class SaveTargetEstimate
{
    public function __construct(private SimContext $sim) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(array $data): SimTargetEstimate
    {
        $this->sim->authorize(SimAbility::ManagePuskesmasProfile);
        PuskesmasRules::facility();

        $region = SimRegion::query()->find((int) ($data['sim_region_id'] ?? 0)) ?? throw new BusinessRuleException('Pilih desa.');
        $group = (string) ($data['target_group'] ?? '');
        $settings = PuskesmasSettings::for($this->sim->workspace());

        if (! $settings->hasTargetGroup($group)) {
            throw new BusinessRuleException('Pilih kelompok sasaran dari daftar.');
        }

        $year = (int) PuskesmasRules::count($data['year'] ?? null, 'Tahun', true, 2100);
        if ($year < 2000) {
            throw new BusinessRuleException('Tahun harus 2000 sampai 2100.');
        }

        $count = (int) PuskesmasRules::count($data['estimated_count'] ?? null, 'Jumlah sasaran', true);
        $source = HrRules::text($data['data_source'] ?? null, 150) ?? throw new BusinessRuleException('Tulis sumber data sasaran, mis. Pendataan kader Posyandu.');

        return DB::transaction(function () use ($region, $group, $year, $count, $source, $settings): SimTargetEstimate {
            $estimate = SimTargetEstimate::query()->lockForUpdate()->firstOrNew([
                'sim_region_id' => $region->id,
                'target_group' => $group,
                'year' => $year,
            ]);
            $before = $estimate->exists ? $estimate->estimated_count : null;
            $estimate->fill(['estimated_count' => $count, 'data_source' => $source])->save();

            $this->sim->activity->log('target_estimate_saved', "Tabel sasaran {$settings->targetGroupName($group)} {$region->name} {$year}: {$count}", $estimate, [
                'before' => $before,
                'after' => $count,
            ]);

            return $estimate;
        });
    }
}
