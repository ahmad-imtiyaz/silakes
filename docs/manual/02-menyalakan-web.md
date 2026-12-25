# Bab 2 · Menyalakan web di komputer

[← Bab 1](01-pengenalan.md) · [Daftar isi](README.md) · [Bab 3 →](03-masuk-dan-akun.md)

Bab ini untuk yang menjalankan SILAKES di laptop sendiri (pengembang atau admin teknis). Kalau web
sudah dipasang di server lab, langsung lompat ke [Bab 3](03-masuk-dan-akun.md).

## 2.1 Yang perlu dipasang (sekali saja)

| Program | Untuk apa | Catatan |
|---|---|---|
| **PHP 8.3+** | Menjalankan Laravel | Di laptop pengembang: PHP 8.5 |
| **Composer** | Memasang paket PHP | |
| **Node.js** | Membangun tampilan (CSS/JS) | Versi 24 |
| **XAMPP** (MariaDB/MySQL) | Database | Cukup nyalakan modul **MySQL** di XAMPP Control Panel |
| **Git** | Mengambil dan mengirim kode ke GitHub | |

## 2.2 Pemasangan pertama

Buka terminal di folder proyek (`D:\LARAVEL\adminkes`), lalu jalankan:

```bash
composer install            # pasang paket PHP
npm install                 # pasang paket tampilan
cp .env.example .env        # buat file pengaturan
php artisan key:generate    # buat kunci aplikasi
```

Buat database bernama **`silakes`** (collation `utf8mb4_unicode_ci`) lewat phpMyAdmin
(`http://localhost/phpmyadmin`). Periksa bagian database di file `.env`:

```env
DB_CONNECTION=mariadb
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=silakes
DB_USERNAME=root
DB_PASSWORD=
```

Lalu isi database:

```bash
php artisan migrate --seed  # buat semua tabel + data dasar + data demo
```

## 2.3 Menyalakan web setiap kali mau dipakai

1. Buka **XAMPP Control Panel** → klik **Start** pada **MySQL**.
2. Di terminal folder proyek, jalankan salah satu:

   ```bash
   composer run dev           # server + tampilan otomatis diperbarui (paling praktis)
   ```

   atau, kalau hanya butuh server (tampilan sudah dibangun dengan `npm run build`):

   ```bash
   php artisan serve --port=8000
   ```

3. Buka browser ke **http://localhost:8000**. Beranda publik akan muncul; klik **Masuk** di kanan atas untuk login.

Untuk mematikan, tekan `Ctrl + C` di terminal.

## 2.4 Akun demo

Data demo hanya dibuat di komputer lokal (`APP_ENV=local`). **Kata sandi semua akun: `password`.**
Login bisa memakai email, NIM, atau NIDN.

| Peran | Login | Keterangan |
|---|---|---|
| Kepala Lab (juga Dosen) | `kepala.lab@silakes.test` | Mengelola pengguna |
| Dosen 1 | `dosen1@silakes.test` atau NIDN `9900000001` | Pengampu **Kelas 4A**, sesi sedang **berjalan** |
| Dosen 2 | `dosen2@silakes.test` atau NIDN `9900000002` | Pengampu **Kelas 4B**, sesi masih **direncanakan** |
| Dosen 3 | `dosen3@silakes.test` atau NIDN `9900000003` | Pengampu **Kelas 4B** untuk MK Sistem Informasi Kesehatan (sesi U-03, paket Data Sebulan) |
| Laboran | `laboran@silakes.test` | |
| Mahasiswa | NIM `9926010001` s.d. `9926010040` | `…001–020` kelas 4A, `…021–040` kelas 4B |

Contoh yang dipakai di manual ini: mahasiswa **Laksana Tamba** (NIM `9926010009`, Kelas 4A,
Kelompok 2). Untuk U-03 dipakai **Nadine Mulyani** (NIM `9926010021`, Kelas 4B, Kelompok 1).

## 2.5 Mengembalikan data demo ke awal

| Kebutuhan | Cara |
|---|---|
| Satu ruang simulasi berantakan | Dosen klik **Reset** di halaman sesi ([Bab 5.11](05-dosen.md#511-arsipkan-lalu-reset-ruang-simulasi)). Paling aman, hasil kerja diarsipkan dulu |
| Ada data demo baru (mis. skenario U-03) tapi tidak mau menghapus data lama | `php artisan migrate`, lalu `php artisan db:seed --class=SimDatasetSeeder` dan `php artisan db:seed --class=DemoSeeder`. Aman diulang: akun, kata sandi yang sudah diganti, dan sesi yang berjalan tidak diubah |
| Semua data demo mau diulang dari nol | `php artisan migrate:fresh --seed` (⚠️ **menghapus seluruh isi database lokal**) |
| Mencoba alur U-01 lewat terminal saja | `php artisan sim:walkthrough` (tambahkan `--reset` untuk mengulang) |

## 2.6 Pemeriksaan kode (untuk pengembang)

```bash
composer test   # Pint (kerapian kode) + PHPStan (pemeriksaan tipe) + Pest (307 test otomatis)
```

Setiap kali kode dikirim ke GitHub, pemeriksaan yang sama berjalan otomatis (GitHub Actions).
Tanda ✅ hijau di GitHub berarti semua test lolos.

## 2.7 Kalau gagal menyala

| Gejala | Penyebab & solusi |
|---|---|
| `SQLSTATE[HY000] [2002] … refused` | MySQL di XAMPP belum dinyalakan. Klik **Start** pada MySQL |
| `Unknown database 'silakes'` | Database belum dibuat. Buat lewat phpMyAdmin |
| Halaman tampil polos tanpa warna | Tampilan belum dibangun. Jalankan `npm run build` atau pakai `composer run dev` |
| `Vite manifest not found` | Sama seperti di atas: `npm run build` |
| Port 8000 sudah dipakai | Jalankan `php artisan serve --port=8001` lalu buka `http://localhost:8001` |
| Login demo gagal terus | Data demo belum ada. Pastikan `.env` berisi `APP_ENV=local`, lalu `php artisan db:seed` |

[← Bab 1](01-pengenalan.md) · [Daftar isi](README.md) · [Bab 3 →](03-masuk-dan-akun.md)
