# SILAKES — Sistem Informasi Laboratorium Administrasi Kesehatan

Web pembelajaran dan pengelolaan **laboratorium simulasi** Prodi S1 Administrasi Kesehatan.
Berisi mini-SIMRS untuk praktik mahasiswa (data fiktif), pengelolaan praktikum, dan pengelolaan lab.

> **Semua data simulasi fiktif.** Lab ini bukan klinik; tidak ada pelayanan atau keputusan klinis nyata.

- Panduan kerja dan aturan proyek: [`AGENT.md`](AGENT.md)
- Rancangan database (ERD): [`docs/erd/`](docs/erd/README.md)
- Rancangan tampilan: [`docs/Rancangan-Desain-SILAKES.pdf`](docs/Rancangan-Desain-SILAKES.pdf)

## Teknologi

Laravel 13 · Livewire 4 · Tailwind CSS 4 · MariaDB/MySQL · Pest

## Menjalankan di komputer sendiri

Butuh PHP 8.3+, Composer, Node.js, dan MariaDB/MySQL (mis. XAMPP).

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

## Akun demo (hanya di lingkungan lokal)

Kata sandi semua akun: `password`. Login bisa memakai **email, NIM, atau NIDN**.

| Peran | Login |
|---|---|
| Kepala Lab (juga Dosen) | `kepala.lab@silakes.test` |
| Dosen | `dosen1@silakes.test` atau NIDN `9900000001` (s.d. 3) |
| Laboran | `laboran@silakes.test` |
| Mahasiswa | NIM `9926010001` s.d. `9926010040` |

## Pemeriksaan kode

```bash
composer test   # Pint (format) + PHPStan (tipe) + Pest (test)
```
