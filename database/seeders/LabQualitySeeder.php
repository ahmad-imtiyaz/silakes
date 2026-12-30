<?php

namespace Database\Seeders;

use App\Lab\Quality\LabQualityDefaults;
use App\Models\ControlledDocument;
use App\Models\LabIndicator;
use Illuminate\Database\Seeder;

/**
 * Isi bawaan mutu lab (Langkah 28): tujuh indikator Bab 9.1 dan daftar dokumen pengelolaan wajib tanpa berkas.
 * Hanya mengisi yang belum ada, jadi aman dijalankan ulang (silakes:install).
 */
class LabQualitySeeder extends Seeder
{
    public function run(): void
    {
        foreach (LabQualityDefaults::INDICATORS as $position => $indicator) {
            LabIndicator::query()->firstOrCreate(['code' => $indicator['code']], [...$indicator, 'position' => $position + 1]);
        }

        if (ControlledDocument::withTrashed()->exists()) {
            return;
        }

        foreach (LabQualityDefaults::REQUIRED_DOCUMENTS as $document) {
            ControlledDocument::query()->create([...$document, 'is_required' => true, 'revision' => 0, 'status' => 'active']);
        }
    }
}
