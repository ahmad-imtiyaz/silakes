# Daftar gambar yang bisa diganti

Semua gambar bawaan adalah **SVG buatan sendiri** (gaya flat, palet ungu AGENT.md §8.1) di `public/images/`.
Gambar dipanggil lewat slot, bukan nama file langsung:

```blade
<x-ui.image name="login" alt="..." />   {{-- atau site_image('login') --}}
```

`site_image()` mencari unggahan di tabel `site_images` lebih dulu. Bila tidak ada, ia memakai `public/images/{slot}.svg`.
Jadi ada dua cara mengganti gambar tanpa mengubah kode:

1. **Timpa file** di `public/images/` dengan nama yang sama (boleh SVG; untuk PNG/JPG tunggu halaman /admin/tampilan).
2. **Unggah lewat /admin/tampilan** (Langkah 12, belum dibuat).

| Slot | Dipakai di | Ukuran rekomendasi | Catatan |
|---|---|---|---|
| `logo-silakes` | Sidebar, login, favicon | 64×64 (persegi) | Ikon aplikasi, latar transparan |
| `login` | Panel kiri halaman login | 480×400 | Ilustrasi suasana kerja administrasi kesehatan |
| `sambutan-mahasiswa` | Banner beranda mahasiswa | 240×160 | Latar transparan (tampil di atas gradien ungu) |
| `sambutan-dosen` | Banner beranda dosen | 240×160 | idem |
| `sambutan-laboran` | Banner beranda laboran | 240×160 | idem |
| `sambutan-kepala_lab` | Banner beranda kepala lab | 240×160 | idem |
| `fasilitas-rs` | Beranda ruang simulasi | 228×128 | Gedung rumah sakit fiktif, latar transparan |
| `logo-rs-simulasi` | Sidebar ruang simulasi | 44×44 (persegi) | Logo RS fiktif "RSU Sehat Bersama" |
| `kosong-data` | State kosong umum | 192×128 | Ilustrasi berkas kosong |
| `kosong-antrean` | State kosong antrean/kunjungan | 192×128 | Ilustrasi kursi tunggu |
| `kosong-nilai` | State kosong penilaian, nilai & templat rubrik | 192×128 | Ilustrasi papan nilai |
| `kosong-kelas` | State kosong kelas, anggota & kelompok | 192×128 | Ilustrasi papan kelas + kelompok mahasiswa |
| `kosong-jadwal` | State kosong jadwal & pemesanan ruang | 192×128 | Ilustrasi kalender + jam |
| `kosong-alat` | State kosong inventaris, kerusakan, pemeliharaan; foto alat bawaan | 192×128 | Ilustrasi meja dengan komputer, printer, dan label QR |
| `kosong-skenario` | State kosong daftar skenario | 192×128 | Ilustrasi lembar skenario + tanda tambah |
| `skenario-wizard` | Panel samping wizard skenario | 280×160 | Ilustrasi dosen menyusun langkah praktik |
| `rme-terkunci` | Isi klinis RME terkunci untuk peran tanpa hak (U-02) | 192×128 | Ilustrasi map rekam medis bergembok |
| `error-403` | Halaman akses ditolak (403, 419) | 260×176 | |
| `error-404` | Halaman tidak ditemukan (404, 500) | 260×176 | |

Slot yang direncanakan (belum ada filenya; halaman terkait belum dibuat): `hero-beranda`, `unit-u01` … `unit-u06`,
`fasilitas-puskesmas`, `logo-puskesmas-simulasi`, `avatar-default`.

**Aturan** (AGENT.md §8.4): jangan memakai gambar internet tanpa lisensi jelas, foto pasien/orang nyata tanpa izin,
logo BPJS/Kemenkes/SATUSEHAT, atau logo universitas sebelum disetujui Prodi. Setiap gambar wajib punya teks `alt` berbahasa Indonesia.
