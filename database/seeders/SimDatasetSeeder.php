<?php

namespace Database\Seeders;

use App\Enums\DatasetSource;
use App\Enums\FacilityType;
use App\Models\SimDataset;
use App\Simulation\Datasets\PuskesmasSukamajuDataset;
use App\Simulation\Datasets\RsuSehatBersamaDataset;
use Illuminate\Database\Seeder;

/**
 * Paket data simulasi bawaan: paket dasar RS, paket "Data Sebulan" (riwayat 30 hari untuk latihan U-03),
 * dan paket Puskesmas Sukamaju (U-06; ruang simulasi kedua, keputusan user 29 Des 2026).
 */
class SimDatasetSeeder extends Seeder
{
    public function run(): void
    {
        SimDataset::query()->updateOrCreate(['name' => RsuSehatBersamaDataset::NAME], [
            'facility_type' => FacilityType::Hospital,
            'source' => DatasetSource::Package,
            'payload' => RsuSehatBersamaDataset::payload(),
            'traps' => RsuSehatBersamaDataset::traps(),
            'expected_results' => RsuSehatBersamaDataset::expectedResults(),
        ]);

        SimDataset::query()->updateOrCreate(['name' => RsuSehatBersamaDataset::MONTH_NAME], [
            'facility_type' => FacilityType::Hospital,
            'source' => DatasetSource::Generated,
            'payload' => RsuSehatBersamaDataset::monthPayload(),
            'traps' => RsuSehatBersamaDataset::traps(),
            'expected_results' => RsuSehatBersamaDataset::expectedResults(),
        ]);

        SimDataset::query()->updateOrCreate(['name' => PuskesmasSukamajuDataset::NAME], [
            'facility_type' => FacilityType::Puskesmas,
            'source' => DatasetSource::Package,
            'payload' => PuskesmasSukamajuDataset::payload(),
            'traps' => PuskesmasSukamajuDataset::traps(),
            'expected_results' => PuskesmasSukamajuDataset::expectedResults(),
        ]);
    }
}
