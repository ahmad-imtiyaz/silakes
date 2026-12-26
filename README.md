# SILAKES — Sistem Informasi Laboratorium Administrasi Kesehatan

Web pembelajaran dan pengelolaan **laboratorium simulasi** Prodi S1 Administrasi Kesehatan.
Berisi mini-SIMRS untuk praktik mahasiswa (data fiktif), pengelolaan praktikum, dan pengelolaan lab.

> **Semua data simulasi fiktif.** Lab ini bukan klinik; tidak ada pelayanan atau keputusan klinis nyata.

- **Memasang di hosting:** [`docs/hosting.md`](docs/hosting.md)
- **Modul Cara Pakai Tahap 1 (Word + PDF):** [`docs/modul/`](docs/modul/)
- **Manual book (cara memakai web):** [`docs/manual/`](docs/manual/README.md)
- Panduan kerja dan aturan proyek: [`AGENT.md`](AGENT.md)
- Rancangan database (ERD): [`docs/erd/`](docs/erd/README.md)
- Rancangan tampilan: [`docs/Rancangan-Desain-SILAKES.pdf`](docs/Rancangan-Desain-SILAKES.pdf)

## Teknologi

Laravel 13 · Livewire 4 · Tailwind CSS 4 · MariaDB/MySQL · Pest

## Menjalankan di komputer sendiri

Butuh PHP 8.4+, Composer, Node.js, dan MariaDB/MySQL (mis. XAMPP). Untuk server/hosting, ikuti [`docs/hosting.md`](docs/hosting.md).

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
```

Buat database `silakes` (utf8mb4) di MariaDB/MySQL, lalu:

```bash
php artisan migrate --seed   # buat tabel + data dasar + data demo (APP_ENV=local)
composer run dev             # jalankan server + Vite
```

Buka http://localhost:8000.

Setiap mengubah CSS/JS, jalankan `npm run build` lalu commit folder `public/build` (hosting tidak menjalankan Node.js).

## Akun demo

Di komputer lokal, kata sandi semua akun: `password`. Di hosting, kata sandinya diatur lewat `DEMO_PASSWORD` di `.env` (tidak ditulis di repo). Login bisa memakai **email, NIM, atau NIDN**.

| Peran | Login |
|---|---|
| Kepala Lab (juga Dosen) | `kepala.lab@silakes.test` |
| Dosen | `dosen1@silakes.test` atau NIDN `9900000001` (s.d. 3) |
| Laboran | `laboran@silakes.test` |
| Mahasiswa | NIM `9926010001` s.d. `9926010040` |

## Mencoba alur praktikum (U-01)

1. Masuk sebagai **dosen1** → *Sesi Praktikum* → buka sesi kelas 4A → **Siapkan sesi** → **Buka sesi**. Catat kode presensi.
2. Di jendela lain (mis. mode penyamaran), masuk sebagai mahasiswa kelas 4A (NIM `9926010001`–`9926010020`) → *Praktikum* → isi kode presensi → **Masuk ruang simulasi**.
3. Di ruang simulasi, ganti peran lewat pemilih **Bertugas sebagai** (peran bisa ditambah dosen lewat ikon pensil di halaman sesi):
   - Petugas Loket: *Pendaftaran* (cari `SIM-000007`) → *Antrean & Poli* → Panggil → Layani
   - Petugas Pelayanan: catat layanan, minta pemeriksaan lab
   - Petugas Penunjang: *Penunjang* → Proses → Kirim hasil
   - Petugas Admisi/Bangsal: dari detail kunjungan klik **Rawat inap** → pilih tempat tidur → Pindah → Pulang
4. Dosen bisa **Pantau** (mode baca) atau **Reset** ruang simulasi (hasil kerja diarsipkan dulu).

Versi terminal tanpa tampilan: `php artisan sim:walkthrough` (`--reset` untuk mengulang).

## Mencoba alur rekam medis (U-02)

Paket data membawa 4 kunjungan riwayat, jadi U-02 bisa dilatih tanpa mengerjakan U-01 dulu. Beri mahasiswa peran **Petugas Rekam Medis**, **Petugas Pengodean**, dan **Petugas Pelayanan** lewat ikon pensil di halaman sesi.

- *Daftar RME* → buka RME `SIM-000013` sebagai Petugas Pelayanan → lengkapi formulir → **Simpan draf**
- Petugas Rekam Medis: **Cek kelengkapan** → centang butir yang ada → **Verifikasi**. Coba juga `SIM-000003`: belum disahkan, jadi harus dikembalikan dengan catatan
- Petugas Pengodean: tambah kode diagnosis/tindakan latihan; Petugas Rekam Medis menerima kodenya lalu **Finalisasi**
- RME final (`SIM-000004`): koreksi lewat **Tambah adendum** (alasan wajib, versi lama tersimpan)
- *Indeks & Berkas*: pinjamkan berkas ke poli (tracer) lalu catat kembali; *Kerahasiaan*: log akses (Petugas Loket yang membuka RME tercatat *Ditolak*) dan permintaan salinan

## Pemeriksaan kode

```bash
composer test   # Pint (format) + PHPStan (tipe) + Pest (test)
```
