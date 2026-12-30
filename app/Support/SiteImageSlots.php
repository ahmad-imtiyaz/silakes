<?php

namespace App\Support;

/**
 * Daftar slot gambar yang bisa diganti Kepala Lab lewat /admin/tampilan (AGENT.md §8.4, docs/gambar.md).
 * `default` = ada berkas bawaan di public/images ({slot}.jpg atau {slot}.svg).
 * `photo` = unggahan disimpan sebagai JPEG; bila false disimpan PNG agar latar transparan tetap.
 */
final class SiteImageSlots
{
    /**
     * @var array<string, array{group: string, label: string, used: string, size: string, default: bool, photo: bool}>
     */
    public const ALL = [
        'hero-foto' => ['group' => 'Halaman publik', 'label' => 'Foto latar beranda', 'used' => 'Latar hero beranda publik (foto kegiatan), tertutup lapisan gradasi ungu di sisi kiri agar teks tetap terbaca', 'size' => '1500×640, mendatar', 'default' => true, 'photo' => true],
        'hero-beranda' => ['group' => 'Halaman publik', 'label' => 'Ilustrasi beranda', 'used' => 'Kartu di ajakan bawah beranda, dan pengganti diorama 3D hero bila 3D tidak bisa dimuat', 'size' => '960×720 (4:3)', 'default' => true, 'photo' => false],
        'unit-u01' => ['group' => 'Halaman publik', 'label' => 'Unit U-01 Administrasi Pelayanan', 'used' => 'Kartu unit di beranda dan halaman unit', 'size' => '1200×750 (16:10)', 'default' => true, 'photo' => true],
        'unit-u02' => ['group' => 'Halaman publik', 'label' => 'Unit U-02 Rekam Medis', 'used' => 'Kartu unit di beranda dan halaman unit', 'size' => '1200×750 (16:10)', 'default' => true, 'photo' => true],
        'unit-u03' => ['group' => 'Halaman publik', 'label' => 'Unit U-03 Sistem Informasi', 'used' => 'Kartu unit di beranda dan halaman unit', 'size' => '1200×750 (16:10)', 'default' => true, 'photo' => true],
        'unit-u04' => ['group' => 'Halaman publik', 'label' => 'Unit U-04 Mutu & Keselamatan Pasien', 'used' => 'Kartu unit di beranda dan halaman unit', 'size' => '1200×750 (16:10)', 'default' => true, 'photo' => true],
        'unit-u05' => ['group' => 'Halaman publik', 'label' => 'Unit U-05 SDM, Keuangan & Logistik', 'used' => 'Kartu unit di beranda dan halaman unit', 'size' => '1200×750 (16:10)', 'default' => true, 'photo' => true],
        'unit-u06' => ['group' => 'Halaman publik', 'label' => 'Unit U-06 Puskesmas & Program', 'used' => 'Kartu unit di beranda dan halaman unit', 'size' => '1200×750 (16:10)', 'default' => true, 'photo' => true],
        'tata-tertib' => ['group' => 'Halaman publik', 'label' => 'Foto tata tertib', 'used' => 'Kepala halaman Tata Tertib', 'size' => '960×600 (16:10)', 'default' => true, 'photo' => true],
        'login-foto' => ['group' => 'Masuk & beranda peran', 'label' => 'Foto halaman masuk', 'used' => 'Latar panel kiri halaman login, tertutup gradasi ungu di bagian bawah', 'size' => '900×1200, tegak', 'default' => true, 'photo' => true],
        'login' => ['group' => 'Masuk & beranda peran', 'label' => 'Ilustrasi halaman masuk (cadangan)', 'used' => 'Panel kiri halaman login bila foto halaman masuk tidak ada', 'size' => '480×400, latar transparan', 'default' => true, 'photo' => false],
        'logo-prodi' => ['group' => 'Logo', 'label' => 'Logo Prodi Administrasi Kesehatan', 'used' => 'Navbar & footer halaman publik, halaman login (tidak dipakai di cetakan simulasi)', 'size' => 'mendatar ±640×114, latar transparan', 'default' => true, 'photo' => false],
        'logo-fakultas' => ['group' => 'Logo', 'label' => 'Logo Fakultas Ilmu Kesehatan', 'used' => 'Footer halaman publik dan halaman login (tidak dipakai di cetakan simulasi)', 'size' => '±640×392, latar transparan', 'default' => true, 'photo' => false],
        'sambutan-kepala_lab' => ['group' => 'Masuk & beranda peran', 'label' => 'Sambutan Kepala Lab', 'used' => 'Banner beranda Kepala Lab', 'size' => '240×160, latar transparan', 'default' => true, 'photo' => false],
        'sambutan-dosen' => ['group' => 'Masuk & beranda peran', 'label' => 'Sambutan dosen', 'used' => 'Banner beranda dosen', 'size' => '240×160, latar transparan', 'default' => true, 'photo' => false],
        'sambutan-mahasiswa' => ['group' => 'Masuk & beranda peran', 'label' => 'Sambutan mahasiswa', 'used' => 'Banner beranda mahasiswa', 'size' => '240×160, latar transparan', 'default' => true, 'photo' => false],
        'sambutan-laboran' => ['group' => 'Masuk & beranda peran', 'label' => 'Sambutan laboran', 'used' => 'Banner beranda laboran', 'size' => '240×160, latar transparan', 'default' => true, 'photo' => false],
        'fasilitas-rs' => ['group' => 'Ruang simulasi', 'label' => 'Gedung rumah sakit fiktif', 'used' => 'Beranda ruang simulasi', 'size' => '228×128, latar transparan', 'default' => true, 'photo' => false],
        'logo-rs-simulasi' => ['group' => 'Ruang simulasi', 'label' => 'Logo RS fiktif', 'used' => 'Menu samping ruang simulasi', 'size' => '44×44, persegi', 'default' => true, 'photo' => false],
        'fasilitas-puskesmas' => ['group' => 'Ruang simulasi', 'label' => 'Gedung Puskesmas fiktif', 'used' => 'Beranda ruang simulasi Puskesmas', 'size' => '228×128, latar transparan', 'default' => true, 'photo' => false],
        'logo-puskesmas-simulasi' => ['group' => 'Ruang simulasi', 'label' => 'Logo Puskesmas fiktif', 'used' => 'Menu samping ruang simulasi Puskesmas', 'size' => '44×44, persegi', 'default' => true, 'photo' => false],
        'skenario-wizard' => ['group' => 'Lainnya', 'label' => 'Wizard skenario', 'used' => 'Panel samping wizard skenario dosen', 'size' => '280×160', 'default' => true, 'photo' => false],
        'rme-terkunci' => ['group' => 'Lainnya', 'label' => 'RME terkunci', 'used' => 'Isi klinis RME untuk peran tanpa hak', 'size' => '192×128', 'default' => true, 'photo' => false],
        'kosong-data' => ['group' => 'Keadaan kosong', 'label' => 'Data kosong (umum)', 'used' => 'Daftar yang belum berisi data', 'size' => '192×128', 'default' => true, 'photo' => false],
        'kosong-antrean' => ['group' => 'Keadaan kosong', 'label' => 'Antrean kosong', 'used' => 'Antrean & kunjungan kosong', 'size' => '192×128', 'default' => true, 'photo' => false],
        'kosong-nilai' => ['group' => 'Keadaan kosong', 'label' => 'Nilai kosong', 'used' => 'Penilaian, nilai, templat rubrik', 'size' => '192×128', 'default' => true, 'photo' => false],
        'kosong-kelas' => ['group' => 'Keadaan kosong', 'label' => 'Kelas kosong', 'used' => 'Kelas, anggota, kelompok', 'size' => '192×128', 'default' => true, 'photo' => false],
        'kosong-jadwal' => ['group' => 'Keadaan kosong', 'label' => 'Jadwal kosong', 'used' => 'Jadwal, pemesanan, checklist, logbook', 'size' => '192×128', 'default' => true, 'photo' => false],
        'kosong-alat' => ['group' => 'Keadaan kosong', 'label' => 'Alat kosong / foto alat bawaan', 'used' => 'Inventaris, kerusakan, pemeliharaan', 'size' => '192×128', 'default' => true, 'photo' => false],
        'kosong-skenario' => ['group' => 'Keadaan kosong', 'label' => 'Skenario kosong', 'used' => 'Daftar skenario dosen', 'size' => '192×128', 'default' => true, 'photo' => false],
        'error-403' => ['group' => 'Keadaan kosong', 'label' => 'Akses ditolak', 'used' => 'Halaman 403 dan 419', 'size' => '260×176', 'default' => true, 'photo' => false],
        'error-404' => ['group' => 'Keadaan kosong', 'label' => 'Halaman tidak ditemukan', 'used' => 'Halaman 404 dan 500', 'size' => '260×176', 'default' => true, 'photo' => false],
    ];

    public static function exists(string $slot): bool
    {
        return isset(self::ALL[$slot]);
    }
}
