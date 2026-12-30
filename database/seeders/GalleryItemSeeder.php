<?php

namespace Database\Seeders;

use App\Enums\GalleryKind;
use App\Models\GalleryItem;
use App\Models\Unit;
use Illuminate\Database\Seeder;

/**
 * Galeri kegiatan bawaan (Langkah 25b): foto & video kegiatan asli Prodi dari folder GAMBAR-ADMINKES (sudah berizin,
 * keputusan user 30 Des 2026), dipotong & dikompres ke public/images/galeri dan public/videos/galeri.
 * Hanya diisi bila galeri masih kosong, agar perubahan Kepala Lab (sembunyikan, ubah judul, hapus) tidak tertimpa
 * saat `silakes:install` dijalankan ulang.
 */
class GalleryItemSeeder extends Seeder
{
    /**
     * [jenis, nama berkas, judul, kode unit (null = kegiatan umum), tampil di beranda]
     *
     * @var list<array{0: string, 1: string, 2: string, 3: ?string, 4: bool}>
     */
    public const ITEMS = [
        ['video', 'rekam-medis-mengetik', 'Mengisi rekam medis elektronik latihan di komputer lab', 'U-02', true],
        ['video', 'sistem-informasi-komputer', 'Praktik aplikasi sistem informasi kesehatan di komputer lab', 'U-03', true],
        ['photo', 'pendaftaran-meja-loket', 'Simulasi meja pendaftaran pasien', 'U-01', true],
        ['photo', 'administrasi-pelayanan', 'Petugas administrasi pelayanan melayani pasien simulasi', 'U-01', false],
        ['photo', 'pendaftaran-laptop', 'Latihan pendaftaran pasien dengan laptop', 'U-01', false],
        ['photo', 'arahan-praktik-pelayanan', 'Arahan sebelum praktik pelayanan', 'U-01', false],
        ['photo', 'tes-praktik-wawancara', 'Tes praktik: wawancara di meja pendaftaran', 'U-01', false],
        ['photo', 'tes-praktik-loket', 'Tes praktik: pelayanan di meja loket', 'U-01', false],
        ['photo', 'tes-praktik-pelayanan', 'Tes praktik pelayanan pasien', 'U-01', false],
        ['photo', 'ruang-praktik-rawat-jalan', 'Ruang praktik pelayanan rawat jalan', 'U-01', false],
        ['photo', 'ruang-pemeriksaan-simulasi', 'Ruang pemeriksaan simulasi', 'U-01', false],
        ['photo', 'peran-petugas-pelayanan', 'Bermain peran petugas pelayanan', 'U-01', false],
        ['photo', 'rekam-medis-elektronik', 'Mengisi rekam medis elektronik latihan', 'U-02', true],
        ['photo', 'komputer-rekam-medis', 'Komputer di area praktik rekam medis', 'U-02', false],
        ['photo', 'pencatatan-ruang-praktik', 'Pencatatan data di ruang praktik', 'U-02', false],
        ['photo', 'mencatat-data-pasien', 'Mencatat data pasien simulasi', 'U-02', false],
        ['photo', 'mengolah-data-bersama-dosen', 'Mengolah data praktik bersama dosen', 'U-03', true],
        ['photo', 'diskusi-rekap-data', 'Diskusi hasil rekap data', 'U-03', false],
        ['photo', 'kerja-kelompok-laptop', 'Kerja kelompok dengan laptop', 'U-03', false],
        ['photo', 'menyusun-laporan', 'Menyusun laporan dari data praktik', 'U-03', false],
        ['photo', 'analisis-data', 'Analisis data di ruang rapat', 'U-03', false],
        ['photo', 'pengelolaan-barang', 'Praktik pengelolaan barang dan obat simulasi', 'U-05', true],
        ['photo', 'kunjungan-puskesmas-kagok', 'Kunjungan lapangan Puskesmas Kagok', 'U-06', true],
        ['photo', 'kunjungan-puskesmas-genuk', 'Kunjungan lapangan Puskesmas Genuk', 'U-06', false],
        ['photo', 'kunjungan-puskesmas-bulu-lor', 'Kunjungan lapangan Puskesmas Bulu Lor', 'U-06', false],
        ['photo', 'kunjungan-puskesmas-ngesrep', 'Kunjungan lapangan Puskesmas Ngesrep', 'U-06', false],
        ['photo', 'kunjungan-puskesmas-sekaran', 'Kunjungan lapangan Puskesmas Sekaran', 'U-06', false],
        ['photo', 'kunjungan-puskesmas-gunungpati', 'Kunjungan lapangan Puskesmas Gunungpati', 'U-06', false],
        ['photo', 'program-kesehatan-masyarakat', 'Kegiatan program kesehatan bersama masyarakat', 'U-06', true],
        ['photo', 'pemeriksaan-kesehatan-masyarakat', 'Pemeriksaan kesehatan dalam kegiatan masyarakat', 'U-06', false],
        ['photo', 'layanan-kesehatan-masyarakat', 'Layanan kesehatan dalam kegiatan masyarakat', 'U-06', false],
        ['photo', 'pendaftaran-kegiatan-masyarakat', 'Pendaftaran peserta kegiatan kesehatan masyarakat', 'U-06', false],
        ['photo', 'kegiatan-program-kesehatan', 'Suasana kegiatan program kesehatan', 'U-06', false],
        ['photo', 'diskusi-kelompok', 'Diskusi kelompok mahasiswa', null, true],
        ['photo', 'tes-praktik-ruang-lab', 'Tes praktik di ruang lab', null, true],
        ['photo', 'diskusi-melingkar', 'Diskusi kelompok melingkar', null, false],
        ['photo', 'tes-praktik-tertulis', 'Tes praktik tertulis', null, false],
        ['photo', 'pendampingan-dosen', 'Pendampingan dosen di ruang praktik', null, false],
        ['photo', 'persiapan-praktik', 'Mahasiswa menyiapkan praktik dengan laptop', null, false],
        ['photo', 'belajar-bersama', 'Belajar bersama sebelum praktik', null, false],
        ['photo', 'praktikum-kelompok', 'Praktikum kelompok di ruang lab', null, false],
        ['photo', 'praktikum-kelompok-2', 'Praktikum kelompok di meja lab', null, false],
        ['photo', 'praktikum-meja-lab', 'Praktikum kelompok bersama laboran', null, false],
    ];

    public function run(): void
    {
        if (GalleryItem::query()->exists()) {
            return;
        }

        $units = Unit::query()->pluck('id', 'code');

        foreach (self::ITEMS as $position => [$kind, $slug, $title, $unit, $featured]) {
            $video = $kind === GalleryKind::Video->value;

            GalleryItem::query()->create([
                'kind' => $kind,
                'source' => GalleryItem::BUNDLED,
                'path' => $video ? "videos/galeri/{$slug}.mp4" : "images/galeri/{$slug}.jpg",
                'thumb_path' => $video ? null : "images/galeri/{$slug}-kecil.jpg",
                'poster_path' => $video ? "images/galeri/{$slug}-sampul.jpg" : null,
                'title' => $title,
                'unit_id' => $unit !== null ? $units[$unit] ?? null : null,
                'position' => ($position + 1) * 10,
                'is_featured' => $featured,
                'is_published' => true,
            ]);
        }
    }
}
