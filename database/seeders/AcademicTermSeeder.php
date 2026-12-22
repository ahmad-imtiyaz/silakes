<?php

namespace Database\Seeders;

use App\Models\AcademicTerm;
use Illuminate\Database\Seeder;

class AcademicTermSeeder extends Seeder
{
    public function run(): void
    {
        AcademicTerm::query()->updateOrCreate(['name' => 'Ganjil 2026/2027'], [
            'starts_on' => '2026-08-24',
            'ends_on' => '2027-01-31',
            'is_active' => false,
        ]);

        AcademicTerm::query()->updateOrCreate(['name' => 'Genap 2026/2027'], [
            'starts_on' => '2027-02-01',
            'ends_on' => '2027-07-31',
            'is_active' => true,
        ]);
    }
}
