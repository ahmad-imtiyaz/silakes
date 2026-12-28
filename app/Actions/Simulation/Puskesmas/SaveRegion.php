<?php

namespace App\Actions\Simulation\Puskesmas;

use App\Actions\Simulation\Hr\HrRules;
use App\Enums\RegionType;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimRegion;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Pengelola Data menambah atau mengubah desa/kelurahan wilayah kerja: jumlah penduduk, jumlah KK,
 * sumber dan periode data (dokumen Bu Arum U-06 "Profil fasilitas dan wilayah").
 */
class SaveRegion
{
    public function __construct(private SimContext $sim) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(array $data, ?SimRegion $region = null): SimRegion
    {
        $this->sim->authorize(SimAbility::ManagePuskesmasProfile);
        $facility = PuskesmasRules::facility();
        if ($region !== null) {
            $this->sim->assertInWorkspace($region);
        }

        $code = PuskesmasRules::code($data['code'] ?? null, 'desa', 'DS-C');
        $year = PuskesmasRules::count($data['data_year'] ?? null, 'Periode data (tahun)', false, 2100);
        if ($year !== null && $year < 2000) {
            throw new BusinessRuleException('Periode data (tahun) harus 2000 sampai 2100.');
        }

        $attributes = [
            'sim_facility_id' => $facility->id,
            'code' => $code,
            'name' => HrRules::text($data['name'] ?? null, 100) ?? throw new BusinessRuleException('Tulis nama desa/kelurahan.'),
            'type' => RegionType::tryFrom((string) ($data['type'] ?? '')) ?? throw new BusinessRuleException('Pilih jenis wilayah: desa atau kelurahan.'),
            'population' => PuskesmasRules::count($data['population'] ?? null, 'Jumlah penduduk'),
            'households' => PuskesmasRules::count($data['households'] ?? null, 'Jumlah KK'),
            'data_source' => HrRules::text($data['data_source'] ?? null, 150),
            'data_year' => $year,
        ];

        return DB::transaction(function () use ($region, $attributes, $code): SimRegion {
            if (SimRegion::query()->where('code', $code)->when($region, fn ($q) => $q->whereKeyNot($region?->id))->exists()) {
                throw new BusinessRuleException("Kode desa {$code} sudah dipakai.");
            }

            $created = $region === null;
            $region ??= new SimRegion;
            $region->fill($attributes)->save();

            $this->sim->activity->log($created ? 'region_created' : 'region_updated', ($created ? 'Menambah' : 'Mengubah')." wilayah {$region->code} {$region->name}", $region, [
                'population' => $region->population,
                'households' => $region->households,
            ]);

            return $region;
        });
    }
}
