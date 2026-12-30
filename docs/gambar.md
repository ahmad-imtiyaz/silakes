# Daftar gambar yang bisa diganti

Gambar dipanggil lewat **slot**, bukan nama file langsung:

```blade
<x-ui.image name="login" alt="..." />   {{-- atau site_image('login') --}}
```

`site_image()` mencari gambar dengan urutan berikut:

1. **Unggahan Kepala Lab** di tabel `site_images` (lewat **/admin/tampilan**). Berkasnya disimpan di disk privat
   `storage/app/private/site-images/` dan disajikan lewat `/gambar/{file}`.
2. **Gambar bawaan raster** `public/images/{slot}.jpg`: ilustrasi bergaya flat ungu yang dibuat tim proyek
   (dibangkitkan dengan AI dari rancangan tim, tanpa logo dan tanpa orang nyata).
3. **Ilustrasi SVG cadangan** `public/images/{slot}.svg`, buatan sendiri dengan palet AGENT.md §8.1.

Jadi ada dua cara mengganti gambar tanpa mengubah kode:

1. **Unggah lewat /admin/tampilan** (cara yang disarankan). Format JPG, PNG, atau WebP, maks. 5 MB. Gambar diperkecil
   otomatis ke lebar 1600px dan EXIF dibuang. Slot foto disimpan sebagai JPEG; slot ilustrasi berlatar transparan
   disimpan sebagai PNG. SVG tidak diterima (bisa memuat skrip). Tombol **Bawaan** mengembalikan gambar semula.
2. **Timpa file** di `public/images/` dengan nama yang sama (perlu akses ke kode/server).

## Halaman publik

| Slot | Dipakai di | Ukuran rekomendasi | Bawaan |
|---|---|---|---|
| `hero-foto` | Latar hero beranda publik, di bawah lapisan gradasi ungu | 1500×640, mendatar | JPG (foto kegiatan asli, sejak 30 Des 2026) |
| `hero-beranda` | Kartu di ajakan bawah beranda; juga pengganti diorama 3D di hero bila 3D tidak bisa dimuat (peramban tanpa WebGL atau mode hemat data) | 960×720 (4:3) | JPG + SVG cadangan |
| `unit-u01` … `unit-u06` | Kartu unit di beranda, /unit, dan halaman /unit/{kode} | 1200×750 (16:10) | JPG foto kegiatan + SVG cadangan |
| `tata-tertib` | Kepala halaman Tata Tertib | 960×600 (16:10) | JPG foto kegiatan + SVG cadangan |
| `logo-prodi` | Navbar & footer publik, halaman login | ±640×114, mendatar | PNG latar transparan. Logo Adminkes · Universitas Ivet (disetujui Prodi, 30 Des 2026); **tidak** dipakai di cetakan simulasi |
| `logo-fakultas` | Footer publik, halaman login | ±640×392 | PNG latar transparan. Logo Fakultas Ilmu Kesehatan; tidak dipakai di cetakan simulasi |

## Masuk, beranda peran, dan ruang simulasi

| Slot | Dipakai di | Ukuran rekomendasi | Catatan |
|---|---|---|---|
| `logo-silakes` | Navbar, sidebar, kop cetakan | 192×192 PNG transparan | Lambang SILAKES (bintang). Varian tetap di `public/images/`: `logo-silakes-terang.png` (latar gelap), `logo-silakes-panjang.png` & `logo-silakes-panjang-terang.png` (login & footer). Favicon: `public/favicon.ico`, `favicon-96.png`, `apple-touch-icon.png`. Sumber asli di folder lokal `logo-logo/` (tidak masuk repo). Belum bisa diganti lewat /admin/tampilan |
| `login-foto` | Latar panel kiri halaman login | 900×1200, tegak | Foto kegiatan, tertutup gradasi ungu |
| `login` | Panel kiri halaman login bila `login-foto` tidak ada | 480×400 | Latar transparan (tampil di atas gradasi ungu) |
| `sambutan-mahasiswa` | Banner beranda mahasiswa | 240×160 | Latar transparan |
| `sambutan-dosen` | Banner beranda dosen | 240×160 | idem |
| `sambutan-laboran` | Banner beranda laboran | 240×160 | idem |
| `sambutan-kepala_lab` | Banner beranda kepala lab | 240×160 | idem |
| `fasilitas-rs` | Beranda ruang simulasi | 228×128 | Gedung rumah sakit fiktif, latar transparan |
| `fasilitas-puskesmas` | Beranda ruang simulasi Puskesmas | 228×128 | Gedung Puskesmas fiktif, latar transparan |
| `logo-rs-simulasi` | Sidebar ruang simulasi | 44×44 (persegi) | Logo RS fiktif "RSU Sehat Bersama" |
| `logo-puskesmas-simulasi` | Sidebar ruang simulasi Puskesmas | 44×44 (persegi) | Logo Puskesmas fiktif "Puskesmas Sukamaju" |

