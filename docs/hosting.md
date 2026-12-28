# Panduan Memasang SILAKES di Hosting

Panduan ini untuk memasang SILAKES di hosting supaya bisa dibuka dan diperiksa dosen dari mana saja.
Ikuti dari atas ke bawah. Semua perintah sudah diuji di komputer pengembang dalam mode produksi
(paket rilis → impor basis data → `silakes:install` → login dosen, mahasiswa, laboran).

> **Ringkasnya:** siapkan basis data dan PHP 8.4 → taruh kode di server → isi `.env` →
> jalankan `php artisan silakes:install` → arahkan domain ke folder `public` → buka web.

---

## 1. Syarat hosting

| Kebutuhan | Nilai | Keterangan |
|---|---|---|
| PHP | **8.4 atau lebih baru** | PHP 8.3 **tidak bisa** (beberapa paket butuh 8.4) |
| Ekstensi PHP | `gd`, `zip`, `pdo_mysql`, `mbstring`, `xml`, `xmlreader`, `dom`, `fileinfo`, `openssl`, `ctype`, `tokenizer` | Biasanya sudah aktif; `gd` dan `zip` kadang perlu dicentang manual |
| Basis data | MySQL 5.7+/8 atau MariaDB 10.4+ | Satu basis data kosong + satu user |
| Ruang disk | ± 300 MB | Kode + vendor ± 100 MB, sisanya untuk unggahan |
| SSL (https) | Disarankan | Biasanya gratis (AutoSSL / Let's Encrypt) |
| Terminal/SSH | Disarankan | Tanpa terminal tetap bisa (lihat **Cara B**) |

Tidak perlu Node.js (aset tampilan sudah ikut di repo, folder `public/build`), tidak perlu Redis,
tidak perlu queue worker. Cron hanya dipakai untuk **cadangan otomatis harian** (bagian 8, boleh
dilewati), dan ekstensi `pdo_sqlite` dipakai untuk **uji pemulihan cadangan** (biasanya sudah aktif).

## 2. Pilih cara memasang

| | **Cara A: Git + terminal** (disarankan) | **Cara B: unggah zip** |
|---|---|---|
| Cocok untuk | Hosting yang punya menu **Terminal** atau akses SSH | Hosting tanpa terminal |
| Kode diambil dari | GitHub (`git clone`) | File zip buatan `scripts/release.ps1` |
| Basis data diisi oleh | `php artisan silakes:install` | Impor file `.sql` lewat phpMyAdmin |
| Memperbarui nanti | `git pull` + satu perintah | Unggah zip baru; bila ada perubahan basis data perlu impor ulang |

---

## 3. Persiapan di panel hosting (untuk kedua cara)

1. **Buat basis data.** Di cPanel buka **MySQL® Databases**:
   - buat basis data baru (mis. `akun_silakes`);
   - buat user baru dengan kata sandi yang kuat;
   - tambahkan user itu ke basis data dengan hak **ALL PRIVILEGES**.

   Catat nama basis data, nama user, dan kata sandinya.
2. **Pilih PHP 8.4.** Buka **Select PHP Version** atau **MultiPHP Manager**, lalu pilih 8.4 untuk domain
   yang dipakai. Di halaman yang sama, pastikan ekstensi `gd`, `zip`, `pdo_mysql`, `mbstring`, `xml`,
   dan `fileinfo` tercentang.
3. **Aktifkan SSL.** Buka **SSL/TLS Status** atau **Let's Encrypt**, lalu aktifkan untuk domain itu.
4. **Siapkan kata sandi demo.** Buat satu kata sandi minimal 10 karakter (bukan `password`), misalnya
   `Periksa-Silakes-2026`. Kata sandi ini dipakai **semua akun demo**. Simpan sendiri lalu bagikan hanya
   kepada dosen pemeriksa. **Jangan ditulis di GitHub**, karena repo ini publik.

---

## 4. Cara A: Git + terminal (disarankan)

Buka **Terminal** di cPanel (atau SSH), lalu jalankan baris demi baris:

```bash
cd ~
git clone https://github.com/ahmad-imtiyaz/silakes.git silakes
cd silakes
php -v                       # harus 8.4 atau lebih baru (lihat catatan di bawah bila bukan)
composer install --no-dev --optimize-autoloader
cp .env.production.example .env
nano .env                    # atau edit lewat File Manager
```

Di file `.env`, isi bagian bertanda `<<ISI>>`:

```dotenv
APP_URL=https://alamat-web-anda.id      # alamat lengkap, tanpa garis miring di akhir
DB_CONNECTION=mysql                     # "mariadb" bila panel menyebut MariaDB
DB_HOST=localhost
DB_DATABASE=akun_silakes
DB_USERNAME=akun_silakes_user
DB_PASSWORD=kata-sandi-basis-data
DEMO_PASSWORD=Periksa-Silakes-2026      # kata sandi semua akun demo
```

Simpan, lalu pasang:

```bash
php artisan silakes:install
```

Perintah ini memeriksa server, membuat tabel, mengisi data dasar dan data demo, menyiapkan sesi
demo sesuai Modul Cara Pakai, lalu mengoptimalkan aplikasi (cache rute dan tampilan). Perubahan
`.env` berikutnya langsung berlaku tanpa perintah tambahan. Kalau ada yang kurang, akan muncul tanda
**GAGAL** beserta cara membereskannya. Perbaiki, lalu jalankan perintah yang sama lagi (aman diulang).

Terakhir, **arahkan domain ke folder `public`** (lihat [bagian 6](#6-arahkan-domain-ke-folder-public)).

> **Catatan PHP di terminal.** Di beberapa hosting, perintah `php` di terminal masih versi lama walau
> web sudah 8.4. Cek dengan `php -v`. Kalau bukan 8.4, pakai perintah PHP versi 8.4, biasanya
> `php84`, `/opt/cpanel/ea-php84/root/usr/bin/php`, atau `/opt/alt/php84/usr/bin/php`. Contoh:
> `php84 artisan silakes:install` dan `php84 $(which composer) install --no-dev --optimize-autoloader`.
>
> **Kalau `composer` tidak ada**, unduh dulu: `curl -sS https://getcomposer.org/installer | php`,
> lalu pakai `php composer.phar install --no-dev --optimize-autoloader`.

### Memperbarui (setiap ada perubahan di GitHub)

```bash
cd ~/silakes
git pull
composer install --no-dev --optimize-autoloader
php artisan silakes:install
```

Data yang sudah ada tidak hilang; perintah hanya menambah yang baru.

---

## 5. Cara B: unggah zip (hosting tanpa terminal)

### Di komputer pengembang (Windows)

1. Pastikan semua perubahan sudah di-commit dan **MySQL XAMPP sedang berjalan**.
2. Buka PowerShell di folder proyek, lalu jalankan (ganti kata sandinya):

   ```powershell
   powershell -ExecutionPolicy Bypass -File scripts\release.ps1 -WithDatabase -DemoPassword "Periksa-Silakes-2026"
   ```

3. Hasilnya ada di folder `release/`:
   - `silakes-<tanggal>-<commit>.zip`: kode + vendor + aset tampilan (± 22 MB);
   - `silakes-database-<tanggal>.sql`: tabel + data dasar + data demo, siap diimpor;
   - baris `APP_KEY: base64:...` di layar: salin untuk `.env` nanti.

### Di panel hosting

1. **File Manager:** di folder home (di luar `public_html`), buat folder `silakes`. Unggah zip ke folder
   itu, lalu klik **Extract**. Isinya harus langsung `app`, `public`, `vendor`, dst. di dalam `silakes`.
2. **phpMyAdmin:** pilih basis data yang dibuat di langkah 3, klik **Import**, pilih file `.sql`, lalu **Go**.
3. **File Manager:** salin `.env.production.example` menjadi `.env` (aktifkan **Show Hidden Files** bila
   tidak terlihat). Edit seperti di Cara A, ditambah:
   - `APP_KEY=` diisi baris `base64:...` dari layar skrip;
   - `DEMO_PASSWORD=` **harus sama** dengan `-DemoPassword` saat membuat paket.
4. Pastikan izin folder `storage` dan `bootstrap/cache` adalah **775** (klik kanan → **Change Permissions**).
5. **Arahkan domain ke folder `public`** (bagian 6), lalu buka web.

> **Menjalankan perintah tanpa terminal.** Buka **Cron Jobs**, tambahkan cron "setiap menit" berisi
> `cd ~/silakes && php artisan silakes:install --no-interaction >> storage/logs/pasang.log 2>&1`,
> tunggu 1–2 menit, lalu **hapus cron itu**. Hasilnya bisa dibaca di `storage/logs/pasang.log`.
> Cara ini juga dipakai untuk memperbarui basis data setelah mengunggah zip versi baru.

---

## 6. Arahkan domain ke folder `public`

Web harus dibuka dari folder `public`, bukan folder `silakes`, supaya file sistem (mis. `.env`) tidak
bisa diakses orang lain.

- **Cara utama.** cPanel → **Domains** → pilih domain atau subdomain → **Manage** → ubah
  **Document Root** menjadi `silakes/public`. Paling mudah memakai subdomain, mis. `silakes.domain-anda.id`.
- **Bila Document Root domain utama tidak bisa diubah** dan `public_html` masih kosong, lewat terminal:
  `rm -rf ~/public_html && ln -s ~/silakes/public ~/public_html`.
  **Perintah ini menghapus isi `public_html`**, jadi cadangkan dulu bila ada isinya.
- **Cadangan terakhir.** Unggah **seluruh isi** proyek langsung ke `public_html`. File `.htaccess` di
  folder utama proyek meneruskan semua permintaan ke `public` dan menutup akses ke file sistem.

---

## 7. Periksa setelah terpasang

Buka web lalu cocokkan:

| Periksa | Yang benar |
|---|---|
| `https://alamat-web/up` | Halaman hijau "Application up" |
| `https://alamat-web/.env` | Ditolak (403/404), **bukan** isi file |
| Beranda | Tampil lengkap dengan gaya dan diorama 3D (di perangkat lemah diganti gambar) |
| Masuk `dosen1@silakes.test` | Beranda Dosen; sesi kelas 4A **Berjalan** |
| Masuk NIM `9926010003` (Danu Wahyuni) | Praktikum → sesi Berjalan → ruang simulasi dengan banner kuning "DATA SIMULASI" |
| Masuk NIM `9926010021` (Nadine Mulyani) | Ruang simulasi U-03: dasbor berisi angka |
| Masuk `laboran@silakes.test` | Inventaris → `U03-001` → dokumen pengadaan bisa dibuka |
| Masuk `kepala.lab@silakes.test` | Tampilan → coba unggah gambar 2–5 MB (memastikan batas unggah cukup) |

Kata sandi semua akun demo = nilai `DEMO_PASSWORD`. Daftar akun lengkap ada di Modul Cara Pakai, Bab 1.5.

---

## 8. Data demo, kata sandi, dan pemakaian sungguhan

- **Ganti kata sandi demo.** Ubah `DEMO_PASSWORD` di `.env`, lalu jalankan `php artisan silakes:demo-password`.
- **Lupa kata sandi.** Selama email (SMTP) belum disetel, tautan "Lupa kata sandi" sengaja disembunyikan.
  Kepala Lab membuatkan kata sandi sementara lewat menu **Pengguna**. Untuk akun demo, jalankan
  `php artisan silakes:demo-password`.
- **Mengulang praktik.** Pakai fitur **Arsipkan lalu reset** di halaman sesi (dosen). Menghapus seluruh
  basis data (`migrate:fresh`) sengaja diblokir di server agar data tidak terhapus tidak sengaja.
- **Cadangan & pemulihan.** Kepala Lab membuka menu **Cadangan & Pemulihan**: buat cadangan (basis data +
  dokumen dalam satu zip), jalankan **uji pemulihan** (isi cadangan dipulihkan ke basis data uji SQLite yang
  terpisah lalu dicocokkan K-1–K-6, hasilnya bisa dicetak), lalu bila perlu **pulihkan sesi praktik** per
  kelompok (hanya dari cadangan yang lulus uji; data kelompok saat ini diarsipkan dulu). Agar cadangan dibuat
  otomatis tiap hari pukul 01.00, tambahkan satu cron **setiap menit** di panel hosting:

  ```bash
  cd ~/silakes && php artisan schedule:run >> /dev/null 2>&1
  ```

  (sesuaikan folder dan pakai PHP 8.4, sama seperti catatan di bagian 4). Hanya 14 cadangan terjadwal terbaru
  yang disimpan. Berkas ada di `storage/app/private/backups`; **unduh berkala** dari menu itu dan simpan di
  tempat lain, karena cadangan di server yang sama tidak menolong bila servernya rusak. Lewat terminal:
  `php artisan silakes:backup`, `php artisan silakes:backup:test`. **Pemulihan penuh** (darurat, mengganti
  seluruh data): salin berkas cadangan ke `storage/app/private/backups`, lalu
  `php artisan silakes:restore NAMA-BERKAS.zip` (hanya menampilkan isi) dan
  `php artisan silakes:restore NAMA-BERKAS.zip --force` (menguji dulu di ruang uji, baru memulihkan).
- **Pemakaian sungguhan nanti (tanpa data demo).** Siapkan basis data **baru**, isi `.env` dengan
  `SILAKES_DEMO=false` dan `SILAKES_NOINDEX=false`, jalankan `php artisan silakes:install`, lalu buat
  akun Kepala Lab pertama:

  ```bash
  php artisan silakes:admin
  ```

  Akun dosen, laboran, dan mahasiswa dibuat lewat menu **Pengguna** (bisa impor Excel).

---

## 9. Kalau ada kendala

| Gejala | Penyebab paling sering | Cara membereskan |
|---|---|---|
| Halaman putih **500 Server Error** | Izin folder, `APP_KEY` kosong, atau basis data salah | Jalankan `php artisan silakes:install --check`; baca `storage/logs/laravel-<tanggal>.log` |
| `Composer detected issues... PHP version ">= 8.4.1"` | PHP web atau terminal masih versi lama | Pilih PHP 8.4 (bagian 3) dan pakai PHP 8.4 di terminal (catatan di bagian 4) |
| `Vite manifest not found` | Folder `public/build` tidak ikut | `git pull` lagi, atau ekstrak ulang zip; pastikan `public/build/manifest.json` ada |
| Tampilan polos tanpa warna, gambar 404 | Domain belum diarahkan ke `public`, atau `APP_URL` salah | Periksa bagian 6 dan `APP_URL` |
| **419 Page Expired** saat login | `APP_URL` beda dengan alamat yang dibuka (http/https, pakai www/tidak), atau `SESSION_SECURE_COOKIE=true` padahal belum https | Samakan `APP_URL` dengan alamat yang dibuka, lalu muat ulang halaman login |
| Tautan berubah jadi `http://`, peringatan "tidak aman", atau unggah berkas gagal (401) | Hosting/Cloudflare memakai proxy HTTPS | Isi `TRUSTED_PROXIES=*` di `.env`, lalu muat ulang halaman |
| `SQLSTATE[HY000] [1045] Access denied` | User/kata sandi basis data salah, atau user belum ditambahkan ke basis data | Periksa langkah 3.1 dan `DB_*` di `.env` |
| `SQLSTATE[HY000] [2002]` | `DB_HOST` salah | Pakai `localhost` (atau host dari panel) |
| Unggah dokumen gagal / "The file failed to upload" | Batas unggah PHP terlalu kecil | **MultiPHP INI Editor**: `upload_max_filesize = 16M`, `post_max_size = 24M` (`public/.user.ini` sudah mencoba menyetelnya) |
| Isi `.env` diubah tapi tidak berpengaruh | Pernah menjalankan `php artisan optimize` / `config:cache` | `php artisan config:clear` (`silakes:install` sengaja tidak menyimpan cache konfigurasi) |
| `Isi DEMO_PASSWORD di file .env...` | `DEMO_PASSWORD` kosong atau terlalu pendek | Isi minimal 10 karakter, bukan `password` |
| Uji pemulihan cadangan gagal "could not find driver" | Ekstensi `pdo_sqlite` belum aktif | Centang `pdo_sqlite` di **Select PHP Version › Extensions**; `silakes:install --check` ikut memperingatkan |
| Cadangan otomatis tidak muncul | Cron `schedule:run` belum dipasang | Pasang cron setiap menit (bagian 8), atau buat cadangan manual di menu Cadangan & Pemulihan |
| Tidak bisa login dengan akun demo (Cara B) | `DEMO_PASSWORD` tidak sama dengan saat membuat paket | Jalankan `php artisan silakes:demo-password` (lewat terminal atau trik cron) |

---

## 10. Catatan untuk tim pengembang

- **Setiap mengubah tampilan** (CSS/JS di `resources/css` atau `resources/js`), jalankan `npm run build`,
  lalu **commit folder `public/build`**. Server tidak menjalankan Node.js.
- Pengaturan khusus SILAKES ada di `config/silakes.php` (dibaca dari `.env`): `SILAKES_DEMO`,
  `DEMO_PASSWORD`, `SILAKES_NOINDEX`, `TRUSTED_PROXIES`.
- Perintah yang tersedia: `silakes:install` (pasang/perbarui, `--check` untuk memeriksa saja),
  `silakes:demo-password`, `silakes:admin`.
- Paket rilis: `scripts/release.ps1` (lihat Cara B). Isinya mengikuti `.gitattributes` (`export-ignore`):
  folder `docs`, `tests`, dan `scripts` tidak ikut.
