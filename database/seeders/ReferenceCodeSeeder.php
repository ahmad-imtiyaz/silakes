<?php

namespace Database\Seeders;

use App\Enums\ReferenceCodeSystem;
use App\Models\ReferenceCode;
use Illuminate\Database\Seeder;

/**
 * Daftar kecil kode diagnosis (ICD-10) dan tindakan (ICD-9-CM) untuk LATIHAN PENGODEAN
 * administratif. Bukan alat bantu diagnosis. Dosen dapat menambah kode sesuai paket kasus.
 */
class ReferenceCodeSeeder extends Seeder
{
    public function run(): void
    {
        $diagnoses = [
            'A09' => 'Diare dan gastroenteritis yang diduga infeksi',
            'J06.9' => 'Infeksi saluran pernapasan atas akut, tidak spesifik',
            'J18.9' => 'Pneumonia, tidak spesifik',
            'I10' => 'Hipertensi esensial (primer)',
            'E11.9' => 'Diabetes melitus tipe 2 tanpa komplikasi',
            'K29.7' => 'Gastritis, tidak spesifik',
            'A91' => 'Demam berdarah dengue',
            'R50.9' => 'Demam, tidak spesifik',
            'M54.5' => 'Nyeri punggung bawah',
            'Z00.0' => 'Pemeriksaan kesehatan umum',
        ];

        $procedures = [
            '89.03' => 'Wawancara dan evaluasi, digambarkan sebagai komprehensif',
            '89.7' => 'Pemeriksaan fisik umum',
            '90.59' => 'Pemeriksaan mikroskopis darah lainnya',
            '87.44' => 'Rontgen thorax rutin',
            '99.18' => 'Injeksi atau infus elektrolit',
        ];

        foreach ([[ReferenceCodeSystem::DiagnosisPractice, $diagnoses], [ReferenceCodeSystem::ProcedurePractice, $procedures]] as [$system, $codes]) {
            foreach ($codes as $code => $description) {
                ReferenceCode::query()->updateOrCreate(['system' => $system, 'code' => $code], ['description' => $description]);
            }
        }
    }
}
