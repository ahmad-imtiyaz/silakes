<?php

namespace Database\Seeders;

use App\Enums\DatasetSource;
use App\Enums\FacilityType;
use App\Models\SimDataset;
use App\Simulation\Datasets\RsuSehatBersamaDataset;
use Illuminate\Database\Seeder;

/**
 * Paket data simulasi bawaan. Paket Puskesmas ditambahkan di Tahap 2 (U-06).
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
    }
}
