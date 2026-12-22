<?php

namespace Database\Seeders;

use App\Models\Unit;
use Illuminate\Database\Seeder;

/**
 * Enam unit fungsi praktik (Panduan Bab II 2.3, Bab IV; AGENT.md §1).
 */
class UnitSeeder extends Seeder
{
    public function run(): void
    {
        $units = [
            ['U-01', 'Administrasi Pelayanan Kesehatan / Mini Klinik', 'Registrasi pasien, antrean, rawat jalan, penunjang, admisi dan tempat tidur, serah terima ke RME dan kasir.', '#6D3FD8'],
            ['U-02', 'Rekam Medis dan Informasi Kesehatan', 'Indeks pasien, berkas fisik dan tracer, RME latihan, pengodean, kelengkapan, finalisasi dan adendum, kerahasiaan.', '#0E8F8A'],
            ['U-03', 'Sistem Informasi Manajemen Kesehatan', 'Demonstrasi SIMRS/SIMPUS, impor dan validasi data, rekap, dasbor operasional, pelaporan dan ekspor.', '#0B7BC4'],
            ['U-04', 'Manajemen Mutu dan Keselamatan Pasien', 'Indikator mutu, audit internal, register risiko, pelaporan insiden, RCA, FMEA, tindak lanjut.', '#D92D20'],
            ['U-05', 'Manajemen SDM, Keuangan, dan Logistik', 'Analisis jabatan dan beban kerja, jadwal dinas, tarif dan tagihan, anggaran, unit cost, transaksi gudang dan stok.', '#B45309'],
            ['U-06', 'Manajemen Puskesmas dan Program Kesehatan', 'Profil wilayah, pelayanan dasar, profil program, RUK/RPK, pencatatan kegiatan dan sasaran, evaluasi program.', '#0F9F5F'],
        ];

        foreach ($units as [$code, $name, $focus, $color]) {
            Unit::query()->updateOrCreate(['code' => $code], [
                'name' => $name,
                'focus' => $focus,
                'color' => $color,
                'illustration_path' => 'images/unit-'.strtolower(str_replace('-', '', $code)).'.svg',
            ]);
        }
    }
}
