<?php

namespace App\Support;

/**
 * Tips harian dari REKA, maskot Adminkes, di banner sambutan beranda tiap peran (Langkah 26).
 * Gaya santai & ramah (keputusan user 30 Des 2026). Tips berganti tiap hari, tetap sama sepanjang hari.
 */
final class RekaTips
{
    /** @var array<string, list<string>> */
    public const TIPS = [
        'mahasiswa' => [
            'Jangan lupa presensi dengan kode dari dosen begitu sesi dimulai, ya!',
            'Di ruang simulasi, cek dulu peranmu di "Bertugas sebagai" sebelum mulai bekerja.',
            'Semua pasien di aplikasi praktik itu fiktif. Tetap jangan masukkan data orang sungguhan, ya.',
            'Sudah selesai praktik? Kumpulkan hasil kerja dan tulis refleksi singkatmu.',
            'Umpan balik otomatis muncul setelah sesi ditutup. Cek di halaman Nilai, ya.',
        ],
        'dosen' => [
            'Pakai Pantau Sesi untuk melihat kelompok yang perlu dibantu saat praktik berjalan.',
            'Sebelum ruang praktik direset, SILAKES menyimpan arsipnya dulu. Aman!',
            'Kunci jawaban di lembar penilaian sudah disaring sesuai unit dan peran skenario.',
            'Tab Nilai & CPMK di halaman kelas merangkum capaian per CPMK, bisa dicetak atau diunduh.',
            'Bagi kelompok cukup dengan menempel daftar NIM di halaman kelas.',
        ],
        'laboran' => [
            'Isi checklist kesiapan sebelum sesi dan checklist penutupan setelahnya, ya.',
            'Logbook terisi otomatis saat sesi ditutup. Tinggal diparaf!',
            'Ada alat rusak? Catat di menu Kerusakan supaya perbaikannya terpantau.',
            'Booking ruang yang bentrok atau melebihi kapasitas otomatis ditolak, jadi jadwal tetap rapi.',
        ],
        'kepala_lab' => [
            'Buat cadangan dan uji pemulihannya secara berkala di menu Cadangan & Pemulihan.',
            'Foto dan video kegiatan bisa ditambah di menu Galeri. Beri bintang supaya tampil di beranda.',
            'Laporan semester untuk Prodi ada di menu Laporan, tab Laporan semester.',
            'Gambar halaman publik bisa diganti lewat menu Tampilan tanpa mengubah kode.',
        ],
    ];

    public static function forToday(string $role): ?string
    {
        $tips = self::TIPS[$role] ?? [];

        return $tips === [] ? null : $tips[now()->dayOfYear % count($tips)];
    }
}
