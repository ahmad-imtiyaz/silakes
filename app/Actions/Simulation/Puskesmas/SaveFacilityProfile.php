<?php

namespace App\Actions\Simulation\Puskesmas;

use App\Actions\Simulation\Hr\HrRules;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimFacility;
use App\Simulation\SimContext;

/**
 * Pengelola Data mencatat identitas Puskesmas (dokumen Bu Arum U-06 "Profil fasilitas dan wilayah":
 * "Catat identitas Puskesmas … serta sumber dan periode data"). Kode fasilitas tidak diubah karena
 * menjadi penanda fasilitas di rekap U-03.
 */
class SaveFacilityProfile
{
    public function __construct(private SimContext $sim) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(array $data): SimFacility
    {
        $this->sim->authorize(SimAbility::ManagePuskesmasProfile);
        $facility = PuskesmasRules::facility();

        $name = HrRules::text($data['name'] ?? null, 255) ?? throw new BusinessRuleException('Tulis nama Puskesmas.');
        $head = PuskesmasRules::employee($data['head_employee_id'] ?? null, 'kepala Puskesmas');
        $area = HrRules::isBlank($data['area_km2'] ?? null) ? null : HrRules::number($data['area_km2'], 'Luas wilayah (km²)', 0, 100_000);
        $year = PuskesmasRules::count($data['data_year'] ?? null, 'Periode data (tahun)', false, 2100);

        if ($year !== null && $year < 2000) {
            throw new BusinessRuleException('Periode data (tahun) harus 2000 sampai 2100.');
        }

        $profile = [
            'district' => HrRules::text($data['district'] ?? null, 150),
            'regency' => HrRules::text($data['regency'] ?? null, 150),
            'category' => HrRules::text($data['category'] ?? null, 100),
            'head_employee' => $head?->employee_number,
            'phone' => HrRules::text($data['phone'] ?? null, 50),
            'area_km2' => $area,
            'data_source' => HrRules::text($data['data_source'] ?? null, 150),
            'data_year' => $year,
        ];

        $facility->update([
            'name' => $name,
            'address' => HrRules::text($data['address'] ?? null, 500),
            'profile' => $profile,
        ]);

        $this->sim->activity->log('puskesmas_profile_updated', "Memperbarui profil {$facility->name}", $facility, [
            'fields' => array_values(array_diff(array_keys($facility->getChanges()), ['updated_at'])),
        ]);

        return $facility;
    }
}
