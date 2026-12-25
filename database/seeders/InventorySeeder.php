<?php

namespace Database\Seeders;

use App\Enums\ItemCondition;
use App\Models\InventoryItem;
use App\Models\Room;
use App\Models\Unit;
use Illuminate\Database\Seeder;

/**
 * Usulan inventaris minimal awal per unit (Panduan Bab IV), untuk ±20 mahasiswa.
 * Jumlah berupa rentang diambil batas atasnya; "sesuai kebutuhan/lisensi" diisi 1.
 * Komputer ditempatkan di Area Komputer dan dipakai bergantian (Bab 4.1).
 */
class InventorySeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            'U-01' => [
                ['Meja loket pendaftaran', 2, 'Simulasi registrasi dan admission'],
                ['Komputer', 2, 'Pendaftaran dan administrasi pasien simulasi'],
                ['Printer', 1, 'Cetak formulir dan bukti administrasi'],
                ['Scanner', 1, 'Digitalisasi dokumen latihan'],
                ['Kursi tunggu', 10, 'Simulasi area tunggu'],
                ['Meja konsultasi dan kursi (set)', 2, 'Simulasi alur konsultasi administratif'],
                ['Tempat tidur pasien simulasi', 1, 'Pengenalan tata ruang dan alur rawat (bukan tindakan klinis)'],
                ['Papan alur pelayanan', 1, 'Visualisasi alur pasien'],
                ['Sistem antrean sederhana (set)', 1, 'Simulasi antrean'],
            ],
            'U-02' => [
                ['Komputer', 4, 'Input dan pengelolaan dokumen simulasi'],
                ['Printer', 1, 'Cetak dokumen latihan'],
                ['Scanner', 1, 'Digitalisasi dokumen'],
                ['Filling cabinet', 2, 'Penyimpanan berkas simulasi'],
                ['Rak dokumen', 2, 'Pengelompokan dokumen'],
                ['Map rekam medis simulasi', 50, 'Berkas pasien fiktif'],
                ['Formulir rekam medis simulasi (set)', 50, 'Latihan pengisian dokumen'],
                ['Label/kode indeks (paket)', 1, 'Latihan indeks dan penelusuran'],
            ],
            'U-03' => [
                ['Komputer/laptop', 10, 'Praktik individu/kelompok'],
                ['Server/NAS atau penyimpanan jaringan', 1, 'Penyimpanan dan berbagi data latihan'],
                ['Router dan access point (set)', 1, 'Jaringan lokal/internet'],
                ['LCD proyektor/layar (set)', 1, 'Demonstrasi dosen'],
                ['Printer jaringan', 1, 'Cetak laporan'],
                ['UPS', 1, 'Perlindungan perangkat penting'],
                ['Aplikasi demonstrasi SIMRS/SIMPUS (akses)', 1, 'Simulasi tanpa data pasien asli'],
                ['Aplikasi pengolah data/dashboard (lisensi)', 1, 'Analisis dan visualisasi data'],
            ],
            'U-04' => [
                ['Komputer', 2, 'Analisis data mutu'],
                ['LCD proyektor', 1, 'Diskusi dan presentasi'],
                ['Whiteboard/papan indikator', 1, 'Pemetaan indikator dan tindak lanjut'],
                ['Formulir audit mutu (set)', 20, 'Simulasi audit'],
                ['Formulir insiden simulasi (set)', 20, 'Pembelajaran pelaporan insiden'],
                ['Paket contoh SOP dan kebijakan', 1, 'Telaah dokumen'],
                ['Template RCA dan FMEA (paket)', 1, 'Analisis risiko dan akar masalah'],
            ],
            'U-05' => [
                ['Komputer', 4, 'Administrasi dan pengolahan data'],
                ['Printer', 1, 'Cetak laporan dan formulir'],
                ['Meja kerja', 2, 'Simulasi pekerjaan administrasi'],
                ['Filling cabinet', 2, 'Penyimpanan dokumen'],
                ['Rak logistik', 2, 'Simulasi penyimpanan persediaan'],
                ['Kalkulator', 4, 'Perhitungan biaya dan anggaran'],
                ['Formulir SDM, anggaran, pengadaan (set)', 20, 'Latihan administrasi'],
                ['Kartu stok (lembar)', 30, 'Pencatatan persediaan'],
                ['Dokumen klaim BPJS simulasi (paket)', 1, 'Latihan telaah administrasi klaim'],
            ],
            'U-06' => [
                ['Komputer', 2, 'Perencanaan dan pelaporan program'],
                ['Printer', 1, 'Cetak laporan'],
                ['Meja administrasi', 2, 'Simulasi tata kelola'],
                ['Rak dokumen', 2, 'Penyimpanan dokumen program'],
                ['Papan perencanaan program', 1, 'Perencanaan dan monitoring'],
                ['Register dan formulir pelaporan simulasi (paket)', 1, 'Latihan pencatatan dan pelaporan'],
                ['Dokumen profil dan perencanaan puskesmas (paket)', 1, 'Analisis kasus dan evaluasi program'],
            ],
        ];

        $unitIds = Unit::query()->pluck('id', 'code');
        $practiceRoom = Room::query()->where('name', 'Ruang Praktik Terpadu')->value('id');
        $computerRoom = Room::query()->where('name', 'Area Komputer')->value('id');

        foreach ($items as $unitCode => $unitItems) {
            foreach ($unitItems as $index => [$name, $quantity, $function]) {
                $code = str_replace('-', '', $unitCode).'-'.str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT);
                $isComputer = str_starts_with($name, 'Komputer');
                $loanable = preg_match('/^(Meja|Kursi|Tempat tidur|Filling|Rak|Papan|Whiteboard|Server|Map|Formulir|Kartu stok|Label|Sistem antrean|Aplikasi|Dokumen|Register|Template|Paket)/', $name) !== 1;

                InventoryItem::query()->updateOrCreate(['code' => $code], [
                    'name' => $name,
                    'specification' => $function,
                    'unit_id' => $unitIds[$unitCode] ?? null,
                    'room_id' => $isComputer ? $computerRoom : $practiceRoom,
                    'quantity' => $quantity,
                    'condition' => ItemCondition::Good,
                    'is_loanable' => $loanable,
                    'funding_source' => 'Usulan pengadaan Prodi (Bab IV)',
                    'qr_label' => $code,
                ]);
            }
        }
    }
}
