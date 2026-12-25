# Bab 3 · Masuk & akun

[← Bab 2](02-menyalakan-web.md) · [Daftar isi](README.md) · [Bab 4 →](04-kepala-lab.md)

## 3.0 Halaman publik (tanpa masuk)

Alamat SILAKES (di laptop: `http://localhost:8000`) membuka **beranda publik**. Halaman ini bisa
dibuka siapa saja tanpa akun, misalnya calon mahasiswa, tamu, atau dosen dari prodi lain.

![Beranda publik SILAKES](img/177-beranda-publik.jpg)

Menu di atas: **Beranda**, **Unit Praktik**, **Jadwal Lab**, **Tata Tertib**, dan tombol **Masuk**.
Bila sudah masuk, tombol **Masuk** berganti menjadi **Buka dasbor**.

### a. Beranda

| Bagian | Isi |
|---|---|
| Bagian atas (hero) | Judul lab, tombol **Masuk ke SILAKES** dan **Lihat jadwal lab** |
| Angka singkat | Jumlah unit praktik, mata kuliah terkait, jenis alat, dan ruang lab (dihitung dari data induk) |
| **Unit praktik** | Enam kartu unit bergambar, masing-masing dengan status di aplikasi |
| **Contoh alur** | Lima langkah "satu pasien, dari loket sampai laporan" |
| **Tiga pilar** & **Pemakaian lab terdekat** | Isi SILAKES dan jadwal lab dua minggu ke depan |

![Kartu enam unit praktik di beranda](img/178-beranda-publik-unit.jpg)

Arti status pada kartu unit:

| Status | Arti |
|---|---|
| **Siap dipakai** | Semua fitur utama unit ini sudah bisa dipraktikkan (U-01, U-02) |
| **Sebagian siap** | Sebagian sudah bisa, sisanya menyusul di Tahap 2 (U-03, U-05) |
| **Tahap berikutnya** | Dibangun di Tahap 2 (U-06) |
| **Ditunda** | Menunggu konfirmasi mitra (U-04 Mutu & Keselamatan Pasien) |

### b. Halaman unit

Klik kartu unit (atau menu **Unit Praktik**) untuk membuka halamannya: fokus kompetensi, daftar
**yang bisa dipraktikkan** (✓ = sudah ada, jam = menyusul), **mata kuliah terkait**, dan **alat yang
tersedia** dari inventaris lab.

![Halaman unit U-01](img/179-unit-detail.jpg)

> 💡 Daftar alat ikut berubah bila laboran menambah atau memperbarui inventaris ([Bab 7.2](07-laboran.md#72-inventaris-alat)).
> Nama penanggung jawab alat tidak ditampilkan di halaman publik.

### c. Jadwal lab

Menu **Jadwal Lab** menampilkan pemakaian ruang **per minggu**. Geser minggu dengan tombol **‹ ›**,
atau klik **Minggu ini** untuk kembali.

![Jadwal lab publik](img/180-jadwal-publik.jpg)

- Kotak **ungu** = sesi praktikum (mata kuliah dan kelas).
- Kotak **hijau toska** = pemakaian ruang lain yang **sudah disetujui** (penelitian, pelatihan, pengabdian).
- Permintaan yang masih menunggu atau ditolak **tidak** tampil, dan nama pemohon tidak ditampilkan.
- Dosen yang ingin memakai ruang yang kosong mengajukannya lewat menu **Pemakaian Ruang** ([Bab 5.20](05-dosen.md#520-pemakaian-ruang)).

### d. Tata tertib

Menu **Tata Tertib** berisi aturan lab dari Panduan Standar Minimal Lab: aturan umum, alur kegiatan
praktik, **keadaan darurat** (langkah dan nomor darurat 112, 113, 119, 110), sarana keselamatan,
etika & perlindungan data, dan batas kegiatan klinis. Pakai daftar isi di kiri untuk melompat ke bagian tertentu.

![Bagian keadaan darurat di halaman tata tertib](img/181-tata-tertib.jpg)

> 💡 Bacakan halaman ini saat **briefing** praktikum pertama tiap semester.

## 3.1 Masuk (login)

![Halaman masuk](img/01-login.jpg)

1. Buka alamat SILAKES, lalu klik **Masuk** di kanan atas beranda (atau langsung buka `http://localhost:8000/login`).
2. Di kolom pertama, ketik **salah satu** dari:
   - **NIM** untuk mahasiswa, contoh `9926010009`
   - **NIDN** untuk dosen, contoh `9900000001`
   - **email** untuk semua peran, contoh `kepala.lab@silakes.test`
3. Ketik kata sandi, lalu klik **Masuk**.

Setelah masuk, web langsung membuka **beranda sesuai peran** (Kepala Lab, Dosen, Mahasiswa, atau Laboran).
Tautan **← Kembali ke beranda** di bawah kotak masuk membawa kembali ke halaman publik.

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
