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

        // Contoh CPMK untuk mata kuliah Tahap 1 (U-01, U-02). Ganti dengan CPMK resmi dari RPS.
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
