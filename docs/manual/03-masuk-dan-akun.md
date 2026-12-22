# Bab 3 · Masuk & akun

[← Bab 2](02-menyalakan-web.md) · [Daftar isi](README.md) · [Bab 4 →](04-kepala-lab.md)

## 3.1 Masuk (login)

![Halaman masuk](img/01-login.jpg)

1. Buka alamat SILAKES (di laptop: `http://localhost:8000`).
2. Di kolom pertama, ketik **salah satu** dari:
   - **NIM** untuk mahasiswa, contoh `9926010009`
   - **NIDN** untuk dosen, contoh `9900000001`
   - **email** untuk semua peran, contoh `kepala.lab@silakes.test`
3. Ketik kata sandi, lalu klik **Masuk**.

Setelah masuk, web langsung membuka **beranda sesuai peran** (Kepala Lab, Dosen, Mahasiswa, atau Laboran).

> ⚠️ **Tidak ada tombol "Daftar".** Akun hanya dibuat oleh Kepala Lab ([Bab 4](04-kepala-lab.md)),
> agar hanya warga prodi yang bisa masuk.
>
> ⚠️ Salah kata sandi **5 kali dalam 1 menit** → login dikunci sebentar. Tunggu sekitar satu menit, lalu coba lagi.
>
> ⚠️ Pesan *"Akun Anda sedang dinonaktifkan"* berarti akun dinonaktifkan Kepala Lab. Hubungi Kepala Lab.

## 3.2 Mengenal tampilan umum

![Tampilan umum aplikasi](img/02-beranda-kepala-lab.jpg)

| Bagian | Letak | Fungsi |
|---|---|---|
| **Logo SILAKES** | kiri atas | Nama aplikasi |
| **Masuk sebagai …** | di bawah logo | Peran aplikasi yang sedang aktif |
| **Menu samping** | kiri | Halaman yang boleh dibuka peran aktif. Menu yang terang = halaman yang sedang dibuka |
| **Judul halaman** | atas tengah | Nama halaman saat ini |
| **Semester aktif** | kanan atas (chip ungu) | Contoh *Genap 2026/2027* |
| **Pemilih peran** | kanan atas (mis. *Kepala Lab ⌄*) | Hanya muncul bila akun punya lebih dari satu peran |
| **Avatar** (inisial) | paling kanan atas | Menu akun |
| **Pengaturan akun** & **Keluar** | kiri bawah | Profil, kata sandi, dan keluar |
| **Banner sambutan** | atas konten | Salam, tanggal, dan ringkasan hari ini |

Pesan sukses atau gagal muncul sebentar di **kanan bawah** (kotak kecil dengan ✓ atau ✕).

## 3.3 Ganti peran ("Masuk sebagai")

Kalau akun punya lebih dari satu peran (contoh: Kepala Lab sekaligus Dosen):

![Pemilih peran Masuk sebagai](img/03-masuk-sebagai.jpg)

1. Klik nama peran di kanan atas (contoh **Kepala Lab ⌄**).
2. Pilih peran lain (contoh **Dosen**).
3. Menu samping dan beranda berganti sesuai peran baru.

## 3.4 Pengaturan akun

Klik **Pengaturan akun** di kiri bawah. Ada dua tab.

### a. Profil: ubah nama & email

![Pengaturan profil](img/09-profil.jpg)

Ubah **Nama** atau **Email**, lalu klik **Simpan**.

> 💡 Tidak ada tombol hapus akun. Akun dikelola Kepala Lab. Bila akun tidak dipakai lagi, Kepala
> Lab **menonaktifkannya**, dan riwayatnya tetap tersimpan.

### b. Keamanan: ganti kata sandi

Saat membuka tab **Keamanan**, web meminta kata sandi sekali lagi (area aman):

![Konfirmasi kata sandi](img/10-konfirmasi-sandi.jpg)

Ketik kata sandi saat ini → **Konfirmasi**. Lalu:

![Pengaturan keamanan](img/11-keamanan.jpg)

1. **Kata sandi saat ini**: kata sandi yang dipakai sekarang.
2. **Kata sandi baru**: minimal 8 karakter. Lebih aman bila panjang dan campuran huruf-angka.
3. **Konfirmasi kata sandi**: ketik ulang kata sandi baru.
4. Klik **Simpan**.

> ⚠️ **Wajib untuk akun baru.** Kata sandi dari Kepala Lab hanya **sementara**. Segera ganti di
> sini setelah login pertama.

Pilihan tambahan (opsional):
- **Autentikasi dua langkah (2FA)**: saat login diminta kode dari aplikasi autentikator di HP.
- **Passkey**: masuk tanpa kata sandi memakai sidik jari/PIN perangkat.

## 3.5 Keluar

Klik **Keluar** di kiri bawah. Biasakan keluar setelah memakai komputer lab bersama.

## 3.6 Lupa kata sandi

Belum ada fitur "lupa kata sandi" lewat email. Hubungi **Kepala Lab**: ia bisa membuat **kata sandi
sementara baru** untukmu ([Bab 4.3](04-kepala-lab.md#43-mengubah-membuat-kata-sandi-baru-menonaktifkan)).

[← Bab 2](02-menyalakan-web.md) · [Daftar isi](README.md) · [Bab 4 →](04-kepala-lab.md)