## Keadaan kosong dan lainnya

| Slot | Dipakai di | Ukuran rekomendasi | Catatan |
|---|---|---|---|
| `kosong-data` | State kosong umum | 192×128 | Ilustrasi berkas kosong |
| `kosong-antrean` | State kosong antrean/kunjungan | 192×128 | Ilustrasi kursi tunggu |
| `kosong-nilai` | State kosong penilaian, nilai & templat rubrik | 192×128 | Ilustrasi papan nilai |
| `kosong-kelas` | State kosong kelas, anggota & kelompok | 192×128 | Ilustrasi papan kelas + kelompok mahasiswa |
| `kosong-jadwal` | State kosong jadwal, pemesanan, checklist, logbook | 192×128 | Ilustrasi kalender + jam |
| `kosong-alat` | State kosong inventaris, kerusakan, pemeliharaan; foto alat bawaan | 192×128 | Ilustrasi meja dengan komputer, printer, dan label QR |
| `kosong-skenario` | State kosong daftar skenario | 192×128 | Ilustrasi lembar skenario + tanda tambah |
| `skenario-wizard` | Panel samping wizard skenario | 280×160 | Ilustrasi dosen menyusun langkah praktik |
| `rme-terkunci` | Isi klinis RME terkunci untuk peran tanpa hak (U-02) | 192×128 | Ilustrasi map rekam medis bergembok |

Daftar slot yang bisa diunggah ada di `app/Support/SiteImageSlots.php`. Slot yang direncanakan untuk Tahap 2:
`fasilitas-puskesmas`, `logo-puskesmas-simulasi`, `avatar-default`.

**Aturan** (AGENT.md §8.4): jangan memakai gambar internet tanpa lisensi jelas, foto pasien/orang nyata tanpa izin,
logo BPJS/Kemenkes/SATUSEHAT, atau logo universitas sebelum disetujui Prodi. Setiap gambar wajib punya teks `alt`
berbahasa Indonesia; di /admin/tampilan teks ini wajib diisi saat mengunggah.

## Sumber foto kegiatan

Foto kegiatan asli (mahasiswa & dosen Prodi, kunjungan Puskesmas) berasal dari folder lokal `GAMBAR-ADMINKES/` (tidak masuk repo). Orang di foto sudah memberi izin dan logo sudah disetujui Prodi (keputusan user 30 Des 2026). Versi di repo sudah dipotong dan dikompres.

## Galeri kegiatan

Selain slot di atas, foto & video kegiatan dikelola Kepala Lab di **/admin/galeri** (menu *Galeri*): tambah foto (JPG/PNG/WebP maks. 8 MB, diperkecil ke 1400px + versi kecil 640px) atau video MP4 (maks. 20 MB, tanpa suara saat diputar di halaman, sampul opsional), pilih unit, urutan, bintang = tampil di beranda (maks. 2 video + 5 foto), sembunyikan, hapus. Galeri bawaan (43 butir dari `GAMBAR-ADMINKES/`) ada di `public/images/galeri/` dan `public/videos/galeri/`, diisi `GalleryItemSeeder` hanya saat galeri masih kosong. Tampil di beranda (*Kegiatan di lab*), halaman **/galeri**, dan *Kegiatan di unit ini* di halaman unit.

## REKA, maskot Adminkes

Gambar REKA ada di `public/images/reka/` (`reka.webp` utuh, `reka-kecil.webp`, `reka-wajah.webp` untuk tombol pemandu & state kosong, `reka-jargon-sampul.jpg`) dan video jargon di `public/videos/reka-jargon.mp4`. Sumber asli di folder lokal `maskot/` (tidak masuk repo). REKA tampil di beranda (bagian *Kenalan dengan REKA*), pemandu mengambang di halaman publik, halaman login, halaman kesalahan (403/404/419/500), banner sambutan tiap peran (tips harian di `App\Support\RekaTips`; bila Kepala Lab mengunggah gambar `sambutan-{peran}`, gambar itu menggantikan REKA), dan state kosong. Tidak dipasang di layar simulasi praktik maupun cetakan. Untuk mengganti REKA, timpa berkas dengan nama yang sama.
