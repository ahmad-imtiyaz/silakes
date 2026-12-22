<?php

namespace Database\Seeders;

use App\Enums\ChecklistType;
use App\Models\ChecklistTemplate;
use Illuminate\Database\Seeder;

/**
 * Templat checklist kesiapan, penutupan, dan K3.
 * Sumber: Panduan Bab 6.2 (persiapan & penutupan), Bab 7.2 (pemeliharaan), Bab 8.2–8.3 (keselamatan & etika).
 */
class ChecklistTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $templates = [
            [ChecklistType::Readiness, 'Checklist Kesiapan Praktikum', [
                'Ruang praktik bersih, tertata, dan jalur sirkulasi bebas',
                'Pemeriksaan visual dan fungsi perangkat (komputer, printer, scanner) sebelum penggunaan',
                'Jaringan dan akses aplikasi simulasi berjalan',
                'Akun demonstrasi dan data simulasi (sintetis) siap dipakai',
                'Dokumen simulasi tersedia dan bertanda "DATA SIMULASI – BUKAN DATA PASIEN NYATA"',
                'Alat yang dibutuhkan skenario tersedia dan berkondisi baik',
                'Sarana keselamatan (APAR, P3K, jalur evakuasi) dapat diakses',
            ]],
            [ChecklistType::Closing, 'Checklist Penutupan Praktikum', [
                'Alat dan dokumen simulasi dikembalikan ke tempat penyimpanan',
                'Pemeriksaan visual dan fungsi perangkat sesudah penggunaan; kerusakan dicatat',
                'Data latihan diamankan; akun keluar (logout) dari semua perangkat',
                'Ruang dibersihkan dan ditata kembali',
                'Logbook penggunaan diisi dan ditandatangani',
            ]],
            [ChecklistType::K3, 'Checklist Keselamatan dan Keamanan (K3)', [
                'APAR tersedia sesuai hasil penilaian risiko dan ketentuan gedung',
                'Kotak P3K terpelihara dan mudah dijangkau',
                'Rambu keselamatan, jalur evakuasi, dan informasi titik kumpul terpasang',
                'Tempat sampah terpilah sesuai jenis sampah nonmedis',
                'Instalasi listrik, kabel, stopkontak, dan perangkat aman (tidak berlebih)',
                'Daftar nomor darurat dan prosedur pelaporan insiden tersedia',
                'Alat/ruang ditandai hanya untuk simulasi pendidikan (bukan tindakan klinis)',
            ]],
        ];

        foreach ($templates as [$type, $name, $items]) {
            ChecklistTemplate::query()->updateOrCreate(['type' => $type, 'name' => $name], ['items' => $items]);
        }
    }
}
