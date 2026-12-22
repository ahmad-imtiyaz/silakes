<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\Cpmk;
use App\Models\Unit;
use Illuminate\Database\Seeder;

/**
 * Dua belas mata kuliah dan unit praktik utamanya (Panduan Bab 6.3).
 * Kode mata kuliah FIKTIF; sesuaikan dengan kurikulum Prodi bila sudah tersedia.
 */
class CourseSeeder extends Seeder
{
    public function run(): void
    {
        $courses = [
            ['ADK-201', 'Manajemen Rumah Sakit', 3, ['U-01', 'U-04', 'U-05']],
            ['ADK-202', 'Administrasi Pelayanan Kesehatan', 3, ['U-01']],
            ['ADK-203', 'Manajemen Rekam Medis', 3, ['U-02']],
            ['ADK-204', 'Sistem Informasi Kesehatan', 3, ['U-03']],
            ['ADK-205', 'Manajemen Mutu Pelayanan Kesehatan', 3, ['U-04']],
            ['ADK-206', 'Manajemen SDM Kesehatan', 2, ['U-05']],
            ['ADK-207', 'Manajemen Keuangan/Pembiayaan Kesehatan', 3, ['U-05']],
            ['ADK-208', 'Manajemen Logistik Kesehatan', 2, ['U-05']],
            ['ADK-209', 'Manajemen Puskesmas', 2, ['U-06']],
            ['ADK-210', 'Perencanaan dan Evaluasi Program Kesehatan', 3, ['U-03', 'U-06']],
            ['ADK-211', 'Statistik/Epidemiologi Kesehatan', 3, ['U-03', 'U-06']],
            ['ADK-212', 'Kebijakan Kesehatan', 2, ['U-04', 'U-06']],
        ];

        $unitIds = Unit::query()->pluck('id', 'code');

        foreach ($courses as [$code, $name, $credits, $units]) {
            $course = Course::query()->updateOrCreate(['code' => $code], ['name' => $name, 'credits' => $credits]);
            $course->units()->sync($unitIds->only($units)->values());
        }

        // Contoh CPMK untuk setiap mata kuliah (skenario wajib menautkan CPMK). Ganti dengan CPMK resmi dari RPS.
        $cpmks = [
            'ADK-202' => [
                'CPMK-1' => 'Mahasiswa mampu melakukan registrasi pasien baru dan lama tanpa duplikasi nomor rekam medis.',
                'CPMK-2' => 'Mahasiswa mampu mengelola alur rawat jalan dan rawat inap sesuai prosedur administrasi.',
            ],
            'ADK-203' => [
                'CPMK-1' => 'Mahasiswa mampu mengelola berkas rekam medis fisik dan elektronik sesuai prinsip kerahasiaan.',
                'CPMK-2' => 'Mahasiswa mampu melakukan pengodean, analisis kelengkapan, dan koreksi rekam medis melalui adendum.',
            ],
            'ADK-201' => [
                'CPMK-1' => 'Mahasiswa mampu menelusuri satu kunjungan pasien lintas unit dari pendaftaran hingga tagihan dan laporan.',
                'CPMK-2' => 'Mahasiswa mampu menjelaskan keterkaitan pelayanan, keuangan, dan sumber daya dalam pengelolaan rumah sakit.',
            ],
            'ADK-204' => [
                'CPMK-1' => 'Mahasiswa mampu membaca dan menafsirkan indikator operasional fasilitas kesehatan dari dasbor.',
                'CPMK-2' => 'Mahasiswa mampu menyusun laporan berbasis data dan menelusuri angka laporan ke data sumbernya.',
            ],
            'ADK-205' => [
                'CPMK-1' => 'Mahasiswa mampu menjelaskan indikator mutu dan konsep keselamatan pasien.',
                'CPMK-2' => 'Mahasiswa mampu menganalisis masalah mutu pelayanan dan menyusun rencana tindak lanjut.',
            ],
            'ADK-206' => [
                'CPMK-1' => 'Mahasiswa mampu menyusun analisis jabatan dan menghitung kebutuhan tenaga berdasarkan beban kerja.',
                'CPMK-2' => 'Mahasiswa mampu mengelola jadwal dinas, kehadiran, dan dokumen kompetensi pegawai.',
            ],
            'ADK-207' => [
                'CPMK-1' => 'Mahasiswa mampu membuat tagihan layanan sesuai tarif dan mencatat penerimaan kas.',
                'CPMK-2' => 'Mahasiswa mampu menghitung biaya satuan layanan dan menyusun laporan keuangan sederhana.',
            ],
            'ADK-208' => [
                'CPMK-1' => 'Mahasiswa mampu mencatat penerimaan, penyimpanan, dan distribusi barang dengan prinsip FEFO/FIFO.',
                'CPMK-2' => 'Mahasiswa mampu melakukan stok opname dan menganalisis kebutuhan persediaan.',
            ],
            'ADK-209' => [
                'CPMK-1' => 'Mahasiswa mampu menyusun profil wilayah kerja dan pelayanan dasar Puskesmas.',
                'CPMK-2' => 'Mahasiswa mampu mencatat kegiatan program dan menghitung cakupan sasaran.',
            ],
            'ADK-210' => [
                'CPMK-1' => 'Mahasiswa mampu menyusun rencana kegiatan program kesehatan berdasarkan masalah prioritas.',
                'CPMK-2' => 'Mahasiswa mampu mengevaluasi capaian program dengan indikator yang tepat.',
            ],
            'ADK-211' => [
                'CPMK-1' => 'Mahasiswa mampu mengolah dan menyajikan data kesehatan dalam tabel dan grafik.',
                'CPMK-2' => 'Mahasiswa mampu menghitung dan menafsirkan ukuran frekuensi dan indikator kesehatan.',
            ],
            'ADK-212' => [
                'CPMK-1' => 'Mahasiswa mampu menjelaskan kebijakan kesehatan yang berkaitan dengan pelayanan dan program.',
                'CPMK-2' => 'Mahasiswa mampu menganalisis dampak kebijakan terhadap pengelolaan fasilitas kesehatan.',
            ],
        ];

        foreach ($cpmks as $courseCode => $items) {
            $course = Course::query()->where('code', $courseCode)->firstOrFail();

            foreach ($items as $code => $description) {
                Cpmk::query()->updateOrCreate(['course_id' => $course->id, 'code' => $code], ['description' => $description]);
            }
        }
    }
}
